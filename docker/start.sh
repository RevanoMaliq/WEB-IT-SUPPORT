#!/bin/sh
# Dijalankan setiap kali server cloud menyala.
set -e
cd /var/www/html

# Render memberi port lewat $PORT
PORT="${PORT:-10000}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Kunci dibuat otomatis bila belum diisi di dashboard (cukup untuk demo)
[ -z "$APP_KEY" ] && export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
[ -z "$VAULT_KEY" ] && export VAULT_KEY="base64:$(head -c 32 /dev/urandom | base64)"

# Database SQLite (demo). Render gratis tidak menyimpan file permanen,
# jadi data contoh dibuat ulang setiap server menyala.
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    export DB_CONNECTION=sqlite
    export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    [ -f "$DB_DATABASE" ] || touch "$DB_DATABASE"
    chown www-data:www-data "$DB_DATABASE"
fi

php artisan migrate --force --seed
php artisan storage:link >/dev/null 2>&1 || true
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
