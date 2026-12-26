<?php

use App\Livewire\Accounts\Index as AccountsIndex;
use App\Livewire\Accounts\Logs as AccountsLogs;
use App\Livewire\Analysis;
use App\Livewire\Auth\Login;
use App\Livewire\Categories\Index as CategoriesIndex;
use App\Livewire\Dashboard;
use App\Livewire\Planner\Calendar as PlannerCalendar;
use App\Livewire\Planner\Index as PlannerIndex;
use App\Livewire\Posts\Index as PostsIndex;
use App\Livewire\Posts\Show as PostsShow;
use App\Livewire\Recommendations;
use App\Livewire\Users\Index as UsersIndex;
use App\Services\DummyAnalyticsService;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::get('/dokumentasi', function () {
    $path = base_path('docs/dokumentasi-skripsi.html');
    abort_unless(file_exists($path), 404);

    return response()->file($path, ['Content-Type' => 'text/html; charset=UTF-8']);
})->name('docs.html');

Route::get('/dokumentasi/pdf', function () {
    $path = base_path('docs/dokumentasi-skripsi-papiama.pdf');
    abort_unless(file_exists($path), 404, 'File PDF belum digenerate. Jalankan docs/export-pdf.sh.');

    return response()->download($path, 'dokumentasi-skripsi-papiama.pdf', [
        'Content-Type' => 'application/pdf',
    ]);
})->name('docs.pdf');

Route::get('/dokumentasi/gambar/{filename}', function (string $filename) {
    abort_unless(preg_match('/^[a-zA-Z0-9._-]+\.(png|svg)$/', $filename) === 1, 404);
    $path = base_path('docs/gambar-skripsi/'.$filename);
    abort_unless(file_exists($path), 404);

    return response()->download($path, $filename);
})->name('docs.image');

Route::get('/login', Login::class)->name('login');

Route::post('/logout', function () {
    session()->forget('papiama_user');

    return redirect()->route('login');
})->name('logout');

Route::post('/demo/switch-role', function (DummyAnalyticsService $service) {
    $currentRole = session('papiama_user.role', 'admin');
    $targetRole = $currentRole === 'admin' ? 'analis' : 'admin';
    $user = $service->getUsers()->firstWhere('role', $targetRole);

    if ($user) {
        session(['papiama_user' => $user]);
    }

    return redirect()->route('dashboard');
})->middleware('demo.auth')->name('demo.switch-role');

Route::middleware('demo.auth')->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/postingan', PostsIndex::class)->name('posts.index');
    Route::get('/postingan/{id}', PostsShow::class)->whereNumber('id')->name('posts.show');
    Route::get('/analisis', Analysis::class)->name('analysis');
    Route::get('/rekomendasi', Recommendations::class)->name('recommendations');
    Route::get('/perencanaan', PlannerIndex::class)->name('planner.index');
    Route::get('/kalender', PlannerCalendar::class)->name('planner.calendar');

    Route::middleware('demo.admin')->group(function () {
        Route::get('/akun', AccountsIndex::class)->name('accounts.index');
        Route::get('/akun/log', AccountsLogs::class)->name('accounts.logs');
        Route::get('/kategori', CategoriesIndex::class)->name('categories.index');
        Route::get('/pengguna', UsersIndex::class)->name('users.index');
    });
});
