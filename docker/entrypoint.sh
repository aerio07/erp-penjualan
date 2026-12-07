#!/bin/sh
set -e

cd /var/www/html

mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Helper: jalankan perintah sebagai www-data (agar file yang dibuat
# tidak dimiliki root dan tetap bisa ditulis oleh PHP-FPM).
as_www() {
    if [ "$(id -u)" = "0" ]; then
        su-exec www-data "$@"
    else
        "$@"
    fi
}

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data storage bootstrap/cache
fi

if [ -z "${APP_KEY:-}" ]; then
    echo "==============================================================" >&2
    echo " ERROR: APP_KEY belum diisi di file .env" >&2
    echo "" >&2
    echo " Generate key dengan perintah:" >&2
    echo "   echo \"base64:\$(openssl rand -base64 32)\"" >&2
    echo "" >&2
    echo " Lalu isi di .env:" >&2
    echo "   APP_KEY=base64:xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx=" >&2
    echo "==============================================================" >&2
    exit 1
fi

# Public storage symlink (public/storage -> storage/app/public)
as_www php artisan storage:link >/dev/null 2>&1 || true

# Cache konfigurasi & view hanya untuk non-local environment.
if [ "${APP_ENV:-production}" != "local" ]; then
    as_www php artisan config:cache
    as_www php artisan view:cache
fi

# Migrasi otomatis (dikontrol lewat RUN_MIGRATIONS di .env / compose).
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "==> Menjalankan migrasi database..."

    attempt=1
    until as_www php artisan migrate --force --no-interaction; do
        if [ "$attempt" -ge 10 ]; then
            echo "==============================================================" >&2
            echo " ERROR: migrasi gagal setelah 10 percobaan." >&2
            echo " Periksa:" >&2
            echo "   - DB_HOST=postgres (nama service di docker-compose.yml)" >&2
            echo "   - DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD" >&2
            echo "   - status container postgres: docker compose ps" >&2
            echo "   - log container postgres: docker compose logs postgres" >&2
            echo "==============================================================" >&2
            exit 1
        fi

        echo "    Database belum siap, mencoba lagi dalam 3 detik (${attempt}/10)..."
        attempt=$((attempt + 1))
        sleep 3
    done

    echo "==> Migrasi selesai."
fi

exec "$@"
