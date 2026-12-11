#!/usr/bin/env bash
# Jalankan di VPS dari folder aplikasi untuk memasang versi terbaru dari GitHub.
set -euo pipefail
cd "$(dirname "$0")/.."
php artisan down || true
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan filament:optimize
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache
php artisan up
echo "Selesai."
