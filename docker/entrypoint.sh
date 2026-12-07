#!/bin/sh
set -e

# Buat symlink storage jika belum ada
if [ ! -L /var/www/html/public/storage ]; then
    php artisan storage:link
fi

# Migrasi database otomatis pada setiap restart image baru
php artisan migrate --force

# Optimasi konfigurasi, route, dan view
php artisan optimize:clear
php artisan optimize

# Beri sinyal worker agar memuat kode/konfigurasi terbaru
php artisan queue:restart

# Pastikan storage dan cache tetap dimiliki www-data
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

exec "$@"