<?php

namespace App\Livewire\Accounts;

use App\Models\AccountMetric;
use App\Models\Hashtag;
use App\Models\InstagramAccount;
use App\Models\Post;
use App\Models\PostMetric;
use App\Models\Recommendation;
use App\Models\SyncLog;
use App\Services\DummyAnalyticsService;
use App\Services\InstagramGraphService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Akun Instagram')]
class Index extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $username = '';

    public string $igUserId = '';

    public string $accessToken = '';

    public bool $isActive = true;

    public ?string $toastMessage = null;

    public string $toastType = 'success';

    /** Detail data yang baru saja ditarik saat klik Sinkron Sekarang. */
    public ?array $lastSyncDetail = null;

    public function openCreate(): void
    {
        $this->reset(['editingId', 'username', 'igUserId', 'accessToken']);
        $this->isActive = true;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function openEdit(int $id, DummyAnalyticsService $service): void
    {
        $account = $service->getAccounts()->firstWhere('id', $id);
        if (! $account) {
            return;
        }

        $this->editingId = $id;
        $this->username = $account['username'];
        $this->igUserId = $account['ig_user_id'];
        $this->accessToken = '';
        $this->isActive = (bool) $account['is_active'];
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(DummyAnalyticsService $service): void
    {
        $this->username = ltrim(trim($this->username), '@');

        $this->validate([
            'username' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9._]+$/'],
            'igUserId' => ['required', 'digits_between:5,30'],
            'accessToken' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:8'],
        ], [
            'username.required' => 'Username Instagram wajib diisi.',
            'username.regex' => 'Username hanya boleh huruf, angka, titik, dan garis bawah.',
            'igUserId.required' => 'IG User ID wajib diisi.',
            'igUserId.digits_between' => 'IG User ID berupa angka.',
            'accessToken.required' => 'Access token wajib diisi.',
            'accessToken.min' => 'Access token terlalu pendek.',
        ]);

        $accounts = $service->getAccounts();
        $rawToken = trim($this->accessToken);
        $masked = $rawToken !== '' ? '••••'.substr($rawToken, -4) : null;

        if ($this->editingId) {
            $accounts = $accounts->map(function (array $a) use ($masked, $rawToken) {
                if ((int) $a['id'] === $this->editingId) {
                    $a['username'] = $this->username;
                    $a['ig_user_id'] = $this->igUserId;
                    $a['is_active'] = $this->isActive;
                    if ($masked) {
                        $a['access_token'] = $rawToken;
                        $a['token_masked'] = $masked;
                        $a['token_expires_at'] = now('Asia/Jakarta')->addDays(60)->toIso8601String();
                    }
                }

                return $a;
            });
            $this->toastMessage = "Akun @{$this->username} berhasil diperbarui.";
        } else {
            $accounts->push([
                'ig_user_id' => $this->igUserId,
                'username' => $this->username,
                'name' => $this->username,
                'profile_picture_url' => 'https://picsum.photos/seed/'.$this->username.'/200/200',
                'access_token' => $rawToken,
                'token_masked' => $masked,
                'token_expires_at' => now('Asia/Jakarta')->addDays(60)->toIso8601String(),
                'is_active' => $this->isActive,
                'last_synced_at' => null,
            ]);
            $this->toastMessage = app(InstagramGraphService::class)->isRealToken($rawToken)
                ? "Akun @{$this->username} berhasil dihubungkan. Klik 'Tes Koneksi' atau 'Sinkron Sekarang' untuk menarik data asli."
                : "Akun @{$this->username} berhasil disimpan. Masukkan Access Token Meta (IGAA.../EAA...) untuk menarik data langsung dari Instagram.";
        }

        $service->saveAccounts($accounts);
        $this->toastType = 'success';
        $this->showModal = false;
    }

    public function toggleActive(int $id, DummyAnalyticsService $service): void
    {
        $service->saveAccounts($service->getAccounts()->map(function (array $a) use ($id) {
            if ((int) $a['id'] === $id) {
                $a['is_active'] = ! $a['is_active'];
            }

            return $a;
        }));
        $this->toastType = 'success';
        $this->toastMessage = 'Status sinkronisasi akun diperbarui.';
    }

    public function testConnection(int $id, DummyAnalyticsService $service, InstagramGraphService $graph): void
    {
        $model = InstagramAccount::query()->find($id);
        if (! $model) {
            return;
        }

        $token = '';
        try {
            $token = (string) $model->access_token;
        } catch (\Throwable) {
            $token = '';
        }

        if ($graph->isRealToken($token)) {
            $result = $graph->testConnection($model);
            if ($result['ok']) {
                $followers = $result['profile']['followers_count'] ?? null;
                $username = $result['profile']['username'] ?? $model->username;
                $this->toastType = 'success';
                $this->toastMessage = "Koneksi Instagram Graph API berhasil untuk @{$username}"
                    .($followers !== null ? ' ('.number_format((int) $followers, 0, ',', '.').' followers).' : '.');
            } else {
                $this->toastType = 'error';
                $this->toastMessage = $result['error'] ?? 'Koneksi ke Instagram Graph API gagal.';
            }

            return;
        }

        $account = $service->getAccounts()->firstWhere('id', $id);
        $this->toastType = 'success';
        $this->toastMessage = "Koneksi ke Instagram Graph API (mock) untuk @{$account['username']} berhasil — profil & izin insight terbaca.";
    }

    public function syncNow(int $id, DummyAnalyticsService $service, InstagramGraphService $graph): void
    {
        $model = InstagramAccount::query()->find($id);
        if (! $model) {
            return;
        }

        $token = '';
        try {
            $token = (string) $model->access_token;
        } catch (\Throwable) {
            $token = '';
        }

        if ($graph->isRealToken($token)) {
            $result = $graph->syncAccount($model, $service);
            $this->toastType = $result['ok'] ? 'success' : 'error';
            $this->toastMessage = $result['message'];
            $this->lastSyncDetail = array_merge($result, [
                'username' => $model->username,
                'ig_user_id' => $model->ig_user_id,
            ]);

            return;
        }

        $account = $service->getAccounts()->firstWhere('id', $id);
        if (! $account) {
            return;
        }

        $now = now('Asia/Jakarta');
        $service->saveAccounts($service->getAccounts()->map(function (array $a) use ($id, $now) {
            if ((int) $a['id'] === $id) {
                $a['last_synced_at'] = $now->toIso8601String();
            }

            return $a;
        }));

        $isDummyAccount = $account['username'] === 'papiama';
        $logs = $service->getSyncLogs();
        $logs->prepend([
            'instagram_account_id' => $id,
            'status' => 'berhasil',
            'posts_synced' => $isDummyAccount ? 46 : 0,
            'metrics_synced' => $isDummyAccount ? 46 : 0,
            'message' => 'Sinkronisasi manual',
            'started_at' => $now->copy()->subSeconds(4)->toIso8601String(),
            'finished_at' => $now->toIso8601String(),
        ]);
        $service->saveSyncLogs($logs);

        $this->toastType = 'success';
        $this->toastMessage = "Sinkronisasi @{$account['username']} selesai dan tercatat di log.";
    }

    /**
     * Mengosongkan seluruh data analitik (postingan, metrik, hashtag, rekomendasi, log)
     * tanpa menghapus akun login, akun Instagram, kategori, maupun rencana konten.
     */
    public function resetAnalyticsData(): void
    {
        DB::transaction(function () {
            PostMetric::query()->delete();
            DB::table('hashtag_post')->delete();
            Post::query()->delete();
            Hashtag::query()->delete();
            AccountMetric::query()->delete();
            Recommendation::query()->delete();
            SyncLog::query()->delete();
            InstagramAccount::query()->update(['last_synced_at' => null]);
        });

        $this->toastType = 'success';
        $this->toastMessage = 'Seluruh data analitik (postingan, metrik, hashtag, rekomendasi, log) berhasil dikosongkan. Akun Instagram & kategori tetap aman.';
    }

    public function render(DummyAnalyticsService $service)
    {
        return view('livewire.accounts.index', [
            'accounts' => $service->getAccounts(),
            'recentLogs' => $service->getSyncLogs()->take(3),
        ]);
    }
}
