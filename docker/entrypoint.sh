#!/bin/sh
set -eu

PORT="${PORT:-10000}"

# Bind Apache dynamically to the PORT provided by Render
echo "Listen ${PORT}" > /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Optional: write inline MySQL CA PEM (e.g. for Aiven MySQL) to a temporary file
if [ -n "${MYSQL_SSL_CA_PEM:-}" ]; then
    printf "%b" "$MYSQL_SSL_CA_PEM" > /tmp/mysql-ca.pem
    chmod 644 /tmp/mysql-ca.pem
    export MYSQL_ATTR_SSL_CA="/tmp/mysql-ca.pem"
fi

# Ensure runtime directories exist and are writable by Apache (www-data)
mkdir -p \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache \
    /var/www/html/public/uploads/produk \
    /var/www/html/public/uploads/ulasan

chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache \
    /var/www/html/public/uploads

cd /var/www/html

# Clear stale caches so runtime env vars are picked up cleanly
php artisan config:clear

# Run database migrations automatically (with retry for serverless DB wake-up)
if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    echo "[entrypoint] Running database migrations..."
    for attempt in 1 2 3; do
        if php artisan migrate --force; then
            break
        fi
        if [ "$attempt" -eq 3 ]; then
            echo "[entrypoint] Database migration failed after 3 attempts." >&2
            exit 1
        fi
        echo "[entrypoint] Migration attempt ${attempt} failed, retrying in 3s..."
        sleep 3
    done
fi

# Run initial seeders only once when the users table is still empty
if [ "${AUTO_SEED:-true}" = "true" ]; then
    USER_COUNT=$(php -r '
        require "/var/www/html/vendor/autoload.php";
        $app = require "/var/www/html/bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Models\User::count();
    ' 2>/dev/null || echo "")

    if [ "$USER_COUNT" = "0" ]; then
        echo "[entrypoint] Empty database detected. Running initial seeders..."
        php artisan db:seed --force
        php artisan db:seed --class=LayananSpesialSeeder --force
        php artisan db:seed --class=PaketContohSeeder --force
    fi
fi

# Optimize Laravel for production
echo "[entrypoint] Caching Laravel config, routes, and views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod mpm_prefork >/dev/null 2>&1 || true

echo "[entrypoint] Starting Apache on port ${PORT}..."
exec apache2-foreground
