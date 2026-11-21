#!/bin/sh
set -e

# Folder yang ditulis PHP-FPM perlu dimiliki www-data saat bind mount dipakai.
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache 2>/dev/null || true

# Phase 3: upload gambar/product dan logo harus bisa diakses lewat /storage.
php artisan storage:link --force >/dev/null 2>&1 || true

exec docker-php-entrypoint "$@"
