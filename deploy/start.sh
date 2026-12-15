#!/bin/sh
set -eu
cd /var/www/html
: "${APP_KEY:?Set APP_KEY in Render}"
: "${DB_HOST:?Set DB_HOST in Render}"
: "${DB_PASSWORD:?Set DB_PASSWORD in Render}"
: "${ADMIN_PASSWORD:?Set ADMIN_PASSWORD in Render (at least 16 characters)}"
if [ "${#ADMIN_PASSWORD}" -lt 16 ]; then echo 'ADMIN_PASSWORD must have at least 16 characters' >&2; exit 1; fi
port=${PORT:-10000}
printf 'Listen %s\n' "$port" > /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
php artisan config:clear
attempt=0
until php artisan migrate --force; do
  attempt=$((attempt+1)); [ "$attempt" -lt 5 ] || exit 1; sleep 5
done
php artisan db:seed --class=RenderSeeder --force
php artisan config:cache
chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground
