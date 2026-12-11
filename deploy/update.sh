#!/usr/bin/env bash
# Jalankan di VPS dari folder aplikasi untuk memasang versi terbaru dari GitHub.
set -euo pipefail
cd "$(dirname "$0")/.."
php artisan down || true
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
# Bersihkan cache lama dulu supaya tampilan lama tidak tercampur dengan yang baru.
php artisan optimize:clear
php artisan filament:optimize-clear
php artisan filament:assets
php artisan filament:optimize
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache public
# Muat ulang PHP-FPM agar OPcache memakai kode terbaru.
systemctl reload php8.3-fpm 2>/dev/null || service php8.3-fpm reload 2>/dev/null || true
php artisan up
echo "Selesai."
