#!/bin/bash
set -e

PORT="${PORT:-80}"

# Render injects PORT (often 10000); Apache must listen on it
if grep -q "^Listen 80" /etc/apache2/ports.conf; then
    sed -i "s/^Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
fi
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf 2>/dev/null || true

# Ensure writable Laravel directories
mkdir -p \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache/data \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# SQLite (local Docker / optional)
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    if [ ! -f database/database.sqlite ]; then
        touch database/database.sqlite
    fi
    chown www-data:www-data database/database.sqlite 2>/dev/null || true
fi

# Migrations (PostgreSQL on Render may need a few seconds to become ready)
echo "Running database migrations..."
attempt=1
max_attempts=30
until php artisan migrate --force --no-interaction; do
    if [ "$attempt" -ge "$max_attempts" ]; then
        echo "Migration failed after ${max_attempts} attempts."
        exit 1
    fi
    echo "Database not ready (attempt ${attempt}/${max_attempts}), retrying in 2s..."
    attempt=$((attempt + 1))
    sleep 2
done

php artisan storage:link --force 2>/dev/null || true

if [ "${APP_ENV:-local}" = "production" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

echo "BMusic ready on port ${PORT}."
exec "$@"
