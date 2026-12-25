#!/usr/bin/env bash
set -euo pipefail

export PORT="${PORT:-7860}"

# Configure Apache to listen on the platform-assigned $PORT (idempotent)
printf "Listen %s\n" "$PORT" > /etc/apache2/ports.conf

# Auto-map Railway / Render database URLs if DB_URL is not explicitly set
if [ -z "${DB_URL:-}" ]; then
    if [ -n "${MYSQL_URL:-}" ]; then
        export DB_CONNECTION="${DB_CONNECTION:-mysql}"
        export DB_URL="$MYSQL_URL"
    elif [ -n "${DATABASE_URL:-}" ]; then
        export DB_URL="$DATABASE_URL"
        if [ -z "${DB_CONNECTION:-}" ]; then
            case "$DATABASE_URL" in
                mysql*|mariadb*) export DB_CONNECTION="mysql" ;;
                postgres*) export DB_CONNECTION="pgsql" ;;
            esac
        fi
    fi
fi

# Auto-map Railway individual MySQL env vars if DB_HOST is not set
if [ -z "${DB_URL:-}" ] && [ -z "${DB_HOST:-}" ] && [ -n "${MYSQLHOST:-}" ]; then
    export DB_CONNECTION="${DB_CONNECTION:-mysql}"
    export DB_HOST="$MYSQLHOST"
    export DB_PORT="${MYSQLPORT:-3306}"
    export DB_DATABASE="${MYSQLDATABASE:-railway}"
    export DB_USERNAME="${MYSQLUSER:-root}"
    export DB_PASSWORD="${MYSQLPASSWORD:-}"
fi

# Fallback to built-in SQLite when no external DB is configured (e.g. Hugging Face Spaces)
if [ -z "${DB_CONNECTION:-}" ] && [ -z "${DB_URL:-}" ] && [ -z "${DB_HOST:-}" ]; then
    export DB_CONNECTION="sqlite"
    export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
fi

# Default production-friendly Laravel settings when not provided
export APP_NAME="${APP_NAME:-Papiama Instagram Analytics}"
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export APP_LOCALE="${APP_LOCALE:-id}"
export APP_FALLBACK_LOCALE="${APP_FALLBACK_LOCALE:-en}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
export SESSION_DRIVER="${SESSION_DRIVER:-database}"
export SESSION_SAME_SITE="${SESSION_SAME_SITE:-none}"
export SESSION_SECURE_COOKIE="${SESSION_SECURE_COOKIE:-true}"
export CACHE_STORE="${CACHE_STORE:-database}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-database}"

if [ -z "${APP_KEY:-}" ]; then
    echo "WARNING: APP_KEY belum diatur di Environment Variables! Menghasilkan APP_KEY sementara..."
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
fi

cd /var/www/html

# Ensure writable permissions (skip chown when running as non-root, e.g. Hugging Face Spaces)
if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data storage bootstrap/cache
fi

# Prepare SQLite database file if DB_CONNECTION=sqlite
if [ "${DB_CONNECTION:-}" = "sqlite" ]; then
    export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_DATABASE")"
    touch "$DB_DATABASE"
    if [ "$(id -u)" = "0" ]; then
        chown -R www-data:www-data "$(dirname "$DB_DATABASE")"
    fi
    chmod 777 "$(dirname "$DB_DATABASE")" || true
    chmod 666 "$DB_DATABASE" || true
fi

# Wait for database and run migrations
echo "Menjalankan migrasi database (${DB_CONNECTION:-mysql})..."
MAX_TRIES=15
TRY=1
until php artisan migrate --force; do
    if [ "$TRY" -ge "$MAX_TRIES" ]; then
        echo "ERROR: Gagal konek/migrasi database setelah ${MAX_TRIES} percobaan."
        exit 1
    fi
    echo "Database belum siap (percobaan ${TRY}/${MAX_TRIES}), mencoba lagi dalam 2 detik..."
    TRY=$((TRY + 1))
    sleep 2
done

# Seed dummy data automatically on first boot if database is empty (or FORCE_SEED_DUMMY=true)
SEED_DUMMY_DATA="${SEED_DUMMY_DATA:-true}"
FORCE_SEED_DUMMY="${FORCE_SEED_DUMMY:-false}"

if [ "$FORCE_SEED_DUMMY" = "true" ]; then
    echo "FORCE_SEED_DUMMY=true -> menjalankan DummyDataSeeder..."
    php artisan db:seed --force
elif [ "$SEED_DUMMY_DATA" = "true" ]; then
    USER_COUNT="$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo \App\Models\User::count();
    ')"
    if [ "${USER_COUNT:-0}" = "0" ]; then
        echo "Database masih kosong -> mengisi data dummy (@papiama) otomatis..."
        php artisan db:seed --force
    else
        echo "Data sudah ada (${USER_COUNT} pengguna) -> skip seeding otomatis."
    fi
fi

# Cache configuration, routes, and views for production performance
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Ensure www-data owns SQLite database, storage & cache after root-run artisan commands
if [ "$(id -u)" = "0" ]; then
    if [ "${DB_CONNECTION:-}" = "sqlite" ] && [ -n "${DB_DATABASE:-}" ]; then
        chown -R www-data:www-data "$(dirname "$DB_DATABASE")"
        chmod 666 "$DB_DATABASE"
    fi
    chown -R www-data:www-data storage bootstrap/cache
fi

echo "Memulai Apache di port ${PORT}..."
exec apache2-foreground
