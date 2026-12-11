#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Bind Apache to Render's dynamic $PORT
printf 'Listen %s\n' "${PORT}" > /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure runtime directories exist and are writable by Apache
mkdir -p storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache/data \
    storage/logs \
    storage/app/private/resources \
    bootstrap/cache \
    database

# Create SQLite file automatically if SQLite is configured
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
fi

chown -R www-data:www-data storage bootstrap/cache database

# Cache Laravel config, routes, and views for production performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run pending database migrations and idempotent catalog seeder
php artisan migrate --force
php artisan db:seed --force

exec apache2-foreground
