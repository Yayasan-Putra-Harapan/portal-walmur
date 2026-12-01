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

exec "$@"