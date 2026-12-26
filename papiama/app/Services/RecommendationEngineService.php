<?php

namespace App\Services;

use App\Models\Category;
use App\Models\InstagramAccount;
use App\Models\Post;
use App\Models\Recommendation;
use App\Support\IndonesianFormatter as Fmt;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Mesin rekomendasi konten berbasis data aktual yang tersedia saat ini
 * (tanpa perlu menunggu 90 hari data).
 */
class RecommendationEngineService
{
    /**
     * Menghasilkan rekomendasi langsung dari seluruh postingan yang ada di database.
     *
     * @return array{ok: bool, created: int, post_count: int, message: string}
     */
    public function generateFromExistingData(DummyAnalyticsService $analytics): array
    {
        $posts = $analytics->getEnrichedPosts(3650);

        if ($posts->isEmpty()) {
            return [
                'ok' => false,
                'created' => 0,
                'post_count' => 0,
                'message' => 'Belum ada data postingan untuk dianalisis. Lakukan sinkronisasi akun Instagram terlebih dahulu.',
            ];
        }

        // Ambil akun utama dari postingan terbanyak / terakhir disinkron
        $accountId = (int) ($posts->groupBy('instagram_account_id')->sortByDesc->count()->keys()->first()
            ?: InstagramAccount::query()->orderByDesc('last_synced_at')->value('id'));

        if (! $accountId) {
            return [
                'ok' => false,
                'created' => 0,
                'post_count' => $posts->count(),
                'message' => 'Akun Instagram tidak ditemukan.',
            ];
        }

        $dates = $posts->pluck('posted_at')->map(fn ($d) => Carbon::parse($d, 'Asia/Jakarta'));
        $periodStart = $dates->min()->toDateString();
        $periodEnd = $dates->max()->toDateString();

        $overallAvgViews = max(1, round($posts->avg('views')));
        $overallAvgEr = round((float) $posts->avg('er'), 2);

        // Slot waktu terbaik dari seluruh data yang ada
        $bestSlot = $this->findBestTimeSlot($posts);

        // Hapus rekomendasi berstatus 'baru' lama agar langsung diganti hasil terbaru
        Recommendation::query()
            ->where('instagram_account_id', $accountId)
            ->where('status', 'baru')
            ->delete();

        $candidates = $this->buildCandidates($posts, $overallAvgViews, $overallAvgEr, $bestSlot);
        $created = 0;

        foreach ($candidates as $cand) {
            $rec = Recommendation::query()->create([
                'instagram_account_id' => $accountId,
                'category_id' => $cand['category_id'],
                'format' => $cand['format'],
                'title' => mb_substr($cand['title'], 0, 255),
                'reason' => $cand['reason'],
                'score' => min(99.9, max(50.0, round($cand['score'], 1))),
                'suggested_day' => $cand['suggested_day'],
                'suggested_hour' => $cand['suggested_hour'],
                'status' => 'baru',
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
            ]);

            if (! empty($cand['reference_post_ids'])) {
                $rec->posts()->sync($cand['reference_post_ids']);
            }
            if (! empty($cand['hashtag_ids'])) {
                $rec->hashtags()->sync($cand['hashtag_ids']);
            }

            $created++;
        }

        return [
            'ok' => true,
            'created' => $created,
            'post_count' => $posts->count(),
            'message' => "Berhasil menghasilkan {$created} rekomendasi instan dari {$posts->count()} postingan yang ada ("
                .Fmt::dateShort($periodStart).' – '.Fmt::dateShort($periodEnd).').',
        ];
    }

    /** @return list<array<string, mixed>> */
    private function buildCandidates(
        Collection $posts,
        float $overallAvgViews,
        float $overallAvgEr,
        array $bestSlot,
    ): array {
        $candidates = [];
        $categoriesById = Category::query()->get()->keyBy('id');

        // 1. Rekomendasi Utama: Format & Slot Waktu Terkuat
        $byFormat = $posts->groupBy('format')->map(function (Collection $group, string $format) use ($overallAvgViews) {
            $avgViews = (float) $group->avg('views');
            $avgEr = (float) $group->avg('er');

            return [
                'format' => $format,
                'label' => DummyAnalyticsService::FORMATS[$format]['label'] ?? ucfirst($format),
                'count' => $group->count(),
                'avg_views' => round($avgViews),
                'avg_er' => round($avgEr, 2),
                'index' => round($avgViews / max(1, $overallAvgViews), 2),
                'posts' => $group,
            ];
        })->sortByDesc('avg_views')->values();

        $topFormat = $byFormat->first();
        if ($topFormat) {
            $topRefs = $topFormat['posts']->sortByDesc('views')->take(3);
            $topHashtags = $this->topHashtagIds($topFormat['posts']);
            $topCatId = $topRefs->pluck('category_id')->filter()->mode()[0] ?? null;

            $slotText = Fmt::dayName($bestSlot['day']).' pukul '.sprintf('%02d.00', $bestSlot['hour']).' WIB';
            $candidates[] = [
                'category_id' => $topCatId,
                'format' => $topFormat['format'],
                'title' => "Fokus {$topFormat['label']} di jam puncak {$slotText}",
                'reason' => "Dari {$posts->count()} postingan yang ada, format {$topFormat['label']} ({$topFormat['count']} post) "
                    .'mencatat rata-rata '.Fmt::compactNumber($topFormat['avg_views']).' views '
                    .'('.Fmt::decimal($topFormat['index']).'× rata-rata akun) dengan ER '.Fmt::percent($topFormat['avg_er']).'. '
                    ."Slot waktu {$slotText} menghasilkan rata-rata ".Fmt::compactNumber($bestSlot['avg_views']).' views tertinggi.',
                'score' => min(96.0, 72 + ($topFormat['index'] * 12) + min(10, $topFormat['avg_er'])),
                'suggested_day' => $bestSlot['day'],
                'suggested_hour' => $bestSlot['hour'],
                'reference_post_ids' => $topRefs->pluck('id')->all(),
                'hashtag_ids' => $topHashtags,
            ];
        }

        // 2. Rekomendasi Kategori Terkuat (atau Konten Engagement Tertinggi bila banyak belum dikategorikan)
        $categorized = $posts->filter(fn (array $p) => ! empty($p['category_id']));
        if ($categorized->isNotEmpty()) {
            $topCatGroup = $categorized->groupBy('category_id')
                ->map(fn (Collection $g, $catId) => [
                    'category_id' => (int) $catId,
                    'name' => $categoriesById->get((int) $catId)?->name ?? 'Kategori',
                    'count' => $g->count(),
                    'avg_views' => round((float) $g->avg('views')),
                    'avg_er' => round((float) $g->avg('er'), 2),
                    'posts' => $g,
                ])
                ->sortByDesc('avg_views')
                ->first();

            if ($topCatGroup) {
                $catFormat = $topCatGroup['posts']->groupBy('format')->sortByDesc(fn ($g) => $g->avg('views'))->keys()->first()
                    ?? ($topFormat['format'] ?? 'reels');
                $catFormatLabel = DummyAnalyticsService::FORMATS[$catFormat]['label'] ?? ucfirst($catFormat);
                $catSlot = $this->findBestTimeSlot($topCatGroup['posts']);
                $catRefs = $topCatGroup['posts']->sortByDesc('views')->take(3);
                $ratio = round($topCatGroup['avg_views'] / max(1, $overallAvgViews), 2);

                $candidates[] = [
                    'category_id' => $topCatGroup['category_id'],
                    'format' => $catFormat,
                    'title' => "Angkat lagi tema {$topCatGroup['name']} dalam format {$catFormatLabel}",
                    'reason' => "Kategori {$topCatGroup['name']} ({$topCatGroup['count']} postingan) mencatat rata-rata "
                        .Fmt::compactNumber($topCatGroup['avg_views']).' views ('.Fmt::decimal($ratio).'× rata-rata akun) '
                        .'dan ER '.Fmt::percent($topCatGroup['avg_er']).'. '
                        .'Posting di '.Fmt::dayName($catSlot['day']).' pukul '.sprintf('%02d.00', $catSlot['hour']).' WIB untuk hasil optimal.',
                    'score' => min(94.0, 68 + ($ratio * 13) + min(10, $topCatGroup['avg_er'])),
                    'suggested_day' => $catSlot['day'],
                    'suggested_hour' => $catSlot['hour'],
                    'reference_post_ids' => $catRefs->pluck('id')->all(),
                    'hashtag_ids' => $this->topHashtagIds($topCatGroup['posts']),
                ];
            }
        } else {
            // Bila semua postingan belum dikategorikan, buat rekomendasi dari postingan ER / interaksi tertinggi
            $highErPosts = $posts->sortByDesc(fn (array $p) => ($p['er'] * 100) + $p['interactions'])->take(3);
            $bestPost = $highErPosts->first();
            if ($bestPost) {
                $erSlot = $this->findBestTimeSlot($highErPosts);
                $candidates[] = [
                    'category_id' => null,
                    'format' => $bestPost['format'],
                    'title' => 'Duplikasi gaya konten interaksi tertinggi: "'.mb_substr($bestPost['title'], 0, 55).'"',
                    'reason' => 'Postingan dengan interaksi tertinggi meraih ER '.Fmt::percent($bestPost['er']).' '
                        .'dan '.Fmt::number($bestPost['interactions']).' total interaksi (rata-rata ER akun: '.Fmt::percent($overallAvgEr).'). '
                        .'Gunakan pola hook, durasi, dan gaya penyampaian serupa pada konten berikutnya.',
                    'score' => min(91.0, 74 + min(15, $bestPost['er'])),
                    'suggested_day' => $erSlot['day'],
                    'suggested_hour' => $erSlot['hour'],
                    'reference_post_ids' => $highErPosts->pluck('id')->all(),
                    'hashtag_ids' => $this->topHashtagIds($highErPosts),
                ];
            }
        }

        // 3. Rekomendasi Peluang: Format alternatif ber-ER bagus atau eksperimen variasi format
        $secondFormat = $byFormat->skip(1)->first();
        if ($secondFormat) {
            $secRefs = $secondFormat['posts']->sortByDesc('er')->take(3);
            $secSlot = $this->findBestTimeSlot($secondFormat['posts']);
            $candidates[] = [
                'category_id' => $secRefs->pluck('category_id')->filter()->mode()[0] ?? null,
                'format' => $secondFormat['format'],
                'title' => "Peluang variasi konten: maksimalkan {$secondFormat['label']} (ER ".Fmt::percent($secondFormat['avg_er']).')',
                'reason' => "Selain {$topFormat['label']}, format {$secondFormat['label']} ({$secondFormat['count']} post) "
                    .'memiliki rata-rata '.Fmt::compactNumber($secondFormat['avg_views']).' views dengan ER '
                    .Fmt::percent($secondFormat['avg_er']).'. Kombinasikan secara berkala agar audiens tidak jenuh.',
                'score' => min(88.0, 65 + ($secondFormat['index'] * 10) + min(12, $secondFormat['avg_er'])),
                'suggested_day' => $secSlot['day'],
                'suggested_hour' => $secSlot['hour'],
                'reference_post_ids' => $secRefs->pluck('id')->all(),
                'hashtag_ids' => $this->topHashtagIds($secondFormat['posts']),
            ];
        } else {
            // Hanya 1 format yang dipakai (misal 100% Reels): sarankan eksperimen Carousel/Foto untuk variasi & save rate
            $suggestedAlt = ($topFormat['format'] ?? 'reels') === 'reels' ? 'carousel' : 'reels';
            $altLabel = DummyAnalyticsService::FORMATS[$suggestedAlt]['label'];
            $topRefs = $posts->sortByDesc('views')->take(3);

            $candidates[] = [
                'category_id' => null,
                'format' => $suggestedAlt,
                'title' => "Uji variasi format {$altLabel} untuk menaikkan save & share",
                'reason' => "Saat ini 100% dari {$posts->count()} postingan memakai format ".($topFormat['label'] ?? 'Reels').'. '
                    ."Coba selipkan 1–2 {$altLabel} per minggu (misal daftar menu favorit, promo, atau tips) untuk menjangkau audiens yang suka menyimpan konten.",
                'score' => 76.5,
                'suggested_day' => $bestSlot['day'],
                'suggested_hour' => $bestSlot['hour'],
                'reference_post_ids' => $topRefs->pluck('id')->all(),
                'hashtag_ids' => $this->topHashtagIds($posts),
            ];
        }

        return $candidates;
    }

    /** @return array{day: int, hour: int, avg_views: int} */
    private function findBestTimeSlot(Collection $posts): array
    {
        $buckets = [];
        foreach ($posts as $p) {
            $dt = Carbon::parse($p['posted_at'])->timezone('Asia/Jakarta');
            $day = (int) $dt->format('N');
            $hour = (int) $dt->format('G');
            $bucketHour = max(6, min(21, (int) (floor($hour / 3) * 3)));
            $key = "{$day}-{$bucketHour}";
            $buckets[$key]['day'] = $day;
            $buckets[$key]['hour'] = $bucketHour;
            $buckets[$key]['views'][] = (int) $p['views'];
        }

        if (empty($buckets)) {
            return ['day' => 6, 'hour' => 18, 'avg_views' => 0];
        }

        $best = collect($buckets)
            ->map(fn (array $b) => [
                'day' => $b['day'],
                'hour' => $b['hour'],
                'avg_views' => (int) round(array_sum($b['views']) / count($b['views'])),
                'count' => count($b['views']),
            ])
            ->sortByDesc('avg_views')
            ->first();

        return [
            'day' => $best['day'],
            'hour' => $best['hour'],
            'avg_views' => $best['avg_views'],
        ];
    }

    /** @return list<int> */
    private function topHashtagIds(Collection $posts): array
    {
        $scores = [];
        foreach ($posts as $p) {
            foreach ($p['hashtag_ids'] ?? [] as $hid) {
                $scores[$hid] = ($scores[$hid] ?? 0) + max(1, (int) $p['views']);
            }
        }

        arsort($scores);

        return array_map('intval', array_slice(array_keys($scores), 0, 3));
    }
}
