#!/usr/bin/env bash
# Pasang SULO HPP Stola di VPS Ubuntu 22.04/24.04 yang masih bersih.
# Pemakaian (sebagai root):  bash install-vps.sh hpp.domainanda.com email-admin@domainanda.com
set -euo pipefail

DOMAIN="${1:-}"; ADMIN_EMAIL="${2:-}"
REPO="https://github.com/ptblessingit/sulo-hpp-stola.git"
APP_DIR="/var/www/sulo-hpp-stola"
DB_NAME="sulo_hpp"; DB_USER="sulo"

[ "$(id -u)" -eq 0 ] || { echo "Jalankan sebagai root (sudo -i)."; exit 1; }
[ -n "$DOMAIN" ] && [ -n "$ADMIN_EMAIL" ] || { echo "Pemakaian: bash $0 <domain> <email-admin>"; exit 1; }
. /etc/os-release
[[ "$ID" == "ubuntu" && ( "$VERSION_ID" == "22.04" || "$VERSION_ID" == "24.04" ) ]] || { echo "Skrip ini untuk Ubuntu 22.04/24.04 (terdeteksi: $PRETTY_NAME)."; exit 1; }
[ -d /www/server ] && { echo "aaPanel terdeteksi. Pasang lewat panel, jangan pakai skrip ini."; exit 1; }
[ -d /usr/local/cpanel ] && { echo "cPanel terdeteksi. Pasang lewat panel, jangan pakai skrip ini."; exit 1; }
systemctl is-active --quiet apache2 && { echo "Apache aktif di server ini. Hentikan dulu atau pasang manual."; exit 1; }
[ -e "$APP_DIR" ] && { echo "$APP_DIR sudah ada. Untuk memperbarui, pakai deploy/update.sh."; exit 1; }

echo "==> Paket sistem"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y software-properties-common curl git unzip nginx mysql-server certbot python3-certbot-nginx
if [ "$VERSION_ID" == "22.04" ]; then add-apt-repository -y ppa:ondrej/php && apt-get update -y; fi
apt-get install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath
if ! command -v composer >/dev/null; then
  curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

echo "==> Database"
DB_PASS="$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 24)"
mysql <<SQL
CREATE DATABASE IF NOT EXISTS ${DB_NAME} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

echo "==> Kode aplikasi"
git clone "$REPO" "$APP_DIR"
cd "$APP_DIR"
export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-dev --optimize-autoloader --no-interaction

ADMIN_PASS="$(openssl rand -base64 18 | tr -dc 'A-Za-z0-9' | head -c 16)"
cp .env.example .env
set_env() { if grep -qE "^#? ?$1=" .env; then sed -i -E "s|^#? ?$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi; }
set_env APP_ENV production
set_env APP_DEBUG false
set_env APP_URL "https://${DOMAIN}"
set_env DB_CONNECTION mysql
set_env DB_HOST 127.0.0.1
set_env DB_PORT 3306
set_env DB_DATABASE "$DB_NAME"
set_env DB_USERNAME "$DB_USER"
set_env DB_PASSWORD "$DB_PASS"
set_env ADMIN_EMAIL "$ADMIN_EMAIL"
set_env ADMIN_PASSWORD "$ADMIN_PASS"
php artisan key:generate --force
php artisan migrate --force --seed
set_env ADMIN_PASSWORD ""
php artisan storage:link
php artisan filament:optimize
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache
chmod 600 .env && chown www-data:www-data .env

echo "==> Nginx"
sed "s/DOMAIN_ANDA/${DOMAIN}/" deploy/nginx-sulo.conf > /etc/nginx/sites-available/sulo
ln -sf /etc/nginx/sites-available/sulo /etc/nginx/sites-enabled/sulo
[ -L /etc/nginx/sites-enabled/default ] && rm /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

echo "==> SSL"
if certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos -m "$ADMIN_EMAIL" --redirect; then
  echo "SSL aktif."
else
  echo "SSL gagal (cek record DNS A untuk ${DOMAIN}). Ulangi nanti: certbot --nginx -d ${DOMAIN}"
fi

cat <<INFO

================= SELESAI =================
Alamat  : https://${DOMAIN}/admin
Email   : ${ADMIN_EMAIL}
Password: ${ADMIN_PASS}
Catat password ini sekarang (tidak disimpan di server) dan ganti setelah login pertama.
Data contoh (angka ilustrasi) sudah terisi: ubah di menu Master data.
Pembaruan berikutnya: cd ${APP_DIR} && sudo -u www-data ./deploy/update.sh  (atau sebagai root)
===========================================
INFO
