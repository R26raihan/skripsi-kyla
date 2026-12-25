<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\InstagramAccount;
use App\Models\Post;
use App\Models\Recommendation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now()->format('Y-m-d H:i:s');

        // 1. Users
        $passwordHash = Hash::make('password');
        foreach ($this->loadJson('users.json') as $u) {
            User::unguarded(function () use ($u, $passwordHash) {
                User::updateOrCreate(
                    ['id' => $u['id']],
                    [
                        'name' => $u['name'],
                        'email' => $u['email'],
                        'role' => $u['role'],
                        'is_active' => true,
                        'last_login_at' => $u['role'] === 'admin'
                            ? Carbon::parse('2026-12-06T08:15:00+07:00')
                            : Carbon::parse('2026-12-05T19:40:00+07:00'),
                        'email_verified_at' => now(),
                        'password' => $passwordHash,
                    ]
                );
            });
        }

        // 2. Instagram Accounts
        foreach ($this->loadJson('instagram_accounts.json') as $a) {
            InstagramAccount::unguarded(function () use ($a) {
                InstagramAccount::updateOrCreate(
                    ['id' => $a['id']],
                    [
                        'ig_user_id' => $a['ig_user_id'],
                        'username' => $a['username'],
                        'name' => $a['name'],
                        'profile_picture_url' => $a['profile_picture_url'],
                        'access_token' => $a['access_token'],
                        'token_expires_at' => $a['token_expires_at'] ? Carbon::parse($a['token_expires_at']) : null,
                        'is_active' => (bool) $a['is_active'],
                        'last_synced_at' => $a['last_synced_at'] ? Carbon::parse($a['last_synced_at']) : null,
                    ]
                );
            });
        }

        // 3. Categories
        foreach ($this->loadJson('categories.json') as $c) {
            Category::unguarded(function () use ($c) {
                Category::updateOrCreate(
                    ['id' => $c['id']],
                    [
                        'name' => $c['name'],
                        'slug' => $c['slug'],
                        'color' => $c['color'],
                        'keywords' => $c['keywords'] ?? [],
                    ]
                );
            });
        }

        // 4. Hashtags
        $hashtagRows = collect($this->loadJson('hashtags.json'))->map(fn (array $h) => [
            'id' => $h['id'],
            'name' => $h['name'],
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::table('hashtags')->upsert($hashtagRows, ['id'], ['name', 'updated_at']);

        // 5. Account Metrics (90 hari)
        $accountMetricRows = collect($this->loadJson('account_metrics.json'))->map(fn (array $m) => [
            'id' => $m['id'],
            'instagram_account_id' => $m['instagram_account_id'],
            'date' => $m['date'],
            'followers_count' => $m['followers_count'],
            'new_followers' => $m['new_followers'],
            'reach' => $m['reach'],
            'views' => $m['views'],
            'profile_views' => $m['profile_views'],
            'website_clicks' => $m['website_clicks'],
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        foreach (array_chunk($accountMetricRows, 200) as $chunk) {
            DB::table('account_metrics')->upsert(
                $chunk,
                ['id'],
                ['followers_count', 'new_followers', 'reach', 'views', 'profile_views', 'website_clicks', 'updated_at']
            );
        }

        // 6. Posts & hashtag_post pivot
        $hashtagPostRows = [];
        foreach ($this->loadJson('posts.json') as $p) {
            Post::unguarded(function () use ($p) {
                Post::updateOrCreate(
                    ['id' => $p['id']],
                    [
                        'instagram_account_id' => $p['instagram_account_id'],
                        'category_id' => $p['category_id'],
                        'ig_media_id' => $p['ig_media_id'],
                        'media_type' => $p['media_type'],
                        'media_product_type' => $p['media_product_type'],
                        'format' => $p['format'],
                        'caption' => $p['caption'],
                        'caption_length' => $p['caption_length'],
                        'permalink' => $p['permalink'],
                        'thumbnail_url' => $p['thumbnail_url'],
                        'posted_at' => Carbon::parse($p['posted_at'])->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
                        'category_locked' => (bool) ($p['category_locked'] ?? false),
                        'views' => $p['views'],
                        'reach' => $p['reach'],
                        'engagement_rate' => $p['engagement_rate'],
                    ]
                );
            });

            foreach ($p['hashtag_ids'] ?? [] as $hashtagId) {
                $hashtagPostRows[] = [
                    'hashtag_id' => $hashtagId,
                    'post_id' => $p['id'],
                ];
            }
        }

        if ($hashtagPostRows !== []) {
            foreach (array_chunk($hashtagPostRows, 500) as $chunk) {
                DB::table('hashtag_post')->insertOrIgnore($chunk);
            }
        }

        // 7. Post Metrics (2.160 snapshot kumulatif)
        $postMetricRows = collect($this->loadJson('post_metrics.json'))->map(fn (array $m) => [
            'id' => $m['id'],
            'post_id' => $m['post_id'],
            'date' => $m['date'],
            'views' => $m['views'],
            'reach' => $m['reach'],
            'likes' => $m['likes'],
            'comments' => $m['comments'],
            'shares' => $m['shares'],
            'saves' => $m['saves'],
            'avg_watch_ms' => $m['avg_watch_ms'],
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        foreach (array_chunk($postMetricRows, 500) as $chunk) {
            DB::table('post_metrics')->upsert(
                $chunk,
                ['id'],
                ['views', 'reach', 'likes', 'comments', 'shares', 'saves', 'avg_watch_ms', 'updated_at']
            );
        }

        // 8. Sync Logs
        $syncLogRows = collect($this->loadJson('sync_logs.json'))->map(fn (array $l) => [
            'id' => $l['id'],
            'instagram_account_id' => $l['instagram_account_id'],
            'status' => $l['status'],
            'posts_synced' => $l['posts_synced'],
            'metrics_synced' => $l['metrics_synced'],
            'message' => $l['message'],
            'started_at' => $l['started_at'] ? Carbon::parse($l['started_at'])->timezone(config('app.timezone'))->format('Y-m-d H:i:s') : null,
            'finished_at' => $l['finished_at'] ? Carbon::parse($l['finished_at'])->timezone(config('app.timezone'))->format('Y-m-d H:i:s') : null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::table('sync_logs')->upsert(
            $syncLogRows,
            ['id'],
            ['status', 'posts_synced', 'metrics_synced', 'message', 'started_at', 'finished_at', 'updated_at']
        );

        // 9. Recommendations + pivots (post_recommendation, hashtag_recommendation)
        $postRecRows = [];
        $hashtagRecRows = [];
        foreach ($this->loadJson('recommendations.json') as $r) {
            Recommendation::unguarded(function () use ($r) {
                Recommendation::updateOrCreate(
                    ['id' => $r['id']],
                    [
                        'instagram_account_id' => $r['instagram_account_id'],
                        'category_id' => $r['category_id'],
                        'format' => $r['format'],
                        'title' => $r['title'],
                        'reason' => $r['reason'],
                        'score' => $r['score'],
                        'suggested_day' => $r['suggested_day'],
                        'suggested_hour' => $r['suggested_hour'],
                        'status' => $r['status'],
                        'reviewed_by' => $r['reviewed_by'],
                        'reviewed_at' => $r['status'] !== 'baru'
                            ? Carbon::parse('2026-12-06T09:30:00+07:00')
                            : null,
                        'period_start' => $r['period_start'],
                        'period_end' => $r['period_end'],
                    ]
                );
            });

            foreach ($r['post_ids'] ?? [] as $postId) {
                $postRecRows[] = [
                    'post_id' => $postId,
                    'recommendation_id' => $r['id'],
                ];
            }

            foreach ($r['hashtag_ids'] ?? [] as $hashtagId) {
                $hashtagRecRows[] = [
                    'hashtag_id' => $hashtagId,
                    'recommendation_id' => $r['id'],
                ];
            }
        }

        if ($postRecRows !== []) {
            DB::table('post_recommendation')->insertOrIgnore($postRecRows);
        }

        if ($hashtagRecRows !== []) {
            DB::table('hashtag_recommendation')->insertOrIgnore($hashtagRecRows);
        }

        if (DB::getDriverName() === 'pgsql') {
            $tables = [
                'users',
                'instagram_accounts',
                'account_metrics',
                'categories',
                'hashtags',
                'posts',
                'post_metrics',
                'sync_logs',
                'recommendations',
            ];

            foreach ($tables as $table) {
                DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE((SELECT MAX(id) FROM {$table}), 1), true)");
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function loadJson(string $filename): array
    {
        $path = base_path('docs/05-data-dummy/'.$filename);
        $decoded = file_exists($path) ? json_decode(file_get_contents($path), true) : null;

        return is_array($decoded) ? $decoded : [];
    }
}
