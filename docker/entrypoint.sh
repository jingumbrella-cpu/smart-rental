#!/bin/sh
set -e

cd /var/www/html

# Bind Apache dynamically to platform-assigned $PORT (Railway / Render)
PORT="${PORT:-8080}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure APP_KEY is always a valid Laravel base64 32-byte AES-256-CBC key
# (Render's generateValue creates a random non-base64 string that causes 500 on /login)
APP_KEY_VALID=$(php -r '
    $k = getenv("APP_KEY") ?: "";
    if (str_starts_with($k, "base64:")) {
        $raw = base64_decode(substr($k, 7), true);
        echo ($raw !== false && strlen($raw) === 32) ? "1" : "0";
    } else {
        echo (strlen($k) === 32) ? "1" : "0";
    }
')
if [ "${APP_KEY_VALID}" != "1" ]; then
    echo "APP_KEY is missing or invalid length for AES-256-CBC — deriving valid base64 key..."
    APP_KEY=$(php -r '
        $seed = getenv("APP_KEY") ?: (getenv("RENDER_SERVICE_ID") ?: bin2hex(random_bytes(32)));
        echo "base64:" . base64_encode(hash("sha256", $seed, true));
    ')
    export APP_KEY
fi

# Ensure Apache passes runtime environment variables to PHP
cat > /etc/apache2/conf-available/laravel-env.conf <<EOF
SetEnv APP_KEY "${APP_KEY}"
EOF
a2enconf laravel-env >/dev/null 2>&1 || true

# Ensure required writable directories exist
mkdir -p storage/app/public/invoices storage/app/public/slips storage/app/public/tickets \
         storage/app/mpdf-temp storage/framework/cache/data storage/framework/sessions \
         storage/framework/views storage/logs bootstrap/cache

# Prepare SQLite database file if DB_CONNECTION=sqlite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    if [ ! -f "$DB_FILE" ]; then
        touch "$DB_FILE"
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

# Re-apply ownership AFTER migrations/seeding so Apache (www-data) can write SQLite, logs, & sessions
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    chown -R www-data:www-data "$(dirname "$DB_FILE")"
    chmod 775 "$(dirname "$DB_FILE")"
    chmod 664 "$DB_FILE" || true
fi

exec apache2-foreground
