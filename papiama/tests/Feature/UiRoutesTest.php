<?php

namespace Tests\Feature;

use App\Livewire\Accounts\Index as AccountsIndex;
use App\Livewire\Analysis;
use App\Livewire\Auth\Login;
use App\Livewire\Categories\Index as CategoriesIndex;
use App\Livewire\Dashboard;
use App\Livewire\Posts\Index as PostsIndex;
use App\Livewire\Posts\Show as PostsShow;
use App\Livewire\Recommendations;
use App\Livewire\Users\Index as UsersIndex;
use App\Services\DummyAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class UiRoutesTest extends TestCase
{
    use RefreshDatabase;

    private array $admin = ['id' => 1, 'name' => 'Admin Papiama', 'email' => 'admin@papiama.test', 'role' => 'admin'];

    private array $analis = ['id' => 2, 'name' => 'Tim Marketing', 'email' => 'marketing@papiama.test', 'role' => 'analis'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/dashboard', '/postingan', '/analisis', '/rekomendasi', '/akun', '/kategori'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke Dashboard')
            ->assertSee('Instagram Analytics');
    }

    public function test_analis_can_access_analytics_pages_but_not_admin_pages(): void
    {
        $this->withSession(['papiama_user' => $this->analis]);

        $this->get('/dashboard')->assertOk()->assertSee('Followers')->assertSee('@papiama')->assertSee('Views per Format');
        $this->get('/postingan')->assertOk()->assertSee('Ayam Geprek Level 5');
        $this->get('/postingan?view=table')->assertOk()->assertSee('Reach');
        $this->get('/postingan/1')->assertOk()->assertSee('Skor Popularitas')->assertSee('Buka di Instagram');
        $this->get('/analisis')->assertOk()->assertSee('Perbandingan Rata-rata Views');
        $this->get('/rekomendasi')->assertOk()->assertSee('Reels menu baru bertema pedas');

        foreach (['/akun', '/akun/log', '/kategori', '/pengguna'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_admin_can_access_admin_pages(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        $this->get('/akun')->assertOk()->assertSee('@papiama')->assertSee('17841400000000001');
        $this->get('/akun/log')->assertOk()->assertSee('Rate limit');
        $this->get('/kategori')->assertOk()->assertSee('Menu Baru')->assertSee('#menubaru');
        $this->get('/pengguna')->assertOk()->assertSee('marketing@papiama.test');
    }

    public function test_old_multi_platform_routes_are_gone(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        $this->get('/konten')->assertNotFound();
        $this->get('/sumber-data')->assertNotFound();
    }

    public function test_livewire_interactive_components_work(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        Livewire::test(Dashboard::class)->set('period', 7)->assertSee('vs 7 hari sebelumnya');

        foreach (array_keys(Analysis::TABS) as $tab) {
            Livewire::test(Analysis::class)->call('setTab', $tab)->assertSet('tab', $tab)->assertOk();
        }
        Livewire::test(Analysis::class)->call('setTab', 'timing')->assertSee('Heatmap Waktu Posting')->set('heatmapFormat', 'reels')->assertOk();

        Livewire::test(Recommendations::class)->call('updateStatus', 1, 'diterima')->assertSee('Rekomendasi berhasil diterima');

        Livewire::test(PostsIndex::class)
            ->set('search', 'Ayam Geprek')->assertSee('Ayam Geprek Level 5')
            ->set('format', 'reels')->set('view', 'table')->assertOk();

        Livewire::test(AccountsIndex::class)
            ->call('testConnection', 1)->assertSee('berhasil')
            ->call('openCreate')->set('username', '@papiama.cabang2')->set('igUserId', '17841400000000002')
            ->set('accessToken', 'TOKEN-UJI-12345')->call('save')
            ->assertHasNoErrors()->assertSee('@papiama.cabang2');

        Livewire::test(CategoriesIndex::class)->call('reclassify')->assertSee('postingan diperiksa');

        Livewire::test(UsersIndex::class)
            ->call('openCreate')->set('name', 'Analis Baru')->set('email', 'baru@papiama.test')
            ->set('role', 'analis')->call('save')->assertSee('Analis Baru');
    }

    public function test_manual_category_change_is_locked(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        Livewire::test(PostsShow::class, ['id' => 1])
            ->set('categoryId', '6')
            ->assertSee('dikunci');

        $post = app(DummyAnalyticsService::class)->getEnrichedPosts()->firstWhere('id', 1);
        $this->assertSame(6, $post['category_id']);
        $this->assertTrue($post['category_locked']);
    }

    public function test_analytics_follow_dummy_data_patterns(): void
    {
        $service = app(DummyAnalyticsService::class);

        $formats = $service->getGroupAnalysis('format', 90)['rows'];
        $this->assertSame('Reels', $formats->first()['label']);

        $categories = $service->getGroupAnalysis('category', 90)['rows']->take(2)->pluck('label')->all();
        $this->assertContains('Menu Baru', $categories);

        // angka harian dihitung dari selisih snapshot kumulatif
        $rows = $service->getDailyPostMetrics()->where('post_id', 1)->values();
        $this->assertSame($rows->last()['views'], $rows->sum('d_views'));

        // setiap postingan dummy terklasifikasi sesuai kategori aslinya dari kata kunci
        $posts = $service->getEnrichedPosts();
        foreach ($posts as $post) {
            $this->assertSame($post['category_id'], $service->classifyCaption($post['caption']), $post['title']);
        }
    }

    public function test_login_component_allows_quick_login(): void
    {
        Livewire::test(Login::class)->call('quickLogin', 'analis')->assertRedirect('/dashboard');
    }

    public function test_analysis_ai_insight_generates_summary(): void
    {
        $this->withSession(['papiama_user' => $this->analis]);

        config()->set('services.gemini.api_key', 'test-api-key');
        config()->set('services.gemini.model', 'gemini-3.5-flash-lite');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'modelVersion' => 'gemini-3.5-flash-lite',
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'ringkasan' => 'Reels unggul signifikan dalam 90 hari terakhir.',
                                'temuan_utama' => ['Reels tertinggi', 'Carousel ER kuat', 'Foto terendah'],
                                'rekomendasi_aksi' => ['Perbanyak Reels', 'Optimalkan Carousel', 'Evaluasi Foto'],
                                'peringatan' => null,
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        Livewire::test(Analysis::class)
            ->call('generateAiInsight')
            ->assertSet('aiError', null)
            ->assertSee('Reels unggul signifikan dalam 90 hari terakhir.')
            ->assertSee('Perbanyak Reels');
    }

    public function test_instagram_graph_sync_works_with_real_token_format(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        Http::fake([
            'graph.instagram.com/v22.0/me?*' => Http::response([
                'id' => '17841499999999999',
                'username' => 'papiama_real',
                'name' => 'Papiama Official',
                'followers_count' => 15200,
                'media_count' => 1,
            ], 200),
            'graph.instagram.com/v22.0/me/media*' => Http::response([
                'data' => [[
                    'id' => '18000099999999999',
                    'caption' => 'Menu baru ayam pedas #menubaru #pedas',
                    'media_type' => 'VIDEO',
                    'media_product_type' => 'REELS',
                    'permalink' => 'https://www.instagram.com/reel/REAL001/',
                    'thumbnail_url' => 'https://example.com/thumb.jpg',
                    'timestamp' => '2026-12-26T10:00:00+0000',
                    'like_count' => 450,
                    'comments_count' => 32,
                ]],
            ], 200),
            'graph.instagram.com/v22.0/18000099999999999/insights*' => Http::response([
                'data' => [
                    ['name' => 'views', 'values' => [['value' => 12500]]],
                    ['name' => 'reach', 'values' => [['value' => 9800]]],
                    ['name' => 'saved', 'values' => [['value' => 120]]],
                    ['name' => 'shares', 'values' => [['value' => 85]]],
                ],
            ], 200),
            'graph.instagram.com/v22.0/me/insights*' => Http::response([
                'data' => [
                    ['name' => 'reach', 'values' => [['value' => 4200, 'end_time' => '2026-12-26T08:00:00+0000']]],
                    ['name' => 'views', 'values' => [['value' => 6100, 'end_time' => '2026-12-26T08:00:00+0000']]],
                ],
            ], 200),
        ]);

        Livewire::test(AccountsIndex::class)
            ->call('openCreate')
            ->set('username', 'papiama_real')
            ->set('igUserId', '17841499999999999')
            ->set('accessToken', 'IGAAFakeRealToken1234567890')
            ->call('save')
            ->assertHasNoErrors();

        $account = \App\Models\InstagramAccount::query()->where('username', 'papiama_real')->firstOrFail();

        Livewire::test(AccountsIndex::class)
            ->call('testConnection', $account->id)
            ->assertSet('toastType', 'success')
            ->assertSee('15.200 followers')
            ->call('syncNow', $account->id)
            ->assertSet('toastType', 'success')
            ->assertSee('1 postingan');

        $this->assertDatabaseHas('posts', [
            'ig_media_id' => '18000099999999999',
            'format' => 'reels',
            'views' => 12500,
        ]);
    }

    public function test_reset_analytics_data_clears_metrics_and_keeps_accounts_and_pages_working(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        Livewire::test(AccountsIndex::class)
            ->call('resetAnalyticsData')
            ->assertSet('toastType', 'success')
            ->assertSee('berhasil dikosongkan');

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('post_metrics', 0);
        $this->assertDatabaseCount('account_metrics', 0);
        $this->assertDatabaseCount('recommendations', 0);
        $this->assertDatabaseCount('sync_logs', 0);
        $this->assertGreaterThan(0, \App\Models\InstagramAccount::count());
        $this->assertGreaterThan(0, \App\Models\User::count());
        $this->assertGreaterThan(0, \App\Models\Category::count());

        // Pastikan seluruh halaman tetap aman dibuka saat data analitik kosong
        $this->get('/dashboard')->assertOk();
        $this->get('/postingan')->assertOk();
        $this->get('/analisis')->assertOk();
        $this->get('/rekomendasi')->assertOk();
    }

    public function test_recommendations_can_be_generated_instantly_from_existing_posts(): void
    {
        $this->withSession(['papiama_user' => $this->analis]);

        \App\Models\Recommendation::query()->delete();

        Livewire::test(Recommendations::class)
            ->call('generateDemo')
            ->assertSee('Berhasil menghasilkan')
            ->assertSee('rekomendasi instan');

        $this->assertGreaterThanOrEqual(2, \App\Models\Recommendation::count());
    }
}
