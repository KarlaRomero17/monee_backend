#!/bin/sh
set -e

PORT=${PORT:-10000}
export PORT

envsubst '${PORT}' < /etc/nginx/templates/render.conf.template > /etc/nginx/conf.d/default.conf

php artisan config:cache || true
php artisan route:cache || true
php artisan migrate --force || true

php-fpm -D
nginx -g 'daemon off;'
