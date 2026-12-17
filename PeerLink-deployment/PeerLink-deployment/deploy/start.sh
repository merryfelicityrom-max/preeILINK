#!/bin/sh
set -eu

# Refuse to start a public instance with no stable encryption key.
if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is required. Set it in the PeerLink service Variables tab." >&2
    exit 1
fi

if [ -z "${DB_HOST:-}" ] || [ -z "${DB_DATABASE:-}" ] || [ -z "${DB_USERNAME:-}" ]; then
    echo "Set the MySQL database reference variables in the PeerLink service." >&2
    exit 1
fi

if [ -z "${APP_URL:-}" ] && [ -n "${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
    export APP_URL="https://$RAILWAY_PUBLIC_DOMAIN"
fi

# The database must be reachable before running the schema and account bootstrap.
tries=0
until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: "3306").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_TIMEOUT => 5]); } catch (Throwable $e) { exit(1); }'; do
    tries=$((tries + 1))
    if [ "$tries" -ge 18 ]; then
        echo "MySQL connection failed. Check that the MySQL service is running and its variable references are correct." >&2
        exit 1
    fi
    sleep 5
done

php artisan migrate --force --no-interaction
php artisan peerly:provision --no-interaction

# Laravel and Apache use the Railway-assigned port.
case "${PORT:-8080}" in
    ''|*[!0-9]*) echo 'PORT must be numeric.' >&2; exit 1 ;;
esac
if [ "$PORT" -lt 1 ] || [ "$PORT" -gt 65535 ]; then
    echo 'PORT must be between 1 and 65535.' >&2; exit 1
fi
sed -i "s/^Listen 80$/Listen $PORT/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:8080>/<VirtualHost *:$PORT>/" /etc/apache2/sites-available/000-default.conf
chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground
