#!/usr/bin/env bash
# Setup SI-Poli di Ubuntu 24.04 bersih (Nginx + PHP 8.4 + MariaDB + HTTPS). Jalankan sebagai root:
#   DOMAIN=poli.example.com EMAIL=admin@example.com bash server-setup.sh
# Situs lain: salin /etc/nginx/sites-available/si-poli jadi file baru (ganti server_name & root), lalu `certbot --nginx -d domainbaru`.
# Update aplikasi: bash /var/www/si-poli/deploy/update.sh
set -euo pipefail

# Tanpa DOMAIN: akses lewat http://IP (tanpa HTTPS). Dengan DOMAIN+EMAIL: HTTPS via certbot.
DOMAIN="${DOMAIN:-}"
if [ -n "$DOMAIN" ]; then : "${EMAIL:?isi EMAIL}"; HOST="$DOMAIN"; URL="https://$DOMAIN"; else HOST=$(curl -s4 https://ifconfig.me); URL="http://$HOST"; fi
REPO="${REPO:-https://github.com/ahmadmuflihizfatara/SI-Poli.git}"
APP=/var/www/si-poli
DB=si_poli
DBPASS=$(openssl rand -hex 16)

export DEBIAN_FRONTEND=noninteractive COMPOSER_ALLOW_SUPERUSER=1
apt-get update
apt-get install -y software-properties-common
add-apt-repository -y ppa:ondrej/php
apt-get update
apt-get install -y nginx mariadb-server git unzip curl ufw composer certbot python3-certbot-nginx \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-gd php8.4-bcmath php8.4-intl
# Node.js 22 untuk membangun aset Tailwind/Vite (nodejs bawaan Ubuntu 24.04 = v18, terlalu lama untuk Vite 8)
command -v node >/dev/null && [ "$(node -v | cut -d. -f1 | tr -d v)" -ge 22 ] || {
  curl -fsSL https://deb.nodesource.com/setup_22.x | bash - && apt-get install -y nodejs; }

update-alternatives --set php /usr/bin/php8.4
sed -i 's/^expose_php\s*=.*/expose_php = Off/' /etc/php/8.4/fpm/php.ini
systemctl reload php8.4-fpm || true
mysql -e "CREATE DATABASE IF NOT EXISTS $DB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'sipoli'@'localhost' IDENTIFIED BY '$DBPASS';
ALTER USER 'sipoli'@'localhost' IDENTIFIED BY '$DBPASS';
GRANT ALL ON $DB.* TO 'sipoli'@'localhost'; FLUSH PRIVILEGES;"

[ -d "$APP/.git" ] || git clone "$REPO" "$APP"
cd "$APP"
composer install --no-dev --optimize-autoloader --no-interaction
# CSS Tailwind dibangun lokal ke public/build, bukan skrip CDN pihak ketiga
npm ci && npm run build

if [ ! -f .env ]; then
  cp .env.example .env
  sed -i \
    -e "s|^APP_NAME=.*|APP_NAME=SI-Poli|" \
    -e "s|^APP_ENV=.*|APP_ENV=production|" \
    -e "s|^APP_DEBUG=.*|APP_DEBUG=false|" \
    -e "s|^APP_URL=.*|APP_URL=$URL|" \
    -e "s|^APP_LOCALE=.*|APP_LOCALE=id|" \
    -e "s|^LOG_LEVEL=.*|LOG_LEVEL=error|" \
    -e "s|^DB_CONNECTION=.*|DB_CONNECTION=mysql|" \
    -e "s|^# DB_HOST=.*|DB_HOST=127.0.0.1|" \
    -e "s|^# DB_PORT=.*|DB_PORT=3306|" \
    -e "s|^# DB_DATABASE=.*|DB_DATABASE=$DB|" \
    -e "s|^# DB_USERNAME=.*|DB_USERNAME=sipoli|" \
    -e "s|^# DB_PASSWORD=.*|DB_PASSWORD=$DBPASS|" .env
  # Cookie sesi hanya lewat HTTPS; prefiks __Host- mensyaratkan Secure, Path=/, tanpa Domain
  [ -z "$DOMAIN" ] || printf 'SESSION_SECURE_COOKIE=true\nSESSION_COOKIE=__Host-sipoli_session\n' >> .env
  php artisan key:generate --force
fi
# Password DB dibuat ulang tiap jalan; samakan .env agar aman dijalankan ulang
sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=$DBPASS|" .env
php artisan migrate --force
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
# Scheduler Laravel (bot Telegram kontrol harian): cron tiap menit sebagai www-data
echo "* * * * * cd $APP && php artisan schedule:run >> /dev/null 2>&1" | crontab -u www-data -

# HSTS dikirim aplikasi (middleware TerapkanHsts) hanya lewat HTTPS, jadi tidak diulang di Nginx
# Jika DOMAIN diisi, tolak permintaan dengan header Host asing (WSTG-INPV-17 F-02)
DEFAULT_REJECT=""
[ -z "$DOMAIN" ] || DEFAULT_REJECT=$'server {\n    listen 80 default_server;\n    server_name _;\n    return 444;\n}\n'
cat > /etc/nginx/sites-available/si-poli <<NGINX
$DEFAULT_REJECT
server {
    listen 80;
    server_name ${DOMAIN:-_};
    server_tokens off;
    root $APP/public;
    index index.php;
    client_max_body_size 10M;
    add_header X-Robots-Tag "noindex, nofollow" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_hide_header X-Powered-By;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }
}
NGINX
ln -sf /etc/nginx/sites-available/si-poli /etc/nginx/sites-enabled/si-poli
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

# Firewall: port SSH dideteksi otomatis supaya tidak terkunci
SSHP=$(ss -tlnp | awk '/sshd/{n=split($4,a,":"); print a[n]; exit}')
ufw allow "${SSHP:-22}/tcp" && ufw allow 80,443/tcp && ufw --force enable

# HTTPS: A record $DOMAIN harus sudah mengarah ke IP VPS
[ -z "$DOMAIN" ] || certbot --nginx -d "$DOMAIN" -m "$EMAIL" --agree-tos --no-eff-email --redirect -n

echo "Selesai: $URL  (password DB ada di $APP/.env)"
