<?php

namespace App\Services;

use App\Models\AccountMetric;
use App\Models\Category;
use App\Models\Hashtag;
use App\Models\InstagramAccount;
use App\Models\Post;
use App\Models\PostMetric;
use App\Models\Recommendation;
use App\Models\SyncLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Sumber data analitik Instagram Papiama dari database (MySQL / SQLite).
 * Menggunakan data dummy hasil seeder selagi API resmi Meta belum terhubung.
 * Rumus mengikuti docs/03-teknis/algoritma-analisis.md.
 */
class DummyAnalyticsService
{
    public const ANCHOR_DATE = '2026-12-05';

    public const FORMATS = [
        'reels' => ['label' => 'Reels', 'color' => '#E4572E'],
        'carousel' => ['label' => 'Carousel', 'color' => '#F3A712'],
        'foto' => ['label' => 'Foto', 'color' => '#669BBC'],
    ];

    /** Hashtag merek yang ada di (hampir) semua postingan — tidak informatif untuk analisis. */
    public const BRAND_HASHTAGS = ['papiama', 'kulinerjakarta'];

    private ?Collection $dailyMetricsCache = null;

    public function anchorDate(): Carbon
    {
        $latest = AccountMetric::query()->max('date');

        return Carbon::parse($latest ?: self::ANCHOR_DATE, 'Asia/Jakarta')->endOfDay();
    }

    // ------------------------------------------------------------------
    // Data master (disimpan langsung ke database)
    // ------------------------------------------------------------------

    public function getUsers(): Collection
    {
        return User::query()
            ->orderBy('id')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role ?? 'analis',
                'is_active' => (bool) ($u->is_active ?? true),
                'last_login_at' => $u->last_login_at?->timezone('Asia/Jakarta')->toIso8601String(),
            ]);
    }

    public function saveUsers(Collection $users): void
    {
        $keptIds = [];

        foreach ($users as $u) {
            $existing = isset($u['id']) ? User::find($u['id']) : null;

            if ($existing) {
                $existing->name = $u['name'];
                $existing->email = $u['email'];
                $existing->role = $u['role'] ?? 'analis';
                $existing->is_active = (bool) ($u['is_active'] ?? true);
                if (! empty($u['password'])) {
                    $existing->password = Hash::make($u['password']);
                }
                $existing->save();
                $keptIds[] = $existing->id;
            } else {
                $created = User::create([
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'role' => $u['role'] ?? 'analis',
                    'is_active' => (bool) ($u['is_active'] ?? true),
                    'password' => Hash::make(! empty($u['password']) ? $u['password'] : 'password'),
                    'last_login_at' => ! empty($u['last_login_at']) ? Carbon::parse($u['last_login_at']) : null,
                ]);
                $keptIds[] = $created->id;
            }
        }

        User::query()->whereNotIn('id', $keptIds)->delete();
    }

    public function getAccounts(): Collection
    {
        $latestMetrics = AccountMetric::query()
            ->orderBy('date')
            ->get()
            ->groupBy('instagram_account_id')
            ->map->last();

        $anchorStart = $this->anchorDate()->startOfDay();

        return InstagramAccount::query()
            ->orderBy('id')
            ->get()
            ->map(function (InstagramAccount $a) use ($latestMetrics, $anchorStart) {
                try {
                    $rawToken = (string) $a->access_token;
                } catch (\Throwable) {
                    $rawToken = '';
                }

                $expires = $a->token_expires_at?->timezone('Asia/Jakarta');

                return [
                    'id' => $a->id,
                    'ig_user_id' => $a->ig_user_id,
                    'username' => $a->username,
                    'name' => $a->name,
                    'profile_picture_url' => $a->profile_picture_url,
                    'token_masked' => strlen($rawToken) > 10
                        ? substr($rawToken, 0, 6).'…'.substr($rawToken, -6)
                        : '••••'.substr($rawToken !== '' ? $rawToken : '0000', -4),
                    'token_expires_at' => $expires?->toIso8601String(),
                    'token_days_left' => $expires ? (int) floor($anchorStart->diffInDays($expires, false)) : null,
                    'is_active' => (bool) $a->is_active,
                    'last_synced_at' => $a->last_synced_at?->timezone('Asia/Jakarta')->toIso8601String(),
                    'followers_count' => $latestMetrics->get($a->id)?->followers_count,
                ];
            });
    }

    public function saveAccounts(Collection $accounts): void
    {
        foreach ($accounts as $a) {
            $existing = isset($a['id']) ? InstagramAccount::find($a['id']) : null;

            $payload = [
                'ig_user_id' => $a['ig_user_id'],
                'username' => $a['username'],
                'name' => $a['name'] ?? $a['username'],
                'profile_picture_url' => $a['profile_picture_url'] ?? null,
                'token_expires_at' => ! empty($a['token_expires_at']) ? Carbon::parse($a['token_expires_at']) : null,
                'is_active' => (bool) ($a['is_active'] ?? true),
                'last_synced_at' => ! empty($a['last_synced_at']) ? Carbon::parse($a['last_synced_at']) : null,
            ];

            if (! empty($a['access_token'])) {
                $payload['access_token'] = $a['access_token'];
            } elseif (! $existing) {
                $payload['access_token'] = $a['token_masked'] ?? 'DUMMY-TOKEN';
            }

            if ($existing) {
                $existing->update($payload);
            } else {
                InstagramAccount::create($payload);
            }
        }
    }

    public function getAccountMetrics(): Collection
    {
        return AccountMetric::query()
            ->orderBy('date')
            ->get()
            ->map(fn (AccountMetric $m) => [
                'id' => $m->id,
                'instagram_account_id' => $m->instagram_account_id,
                'date' => $m->date->toDateString(),
                'followers_count' => (int) $m->followers_count,
                'new_followers' => (int) $m->new_followers,
                'reach' => (int) $m->reach,
                'views' => (int) $m->views,
                'profile_views' => (int) $m->profile_views,
                'website_clicks' => (int) $m->website_clicks,
            ]);
    }

    public function getCategories(): Collection
    {
        return Category::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'color' => $c->color,
                'keywords' => $c->keywords ?? [],
            ]);
    }

    public function saveCategories(Collection $categories): void
    {
        foreach ($categories as $c) {
            $existing = isset($c['id']) ? Category::find($c['id']) : null;
            $slug = $c['slug'] ?? Str::slug($c['name']);

            if ($existing) {
                $existing->update([
                    'name' => $c['name'],
                    'color' => $c['color'],
                    'keywords' => $c['keywords'] ?? [],
                ]);
            } else {
                $uniqueSlug = $slug;
                $suffix = 2;
                while (Category::where('slug', $uniqueSlug)->exists()) {
                    $uniqueSlug = $slug.'-'.$suffix++;
                }

                Category::create([
                    'name' => $c['name'],
                    'slug' => $uniqueSlug,
                    'color' => $c['color'],
                    'keywords' => $c['keywords'] ?? [],
                ]);
            }
        }
    }

    public function getHashtags(): Collection
    {
        return Hashtag::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Hashtag $h) => [
                'id' => $h->id,
                'name' => $h->name,
            ]);
    }

    public function getSyncLogs(): Collection
    {
        return SyncLog::query()
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (SyncLog $l) => [
                'id' => $l->id,
                'instagram_account_id' => $l->instagram_account_id,
                'status' => $l->status,
                'posts_synced' => (int) $l->posts_synced,
                'metrics_synced' => (int) $l->metrics_synced,
                'message' => $l->message,
                'started_at' => $l->started_at?->timezone('Asia/Jakarta')->toIso8601String(),
                'finished_at' => $l->finished_at?->timezone('Asia/Jakarta')->toIso8601String(),
            ]);
    }

    public function saveSyncLogs(Collection $logs): void
    {
        foreach ($logs as $l) {
            $existing = isset($l['id']) ? SyncLog::find($l['id']) : null;
            if ($existing) {
                continue;
            }

            SyncLog::create([
                'instagram_account_id' => $l['instagram_account_id'],
                'status' => $l['status'],
                'posts_synced' => (int) ($l['posts_synced'] ?? 0),
                'metrics_synced' => (int) ($l['metrics_synced'] ?? 0),
                'message' => $l['message'] ?? null,
                'started_at' => ! empty($l['started_at']) ? Carbon::parse($l['started_at']) : null,
                'finished_at' => ! empty($l['finished_at']) ? Carbon::parse($l['finished_at']) : null,
            ]);
        }
    }

    // ------------------------------------------------------------------
    // Kategori: klasifikasi otomatis dari hashtag/kata kunci caption
    // ------------------------------------------------------------------

    /** Kategori dengan kecocokan kata kunci terbanyak, atau null jika tidak ada yang cocok. */
    public function classifyCaption(string $caption, ?Collection $categories = null): ?int
    {
        $text = mb_strtolower($caption);
        preg_match_all('/#([\p{L}\p{N}_]+)/u', $text, $m);
        $hashtags = $m[1];

        $best = null;
        $bestScore = 0;
        foreach ($categories ?? $this->getCategories() as $cat) {
            $score = 0;
            foreach ($cat['keywords'] ?? [] as $kw) {
                $kw = mb_strtolower(trim($kw));
                if ($kw === '') {
                    continue;
                }
                if (in_array($kw, $hashtags, true)) {
                    $score += 2;
                } elseif (str_contains($text, $kw)) {
                    $score += 1;
                }
            }
            if ($score > $bestScore) {
                $best = $cat['id'];
                $bestScore = $score;
            }
        }

        return $best;
    }

    /** Ubah kategori postingan secara manual → dikunci agar tidak ditimpa klasifikasi otomatis. */
    public function setPostCategory(int $postId, ?int $categoryId): void
    {
        Post::query()
            ->whereKey($postId)
            ->update([
                'category_id' => $categoryId,
                'category_locked' => true,
            ]);
    }

    // ------------------------------------------------------------------
    // Rekomendasi
    // ------------------------------------------------------------------

    public function getRecommendations(): Collection
    {
        $categories = $this->getCategories()->keyBy('id');
        $accounts = $this->getAccounts()->keyBy('id');
        $hashtags = $this->getHashtags()->keyBy('id');
        $posts = $this->getEnrichedPosts()->keyBy('id');

        return Recommendation::query()
            ->with(['reviewer', 'hashtags:id', 'posts:id'])
            ->orderByDesc('score')
            ->get()
            ->map(function (Recommendation $r) use ($categories, $accounts, $hashtags, $posts) {
                $hashtagIds = $r->hashtags->pluck('id')->all();
                $postIds = $r->posts->pluck('id')->all();

                return [
                    'id' => $r->id,
                    'instagram_account_id' => $r->instagram_account_id,
                    'category_id' => $r->category_id,
                    'format' => $r->format,
                    'title' => $r->title,
                    'reason' => $r->reason,
                    'score' => (float) $r->score,
                    'suggested_day' => (int) $r->suggested_day,
                    'suggested_hour' => (int) $r->suggested_hour,
                    'status' => $r->status,
                    'reviewed_by' => $r->reviewed_by,
                    'reviewed_by_name' => $r->reviewer?->name,
                    'reviewed_at' => $r->reviewed_at?->timezone('Asia/Jakarta')->toIso8601String(),
                    'period_start' => $r->period_start->toDateString(),
                    'period_end' => $r->period_end->toDateString(),
                    'hashtag_ids' => $hashtagIds,
                    'post_ids' => $postIds,
                    'category' => $categories->get($r->category_id),
                    'account' => $accounts->get($r->instagram_account_id),
                    'format_label' => self::FORMATS[$r->format]['label'] ?? ucfirst($r->format),
                    'hashtags' => collect($hashtagIds)->map(fn ($id) => $hashtags->get($id))->filter()->values()->all(),
                    'reference_posts' => collect($postIds)->map(fn ($id) => $posts->get($id))->filter()->values()->all(),
                ];
            })
            ->values();
    }

    public function updateRecommendationStatus(int $id, string $status, string $reviewerName): void
    {
        $rec = Recommendation::find($id);
        if (! $rec) {
            return;
        }

        $reviewerId = session('papiama_user.id')
            ?? User::query()->where('name', $reviewerName)->value('id');

        $rec->update([
            'status' => $status,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => now('Asia/Jakarta'),
        ]);
    }

    // ------------------------------------------------------------------
    // Postingan & insight
    // ------------------------------------------------------------------

    /**
     * Snapshot insight Instagram bersifat kumulatif. Fungsi ini menambahkan angka harian
     * (selisih dengan snapshot sebelumnya) dengan prefiks "d_".
     */
    public function getDailyPostMetrics(): Collection
    {
        if ($this->dailyMetricsCache !== null) {
            return $this->dailyMetricsCache;
        }

        $fields = ['views', 'reach', 'likes', 'comments', 'shares', 'saves'];

        $rows = PostMetric::query()
            ->orderBy('post_id')
            ->orderBy('date')
            ->get()
            ->map(fn (PostMetric $m) => [
                'id' => $m->id,
                'post_id' => $m->post_id,
                'date' => $m->date->toDateString(),
                'views' => (int) $m->views,
                'reach' => (int) $m->reach,
                'likes' => (int) $m->likes,
                'comments' => (int) $m->comments,
                'shares' => (int) $m->shares,
                'saves' => (int) $m->saves,
                'avg_watch_ms' => $m->avg_watch_ms !== null ? (int) $m->avg_watch_ms : null,
            ]);

        return $this->dailyMetricsCache = $rows
            ->groupBy('post_id')
            ->flatMap(function (Collection $postRows) use ($fields) {
                $prev = array_fill_keys($fields, 0);

                return $postRows->sortBy('date')->values()->map(function (array $m, int $i) use (&$prev, $fields) {
                    foreach ($fields as $f) {
                        $m['d_'.$f] = $m[$f] - $prev[$f];
                        $prev[$f] = $m[$f];
                    }
                    $m['day_index'] = $i;

                    return $m;
                });
            })
            ->values();
    }

    /**
     * Semua postingan + metrik lifetime, metrik 7 hari pertama, metrik dalam periode,
     * dan skor popularitas 0–100 (algoritma-analisis.md §2).
     */
    public function getEnrichedPosts(int $days = 90): Collection
    {
        $end = $this->anchorDate();
        $start = $end->copy()->subDays($days - 1)->startOfDay()->toDateString();
        $endDate = $end->toDateString();

        $categories = $this->getCategories()->keyBy('id');
        $hashtags = $this->getHashtags()->keyBy('id');
        $metricsByPost = $this->getDailyPostMetrics()->groupBy('post_id');

        $dbPosts = Post::query()
            ->with('hashtags:id')
            ->orderBy('id')
            ->get();

        $items = $dbPosts->map(function (Post $postModel) use ($categories, $hashtags, $metricsByPost, $start, $endDate, $end) {
            $hashtagIds = $postModel->hashtags->pluck('id')->all();
            $postedAt = $postModel->posted_at->timezone('Asia/Jakarta');

            $p = [
                'id' => $postModel->id,
                'instagram_account_id' => $postModel->instagram_account_id,
                'category_id' => $postModel->category_id,
                'ig_media_id' => $postModel->ig_media_id,
                'media_type' => $postModel->media_type,
                'media_product_type' => $postModel->media_product_type,
                'format' => $postModel->format,
                'caption' => $postModel->caption,
                'caption_length' => (int) $postModel->caption_length,
                'permalink' => $postModel->permalink,
                'thumbnail_url' => $postModel->thumbnail_url,
                'posted_at' => $postedAt->toIso8601String(),
                'category_locked' => (bool) $postModel->category_locked,
                'hashtag_ids' => $hashtagIds,
                'views' => (int) $postModel->views,
                'reach' => (int) $postModel->reach,
                'engagement_rate' => (float) $postModel->engagement_rate,
            ];

            $rows = $metricsByPost->get($p['id'], collect())->sortBy('date')->values();
            $last = $rows->last() ?? [];
            $day7 = $rows->firstWhere('day_index', 6) ?? $last;
            $period = $rows->filter(fn (array $m) => $m['date'] >= $start && $m['date'] <= $endDate);

            $interactions = fn (array $m, string $pre = '') => ($m[$pre.'likes'] ?? 0) + ($m[$pre.'comments'] ?? 0) + ($m[$pre.'shares'] ?? 0) + ($m[$pre.'saves'] ?? 0);
            $reach = $last['reach'] ?? 0;
            $periodReach = (int) $period->sum('d_reach');
            $periodInteractions = (int) $period->sum(fn (array $m) => $interactions($m, 'd_'));

            return array_merge($p, [
                'title' => trim(strtok($p['caption'] ?? '', "\n")) ?: 'Tanpa caption',
                'format_label' => self::FORMATS[$p['format']]['label'] ?? ucfirst($p['format']),
                'category' => $p['category_id'] ? $categories->get($p['category_id']) : null,
                'hashtags' => collect($hashtagIds)->map(fn ($id) => $hashtags->get($id))->filter()->values()->all(),
                'likes' => $last['likes'] ?? 0,
                'comments' => $last['comments'] ?? 0,
                'shares' => $last['shares'] ?? 0,
                'saves' => $last['saves'] ?? 0,
                'interactions' => $interactions($last),
                'er' => $reach > 0 ? round($interactions($last) / $reach * 100, 2) : 0.0,
                'save_rate' => $reach > 0 ? round(($last['saves'] ?? 0) / $reach * 100, 2) : 0.0,
                'share_rate' => $reach > 0 ? round(($last['shares'] ?? 0) / $reach * 100, 2) : 0.0,
                'views_7d' => $day7['views'] ?? 0,
                'reach_7d' => $day7['reach'] ?? 0,
                'avg_watch_seconds' => isset($last['avg_watch_ms']) ? round($last['avg_watch_ms'] / 1000) : null,
                'age_days' => (int) $postedAt->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()),
                'is_new' => $rows->count() < 7,
                'posted_in_period' => $postedAt->toDateString() >= $start,
                'period_views' => (int) $period->sum('d_views'),
                'period_reach' => $periodReach,
                'period_interactions' => $periodInteractions,
                'period_er' => $periodReach > 0 ? round($periodInteractions / $periodReach * 100, 2) : 0.0,
            ]);
        });

        // Skor popularitas: 35% views 7 hari + 30% ER + 15% reach 7 hari + 20% (save+share rate)
        $range = fn (string $key) => [$items->min($key) ?? 0, $items->max($key) ?? 0];
        [$minV, $maxV] = $range('views_7d');
        [$minE, $maxE] = $range('er');
        [$minR, $maxR] = $range('reach_7d');
        $ssRates = $items->map(fn ($p) => $p['save_rate'] + $p['share_rate']);
        [$minS, $maxS] = [$ssRates->min() ?? 0, $ssRates->max() ?? 0];

        return $items->map(function (array $p) use ($minV, $maxV, $minE, $maxE, $minR, $maxR, $minS, $maxS) {
            $p['score'] = round(100 * (
                0.35 * $this->minMax($p['views_7d'], $minV, $maxV)
                + 0.30 * $this->minMax($p['er'], $minE, $maxE)
                + 0.15 * $this->minMax($p['reach_7d'], $minR, $maxR)
                + 0.20 * $this->minMax($p['save_rate'] + $p['share_rate'], $minS, $maxS)
            ), 1);

            return $p;
        })->values();
    }

    public function getPostDetail(int $id): ?array
    {
        $all = $this->getEnrichedPosts()->sortByDesc('score')->values();
        $rank = $all->search(fn (array $p) => (int) $p['id'] === $id);

        if ($rank === false) {
            return null;
        }

        return [
            'post' => $all->get($rank),
            'rank' => $rank + 1,
            'total_ranked' => $all->count(),
            'metrics' => $this->getDailyPostMetrics()->where('post_id', $id)->sortBy('date')->values(),
        ];
    }

    // ------------------------------------------------------------------
    // Dashboard
    // ------------------------------------------------------------------

    public function getDashboardSummary(int $days = 30): array
    {
        $end = $this->anchorDate();
        $cur = [$end->copy()->subDays($days - 1)->toDateString(), $end->toDateString()];
        $prev = [$end->copy()->subDays($days * 2 - 1)->toDateString(), $end->copy()->subDays($days)->toDateString()];
        $inRange = fn (array $range) => fn (array $m) => $m['date'] >= $range[0] && $m['date'] <= $range[1];

        $acc = $this->getAccountMetrics();
        $accCur = $acc->filter($inRange($cur));
        $accPrev = $acc->filter($inRange($prev));

        $pct = fn (float $a, float $b) => $b > 0 ? round(($a - $b) / $b * 100, 1) : 0.0;

        $daily = $this->getDailyPostMetrics();
        $er = function (Collection $rows) {
            $reach = $rows->sum('d_reach');
            $int = $rows->sum(fn ($m) => $m['d_likes'] + $m['d_comments'] + $m['d_shares'] + $m['d_saves']);

            return $reach > 0 ? round($int / $reach * 100, 1) : 0.0;
        };
        $curEr = $er($daily->filter($inRange($cur)));
        $prevEr = $er($daily->filter($inRange($prev)));

        $posts = Post::query()->get(['posted_at']);
        $postsIn = fn (array $range) => $posts->filter(function (Post $p) use ($range) {
            $d = $p->posted_at->timezone('Asia/Jakarta')->toDateString();

            return $d >= $range[0] && $d <= $range[1];
        })->count();

        $followersEnd = $accCur->last()['followers_count'] ?? 0;
        $followersStart = $accPrev->last()['followers_count'] ?? ($accCur->first()['followers_count'] ?? 0);

        $recs = $this->getRecommendations();

        return [
            'views' => (int) $accCur->sum('views'),
            'views_delta_pct' => $pct($accCur->sum('views'), $accPrev->sum('views')),
            'reach' => (int) $accCur->sum('reach'),
            'reach_delta_pct' => $pct($accCur->sum('reach'), $accPrev->sum('reach')),
            'engagement_rate' => $curEr,
            'er_delta' => round($curEr - $prevEr, 1),
            'followers' => $followersEnd,
            'followers_delta' => $followersEnd - $followersStart,
            'posts_count' => $postsIn($cur),
            'posts_delta' => $postsIn($cur) - $postsIn($prev),
            'new_recommendations' => $recs->where('status', 'baru')->count(),
            'total_recommendations' => $recs->count(),
            'period_start' => $cur[0],
            'period_end' => $cur[1],
        ];
    }

    /** Tren harian dari insight akun: views, reach, followers. */
    public function getDailyTrend(int $days = 30): array
    {
        $end = $this->anchorDate();
        $start = $end->copy()->subDays($days - 1)->toDateString();

        $rows = $this->getAccountMetrics()
            ->filter(fn (array $m) => $m['date'] >= $start && $m['date'] <= $end->toDateString())
            ->sortBy('date')->values();

        return [
            'labels' => $rows->map(fn ($m) => Carbon::parse($m['date'])->format('j M'))->all(),
            'views' => $rows->pluck('views')->all(),
            'reach' => $rows->pluck('reach')->all(),
            'followers' => $rows->pluck('followers_count')->all(),
            'new_followers' => $rows->pluck('new_followers')->all(),
        ];
    }

    public function getViewsByCategory(int $days = 30): Collection
    {
        $posts = $this->getEnrichedPosts($days)->where('period_views', '>', 0);
        $total = max(1, $posts->sum('period_views'));

        $rows = $this->getCategories()->map(fn (array $cat) => $this->shareRow(
            $cat['id'], $cat['name'], $cat['color'], $posts->where('category_id', $cat['id']), $total
        ));

        $uncategorized = $posts->whereNull('category_id');
        if ($uncategorized->isNotEmpty()) {
            $rows->push($this->shareRow(null, 'Belum dikategorikan', '#A8A29E', $uncategorized, $total));
        }

        return $rows->sortByDesc('views')->values();
    }

    public function getViewsByFormat(int $days = 30): Collection
    {
        $posts = $this->getEnrichedPosts($days)->where('period_views', '>', 0);
        $total = max(1, $posts->sum('period_views'));

        return collect(self::FORMATS)
            ->map(fn (array $meta, string $key) => $this->shareRow($key, $meta['label'], $meta['color'], $posts->where('format', $key), $total))
            ->sortByDesc('views')->values();
    }

    public function getTopPosts(int $days = 30, int $limit = 5): Collection
    {
        return $this->getEnrichedPosts($days)
            ->where('period_views', '>', 0)
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    // ------------------------------------------------------------------
    // Analisis kelompok
    // ------------------------------------------------------------------

    /**
     * Membandingkan kelompok postingan yang diposting dalam periode, memakai views 7 hari
     * pertama agar postingan lama & baru adil (algoritma-analisis.md §3).
     */
    public function getGroupAnalysis(string $dimension, int $days = 90): array
    {
        $posts = $this->getEnrichedPosts($days)->where('posted_in_period', true)->values();
        $overallAvg = max(1, $posts->count() > 0 ? $posts->avg('views_7d') : 1);

        $rows = match ($dimension) {
            'category' => $this->getCategories()
                ->map(fn ($cat) => $this->summarizeGroup($cat['name'], $cat['color'], $posts->where('category_id', $cat['id']), $overallAvg))
                ->when($posts->whereNull('category_id')->isNotEmpty(), fn ($c) => $c->push(
                    $this->summarizeGroup('Belum dikategorikan', '#A8A29E', $posts->whereNull('category_id'), $overallAvg)
                )),
            'format' => collect(self::FORMATS)
                ->map(fn ($meta, $key) => $this->summarizeGroup($meta['label'], $meta['color'], $posts->where('format', $key), $overallAvg)),
            'hashtag' => $this->getHashtags()
                ->reject(fn ($h) => in_array($h['name'], self::BRAND_HASHTAGS, true))
                ->map(fn ($h) => $this->summarizeGroup('#'.$h['name'], '#E4572E',
                    $posts->filter(fn ($p) => in_array($h['id'], $p['hashtag_ids'] ?? [], true)), $overallAvg))
                ->filter(fn ($row) => $row['count'] > 0),
            'caption' => collect([
                ['Pendek (< 80 karakter)', '#669BBC', fn ($p) => $p['caption_length'] < 80],
                ['Sedang (80–200)', '#F3A712', fn ($p) => $p['caption_length'] >= 80 && $p['caption_length'] <= 200],
                ['Panjang (> 200)', '#29335C', fn ($p) => $p['caption_length'] > 200],
            ])->map(fn ($b) => $this->summarizeGroup($b[0], $b[1], $posts->filter($b[2]), $overallAvg)),
            default => collect(),
        };

        return [
            'overall_avg_views' => round($overallAvg),
            'rows' => $rows->filter(fn ($row) => $row['count'] > 0)->sortByDesc('avg_views')->values(),
            'post_count' => $posts->count(),
        ];
    }

    public function getPostingHeatmap(int $days = 90, ?string $format = null): array
    {
        $posts = $this->getEnrichedPosts($days)->where('posted_in_period', true);
        if ($format) {
            $posts = $posts->where('format', $format);
        }

        $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $hourBuckets = [6, 9, 12, 15, 18, 21];

        $buckets = [];
        foreach ($posts as $p) {
            $dt = Carbon::parse($p['posted_at'])->timezone('Asia/Jakarta');
            $bucket = max(6, (int) (floor($dt->hour / 3) * 3));
            $buckets[(int) $dt->format('N')][$bucket][] = $p['views_7d'];
        }

        $series = [];
        $cells = [];
        foreach ($dayNames as $d => $name) {
            $data = [];
            foreach ($hourBuckets as $h) {
                $vals = $buckets[$d][$h] ?? [];
                $avg = $vals ? (int) round(array_sum($vals) / count($vals)) : 0;
                $data[] = ['x' => sprintf('%02d.00', $h), 'y' => $avg, 'count' => count($vals)];
                $cells[] = ['day' => $name, 'hour' => $h, 'avg_views' => $avg, 'count' => count($vals)];
            }
            $series[] = ['name' => $name, 'data' => $data];
        }

        // Slot terbaik hanya dari sel dengan >= 2 postingan agar tidak ditentukan oleh satu postingan viral
        $cells = collect($cells);
        $best = $cells->where('count', '>=', 2)->sortByDesc('avg_views')->first()
            ?? $cells->sortByDesc('avg_views')->first()
            ?? ['day' => '—', 'hour' => 18, 'avg_views' => 0, 'count' => 0];

        return [
            'series' => $series,
            'hours' => $hourBuckets,
            'best_slot' => $best,
            'max_avg' => max(1, $cells->max('avg_views')),
        ];
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    private function shareRow(int|string|null $id, string $name, string $color, Collection $posts, float $total): array
    {
        $views = (int) $posts->sum('period_views');
        $reach = (int) $posts->sum('period_reach');

        return [
            'id' => $id,
            'name' => $name,
            'color' => $color,
            'count' => $posts->count(),
            'views' => $views,
            'share_pct' => round($views / $total * 100, 1),
            'er' => $reach > 0 ? round($posts->sum('period_interactions') / $reach * 100, 2) : 0.0,
        ];
    }

    private function summarizeGroup(string $label, string $color, Collection $group, float $overallAvg): array
    {
        $count = $group->count();
        $avgViews = $count > 0 ? round($group->avg('views_7d')) : 0;
        $reach = $group->sum('reach');

        return [
            'label' => $label,
            'color' => $color,
            'count' => $count,
            'total_views' => (int) $group->sum('views'),
            'avg_views' => $avgViews,
            'avg_er' => $reach > 0 ? round($group->sum('interactions') / $reach * 100, 2) : 0.0,
            'save_rate' => $reach > 0 ? round($group->sum('saves') / $reach * 100, 2) : 0.0,
            'share_rate' => $reach > 0 ? round($group->sum('shares') / $reach * 100, 2) : 0.0,
            'performance_index' => $count > 0 ? round($avgViews / $overallAvg, 2) : 0.0,
            'is_low_data' => $count < 3,
        ];
    }

    private function minMax(float|int $val, float|int $min, float|int $max): float
    {
        return $max <= $min ? 0.5 : ($val - $min) / ($max - $min);
    }
}
