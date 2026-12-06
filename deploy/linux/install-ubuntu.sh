#!/usr/bin/env bash
# Example installer for Ubuntu 22.04/24.04 (run as root). Review before running.
set -e
APP=/var/www/secretary

apt update
apt install -y nginx mysql-server unzip curl \
  php8.2-fpm php8.2-cli php8.2-mysql php8.2-sqlite3 php8.2-mbstring php8.2-xml php8.2-zip php8.2-curl php8.2-intl php8.2-bcmath
# optional: search inside PDF / scanned images
# apt install -y poppler-utils tesseract-ocr tesseract-ocr-ara

# composer
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# database (change the password!)
mysql -e "CREATE DATABASE IF NOT EXISTS secretary CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -e "CREATE USER IF NOT EXISTS 'secretary'@'localhost' IDENTIFIED BY 'change-me';"
mysql -e "GRANT ALL ON secretary.* TO 'secretary'@'localhost'; FLUSH PRIVILEGES;"

# application (copy the project to $APP first)
cd "$APP"
cp -n .env.example .env
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
php artisan config:cache && php artisan route:cache && php artisan view:cache

cp deploy/nginx/secretary.conf /etc/nginx/sites-available/secretary
ln -sf /etc/nginx/sites-available/secretary /etc/nginx/sites-enabled/secretary
cp deploy/linux/secretary-cron /etc/cron.d/secretary
nginx -t && systemctl reload nginx
echo "Done. Edit .env (APP_URL, DB_PASSWORD) then run: php artisan config:cache"
