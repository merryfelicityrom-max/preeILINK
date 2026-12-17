#!/bin/sh
set -eu

export DB_CONNECTION=pgsql
export PORT="${PORT:-8080}"

php artisan config:clear
php artisan migrate --force
php artisan peerly:provision --no-interaction

sed -i "s/^Listen 80$/Listen $PORT/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:8080>/<VirtualHost *:$PORT>/" /etc/apache2/sites-available/000-default.conf

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
