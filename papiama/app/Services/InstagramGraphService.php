<?php

namespace App\Services;

use App\Models\AccountMetric;
use App\Models\Hashtag;
use App\Models\InstagramAccount;
use App\Models\Post;
use App\Models\PostMetric;
use App\Models\SyncLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Integrasi resmi Instagram Graph API (mendukung Instagram Login `IGAA...`
 * maupun Facebook Login `EAA...`) untuk sinkronisasi profil, postingan,
 * dan insight ke database analitik Papiama.
 */
class InstagramGraphService
{
    public const API_VERSION = 'v22.0';

    public function isRealToken(?string $token): bool
    {
        $token = trim((string) $token);

        if ($token === '' || str_starts_with($token, 'IG-DUMMY') || str_starts_with($token, 'TOKEN-UJI')) {
            return false;
        }

        return str_starts_with($token, 'IG') || str_starts_with($token, 'EAA');
    }

    public function baseUrlForToken(string $token): string
    {
        $token = trim($token);

        if (str_starts_with($token, 'IG')) {
            return 'https://graph.instagram.com/'.self::API_VERSION;
        }

        return 'https://graph.facebook.com/'.self::API_VERSION;
    }

    /**
     * Menguji validitas access token dan mengambil ringkasan profil akun.
     *
     * @return array{ok: bool, profile?: array<string, mixed>, error?: string}
     */
    public function testConnection(InstagramAccount $account): array
    {
        $token = $this->decryptToken($account);
        if (! $this->isRealToken($token)) {
            return [
                'ok' => false,
                'error' => 'Token bukan token Meta/Instagram asli.',
            ];
        }

        $baseUrl = $this->baseUrlForToken($token);
        $target = str_starts_with($token, 'IG') ? 'me' : $account->ig_user_id;

        try {
            $response = Http::timeout(20)
                ->acceptJson()
                ->get("{$baseUrl}/{$target}", [
                    'fields' => 'id,username,name,profile_picture_url,followers_count,media_count',
                    'access_token' => $token,
                ]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'error' => 'Gagal menghubungi Instagram Graph API: '.$e->getMessage(),
            ];
        }

        if ($response->failed()) {
            return [
                'ok' => false,
                'error' => $this->formatGraphError($response->json(), $response->status()),
            ];
        }

        $profile = $response->json();
        $updates = array_filter([
            'username' => $profile['username'] ?? null,
            'name' => $profile['name'] ?? ($profile['username'] ?? null),
            'profile_picture_url' => isset($profile['profile_picture_url'])
                ? (string) $profile['profile_picture_url']
                : null,
        ], fn ($v) => $v !== null && $v !== '');

        if (! empty($updates)) {
            $account->update($updates);
        }

        return [
            'ok' => true,
            'profile' => $profile,
        ];
    }

    /**
     * Menarik profil, postingan, insight postingan, dan insight akun harian
     * dari Instagram Graph API lalu menyimpannya ke database.
     *
     * @return array{ok: bool, posts_synced: int, metrics_synced: int, message: string}
     */
    public function syncAccount(InstagramAccount $account, DummyAnalyticsService $analytics): array
    {
        $startedAt = now('Asia/Jakarta');
        $token = $this->decryptToken($account);
        $baseUrl = $this->baseUrlForToken($token);
        $isIgLogin = str_starts_with($token, 'IG');
        $target = $isIgLogin ? 'me' : $account->ig_user_id;

        // 1. Ambil profil akun
        $profileCheck = $this->testConnection($account);
        if (! $profileCheck['ok']) {
            $this->logSync($account, 'gagal', 0, 0, $profileCheck['error'] ?? 'Gagal terhubung ke API', $startedAt);

            return [
                'ok' => false,
                'posts_synced' => 0,
                'metrics_synced' => 0,
                'message' => $profileCheck['error'] ?? 'Gagal terhubung ke Instagram Graph API.',
            ];
        }

        $profile = $profileCheck['profile'] ?? [];
        $followersCount = (int) ($profile['followers_count'] ?? 0);
        $today = now('Asia/Jakarta')->toDateString();

        // 2. Ambil daftar media (hingga 50 postingan terbaru)
        try {
            $mediaResp = Http::timeout(25)
                ->acceptJson()
                ->get("{$baseUrl}/{$target}/media", [
                    'fields' => 'id,caption,media_type,media_product_type,permalink,thumbnail_url,media_url,timestamp,like_count,comments_count',
                    'limit' => 50,
                    'access_token' => $token,
                ]);
        } catch (\Throwable $e) {
            $msg = 'Gagal mengambil daftar postingan: '.$e->getMessage();
            $this->logSync($account, 'gagal', 0, 0, $msg, $startedAt);

            return ['ok' => false, 'posts_synced' => 0, 'metrics_synced' => 0, 'message' => $msg];
        }

        if ($mediaResp->failed()) {
            $msg = $this->formatGraphError($mediaResp->json(), $mediaResp->status());
            $this->logSync($account, 'gagal', 0, 0, $msg, $startedAt);

            return ['ok' => false, 'posts_synced' => 0, 'metrics_synced' => 0, 'message' => $msg];
        }

        $items = array_values(array_filter(
            (array) ($mediaResp->json('data') ?? []),
            fn ($item) => ! empty($item['id'])
        ));
        $postsSynced = 0;
        $metricsSynced = 0;
        $insightsAvailable = 0;

        // Ambil insight postingan secara paralel (batch 10) agar cepat & anti-timeout di Vercel
        $batchResult = $this->fetchMediaInsightsBatch($baseUrl, $items, $token);
        $insightsByMediaId = $batchResult['insights'];
        $insightSampleError = $batchResult['sample_error'];
        $syncedItemsPreview = [];

        foreach ($items as $item) {
            $mediaId = (string) $item['id'];
            $mediaType = in_array($item['media_type'] ?? '', ['IMAGE', 'VIDEO', 'CAROUSEL_ALBUM'], true)
                ? $item['media_type']
                : 'IMAGE';
            $productType = strtoupper((string) ($item['media_product_type'] ?? 'FEED')) === 'REELS'
                ? 'REELS'
                : 'FEED';
            $format = match (true) {
                $productType === 'REELS' => 'reels',
                $mediaType === 'CAROUSEL_ALBUM' => 'carousel',
                default => 'foto',
            };

            $caption = (string) ($item['caption'] ?? '');
            $postedAt = ! empty($item['timestamp'])
                ? Carbon::parse($item['timestamp'])->timezone('Asia/Jakarta')
                : now('Asia/Jakarta');

            $thumbnail = $item['thumbnail_url'] ?? $item['media_url'] ?? null;
            if ($thumbnail !== null) {
                $thumbnail = (string) $thumbnail;
            }

            $insights = $insightsByMediaId[$mediaId] ?? [];
            if (! empty($insights)) {
                $insightsAvailable++;
            }

            $likes = (int) ($insights['likes'] ?? $item['like_count'] ?? 0);
            $comments = (int) ($insights['comments'] ?? $item['comments_count'] ?? 0);
            $shares = (int) ($insights['shares'] ?? 0);
            $saves = (int) ($insights['saved'] ?? 0);
            $reach = (int) ($insights['reach'] ?? 0);
            $views = (int) ($insights['views'] ?? $reach);
            $avgWatchMs = isset($insights['ig_reels_avg_watch_time']) ? (int) $insights['ig_reels_avg_watch_time'] : null;

            $interactions = $likes + $comments + $shares + $saves;
            $er = $reach > 0 ? round(($interactions / $reach) * 100, 2) : 0.0;

            $existing = Post::query()->where('ig_media_id', $mediaId)->first();
            $categoryId = ($existing && $existing->category_locked)
                ? $existing->category_id
                : $analytics->classifyCaption($caption);

            $post = Post::query()->updateOrCreate(
                ['ig_media_id' => $mediaId],
                [
                    'instagram_account_id' => $account->id,
                    'category_id' => $categoryId,
                    'media_type' => $mediaType,
                    'media_product_type' => $productType,
                    'format' => $format,
                    'caption' => $caption,
                    'caption_length' => min(65535, mb_strlen($caption)),
                    'permalink' => isset($item['permalink']) ? mb_substr((string) $item['permalink'], 0, 255) : null,
                    'thumbnail_url' => $thumbnail,
                    'posted_at' => $postedAt,
                    'views' => $views,
                    'reach' => $reach,
                    'engagement_rate' => $er,
                ]
            );

            $this->syncHashtags($post, $caption);

            PostMetric::query()->updateOrCreate(
                ['post_id' => $post->id, 'date' => $today],
                [
                    'views' => $views,
                    'reach' => $reach,
                    'likes' => $likes,
                    'comments' => $comments,
                    'shares' => $shares,
                    'saves' => $saves,
                    'avg_watch_ms' => $avgWatchMs,
                ]
            );

            $postsSynced++;
            $metricsSynced++;

            $syncedItemsPreview[] = [
                'ig_media_id' => $mediaId,
                'title' => trim(strtok($caption, "\n") ?: '') ?: 'Tanpa caption',
                'format' => $format,
                'posted_at' => $postedAt->format('d M Y'),
                'views' => $views,
                'reach' => $reach,
                'likes' => $likes,
                'comments' => $comments,
                'shares' => $shares,
                'saves' => $saves,
                'er' => $er,
            ];
        }

        // 3. Ambil insight akun harian (28 hari terakhir) + simpan snapshot followers hari ini
        $accountInsights = $this->syncAccountInsights($account, $baseUrl, $target, $token, $followersCount, $today);
        $accountMetricsSynced = $accountInsights['days_synced'];

        $account->update(['last_synced_at' => now('Asia/Jakarta')]);

        $msg = "Sinkronisasi Graph API berhasil: {$postsSynced} postingan, {$insightsAvailable}/{$postsSynced} insight postingan terbaca, {$accountMetricsSynced} hari metrik akun.";
        if ($postsSynced > 0 && $insightsAvailable === 0) {
            $msg .= $insightSampleError
                ? " Error insight Meta: {$insightSampleError}"
                : ' (Catatan: views/reach bernilai 0 — pastikan token memiliki izin instagram_manage_insights.)';
        }
        $this->logSync($account, 'berhasil', $postsSynced, $metricsSynced, $msg, $startedAt);

        return [
            'ok' => true,
            'posts_synced' => $postsSynced,
            'metrics_synced' => $metricsSynced,
            'insights_available' => $insightsAvailable,
            'account_metrics_synced' => $accountMetricsSynced,
            'followers_count' => $followersCount,
            'account_totals' => $accountInsights['totals'],
            'insight_error' => $insightSampleError,
            'account_insight_error' => $accountInsights['error'],
            'synced_at' => now('Asia/Jakarta')->format('d M Y, H:i:s').' WIB',
            'items' => $syncedItemsPreview,
            'message' => $msg,
        ];
    }

    /**
     * Ambil insight postingan secara paralel per batch 10 agar cepat di serverless.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{insights: array<string, array<string, int>>, sample_error: string|null}
     */
    private function fetchMediaInsightsBatch(string $baseUrl, array $items, string $token): array
    {
        $results = [];
        $sampleError = null;

        foreach (array_chunk($items, 10) as $chunk) {
            $responses = Http::pool(function ($pool) use ($chunk, $baseUrl, $token) {
                foreach ($chunk as $item) {
                    $mediaId = (string) $item['id'];
                    $pool->as($mediaId)
                        ->timeout(10)
                        ->acceptJson()
                        ->get("{$baseUrl}/{$mediaId}/insights", [
                            'metric' => 'views,reach,saved,shares',
                            'access_token' => $token,
                        ]);
                }
            });

            foreach ($chunk as $item) {
                $mediaId = (string) $item['id'];
                $resp = $responses[$mediaId] ?? null;

                if ($resp instanceof \Illuminate\Http\Client\Response && $resp->ok()) {
                    $out = [];
                    foreach ((array) $resp->json('data', []) as $row) {
                        $name = (string) ($row['name'] ?? '');
                        $val = data_get($row, 'values.0.value');
                        if ($name !== '' && is_numeric($val)) {
                            $out[$name] = (int) $val;
                        }
                    }
                    $results[$mediaId] = $out;
                } else {
                    if ($sampleError === null) {
                        if ($resp instanceof \Illuminate\Http\Client\Response) {
                            $sampleError = $this->formatGraphError($resp->json(), $resp->status());
                        } elseif ($resp instanceof \Throwable) {
                            $sampleError = $resp->getMessage();
                        }
                    }
                    $results[$mediaId] = [];
                }
            }
        }

        return [
            'insights' => $results,
            'sample_error' => $sampleError,
        ];
    }

    /** @return array{days_synced: int, totals: array<string, int>, error: string|null} */
    private function syncAccountInsights(
        InstagramAccount $account,
        string $baseUrl,
        string $target,
        string $token,
        int $followersCount,
        string $today,
    ): array {
        $byDate = [];
        $totals = ['views' => 0, 'profile_views' => 0, 'website_clicks' => 0];
        $error = null;

        try {
            $since = now('Asia/Jakarta')->subDays(28)->startOfDay()->timestamp;
            $until = now('Asia/Jakarta')->endOfDay()->timestamp;

            // 1. Time-series harian: reach & follower_count
            $seriesResp = Http::timeout(15)
                ->acceptJson()
                ->get("{$baseUrl}/{$target}/insights", [
                    'metric' => 'reach,follower_count',
                    'period' => 'day',
                    'since' => $since,
                    'until' => $until,
                    'access_token' => $token,
                ]);

            if ($seriesResp->ok()) {
                foreach ((array) $seriesResp->json('data', []) as $series) {
                    $metricName = (string) ($series['name'] ?? '');
                    foreach ((array) ($series['values'] ?? []) as $point) {
                        if (empty($point['end_time'])) {
                            continue;
                        }
                        $date = Carbon::parse($point['end_time'])->timezone('Asia/Jakarta')->toDateString();
                        $byDate[$date][$metricName] = (int) ($point['value'] ?? 0);
                    }
                }
            } else {
                $error = $this->formatGraphError($seriesResp->json(), $seriesResp->status());
            }

            // 2. Total-value periode: views, profile_views, website_clicks (wajib metric_type=total_value di Graph API v22+)
            $totalsResp = Http::timeout(15)
                ->acceptJson()
                ->get("{$baseUrl}/{$target}/insights", [
                    'metric' => 'views,profile_views,website_clicks',
                    'period' => 'day',
                    'metric_type' => 'total_value',
                    'since' => $since,
                    'until' => $until,
                    'access_token' => $token,
                ]);

            if ($totalsResp->ok()) {
                foreach ((array) $totalsResp->json('data', []) as $row) {
                    $metricName = (string) ($row['name'] ?? '');
                    $val = data_get($row, 'total_value.value');
                    if ($metricName !== '' && is_numeric($val)) {
                        $byDate[$today][$metricName] = (int) $val;
                        $totals[$metricName] = (int) $val;
                    }
                }
            } elseif ($error === null) {
                $error = $this->formatGraphError($totalsResp->json(), $totalsResp->status());
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        if (! isset($byDate[$today])) {
            $byDate[$today] = [];
        }

        ksort($byDate);
        $count = 0;

        foreach ($byDate as $date => $vals) {
            AccountMetric::query()->updateOrCreate(
                ['instagram_account_id' => $account->id, 'date' => $date],
                [
                    'followers_count' => $date === $today && $followersCount > 0
                        ? $followersCount
                        : (int) ($vals['followers_count'] ?? $followersCount),
                    'new_followers' => (int) ($vals['follower_count'] ?? 0),
                    'reach' => (int) ($vals['reach'] ?? 0),
                    'views' => (int) ($vals['views'] ?? 0),
                    'profile_views' => (int) ($vals['profile_views'] ?? 0),
                    'website_clicks' => (int) ($vals['website_clicks'] ?? 0),
                ]
            );
            $count++;
        }

        return [
            'days_synced' => $count,
            'totals' => $totals,
            'error' => $error,
        ];
    }

    private function syncHashtags(Post $post, string $caption): void
    {
        preg_match_all('/#([A-Za-z0-9_]+)/u', $caption, $matches);
        $names = collect($matches[1] ?? [])
            ->map(fn ($tag) => mb_strtolower((string) $tag))
            ->unique()
            ->take(30);

        if ($names->isEmpty()) {
            $post->hashtags()->sync([]);

            return;
        }

        $ids = $names->map(fn (string $name) => Hashtag::query()->firstOrCreate(['name' => $name])->id)->all();
        $post->hashtags()->sync($ids);
    }

    private function decryptToken(InstagramAccount $account): string
    {
        try {
            return trim((string) $account->access_token);
        } catch (\Throwable) {
            return '';
        }
    }

    private function formatGraphError(?array $json, int $status): string
    {
        $code = data_get($json, 'error.code');
        $message = (string) data_get($json, 'error.message', 'Permintaan ke Instagram Graph API gagal.');

        if ((int) $code === 190) {
            return "Token tidak valid atau sudah kedaluwarsa (code 190): {$message}";
        }

        if (in_array((int) $code, [4, 17, 32], true)) {
            return "Rate limit Instagram API tercapai (code {$code}): {$message}";
        }

        return "Instagram Graph API error (HTTP {$status}".($code ? ", code {$code}" : '')."): {$message}";
    }

    private function logSync(
        InstagramAccount $account,
        string $status,
        int $postsSynced,
        int $metricsSynced,
        string $message,
        Carbon $startedAt,
    ): void {
        SyncLog::query()->create([
            'instagram_account_id' => $account->id,
            'status' => $status,
            'posts_synced' => $postsSynced,
            'metrics_synced' => $metricsSynced,
            'message' => mb_substr($message, 0, 500),
            'started_at' => $startedAt,
            'finished_at' => now('Asia/Jakarta'),
        ]);
    }
}
