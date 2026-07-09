#!/bin/sh
set -e

cd /var/www/html

# --- Environment -------------------------------------------------------------
if [ ! -f .env ]; then
    echo "• Creating .env from .env.example"
    cp .env.example .env
fi

# Generate an app key only if one isn't set (never rotate an existing key —
# that would invalidate sessions + encrypted columns).
if ! grep -qE '^APP_KEY=base64:' .env && [ -z "${APP_KEY}" ]; then
    echo "• Generating APP_KEY"
    php artisan key:generate --force --no-interaction
fi

# --- Database ----------------------------------------------------------------
DB="${DB_CONNECTION:-sqlite}"

if [ "$DB" = "sqlite" ]; then
    # Ensure the central SQLite file exists (per-tenant files are created on demand).
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    [ -f "$DB_FILE" ] || { echo "• Creating $DB_FILE"; touch "$DB_FILE"; }
else
    # Wait for an external database (mysql/pgsql) to accept connections.
    echo "• Waiting for the database to be ready…"
    until php -r "exit(@fsockopen(getenv('DB_HOST') ?: '127.0.0.1', (int)(getenv('DB_PORT') ?: 3306)) ? 0 : 1);"; do
        sleep 2
    done
fi

php artisan storage:link --no-interaction 2>/dev/null || true

echo "• Running central migrations"
php artisan migrate --force --no-interaction

echo "• Running tenant migrations"
php artisan tenants:migrate --force --no-interaction 2>/dev/null || true

if [ "${DB_SEED:-false}" = "true" ]; then
    echo "• Seeding (idempotent)"
    php artisan db:seed --force --no-interaction || true
fi

# --- Caches (production only) ------------------------------------------------
if [ "${APP_ENV}" = "production" ]; then
    echo "• Caching config/routes/events/views"
    php artisan config:cache
    php artisan route:cache
    php artisan event:cache
    php artisan view:cache
fi

# Keep writable paths owned by the web user.
chown -R www-data:www-data storage bootstrap/cache database 2>/dev/null || true

echo "• Ready — starting: $*"
exec "$@"
