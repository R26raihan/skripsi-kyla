<?php

use App\Models\ContentPlan;
use App\Models\User;
use Database\Seeders\ContentPlanSeeder;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

define('LARAVEL_START', microtime(true));

// Ensure writable /tmp storage directories on Vercel serverless
foreach ([
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
] as $dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

$setEnv = static function (string $key, string $value): void {
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
};

// Auto-detect Neon / Vercel Postgres URL; fall back to ephemeral SQLite if not connected yet
$pgUrl = getenv('DB_URL')
    ?: getenv('DATABASE_URL')
    ?: getenv('POSTGRES_URL')
    ?: getenv('POSTGRES_URL_NON_POOLING')
    ?: '';

$isPgsql = $pgUrl !== '' && (str_starts_with($pgUrl, 'postgres://') || str_starts_with($pgUrl, 'postgresql://'));

if ($isPgsql) {
    $setEnv('DB_CONNECTION', 'pgsql');
    $setEnv('DB_URL', $pgUrl);
    $setEnv('DB_SSLMODE', 'require');
} else {
    $sqlitePath = '/tmp/database.sqlite';
    $setEnv('DB_CONNECTION', 'sqlite');
    $setEnv('DB_DATABASE', $sqlitePath);
    if (! file_exists($sqlitePath)) {
        touch($sqlitePath);
    }
}

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->useStoragePath('/tmp/storage');

$markerFile = $isPgsql ? '/tmp/.pg_initialized' : '/tmp/.sqlite_initialized';
if (! file_exists($markerFile)) {
    $kernel = $app->make(ConsoleKernel::class);
    $kernel->bootstrap();

    // Always run pending migrations on cold start (idempotent: no-op when already up to date)
    $kernel->call('migrate', ['--force' => true]);

    if (User::query()->count() === 0) {
        $kernel->call('db:seed', ['--force' => true]);
    } elseif (Schema::hasTable('content_plans') && ContentPlan::query()->count() === 0) {
        $kernel->call('db:seed', ['--class' => ContentPlanSeeder::class, '--force' => true]);
    }

    touch($markerFile);
}

$app->handleRequest(Request::capture());
