#!/bin/sh
set -e

cd /var/www/html

# Bind Apache dynamically to platform-assigned $PORT (Railway / Render)
PORT="${PORT:-8080}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure required writable directories exist
mkdir -p storage/app/public/invoices storage/app/public/slips storage/app/public/tickets \
         storage/app/mpdf-temp storage/framework/cache/data storage/framework/sessions \
         storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Prepare SQLite database file if DB_CONNECTION=sqlite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    if [ ! -f "$DB_FILE" ]; then
        touch "$DB_FILE"
        chown www-data:www-data "$DB_FILE"
    fi
fi

# Create storage symlink for slips, tickets, and invoice PDFs
php artisan storage:link --force || true

# Clear stale caches & compile Blade views (skip route:cache due to closure route on '/')
php artisan config:clear || true
php artisan view:cache || true

# Run database migrations safely
php artisan migrate --force

# Optionally seed sample data once when database is empty
if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    USER_COUNT=$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Models\User::count();
    ' 2>/dev/null || echo "0")

    if [ "${USER_COUNT}" = "0" ]; then
        echo "Database is empty — seeding demo data..."
        php artisan db:seed --force
    fi
fi

exec apache2-foreground
