#!/bin/sh
set -e

# Pastikan folder storage yang dimount volume memiliki struktur & izin yang benar
mkdir -p storage/app/private storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache

# Jika APP_KEY belum diisi di Portainer, buat otomatis dan simpan di volume persisten
if [ -z "$APP_KEY" ]; then
    if [ ! -f storage/app/.app_key ]; then
        php -r 'echo "base64:" . base64_encode(random_bytes(32));' > storage/app/.app_key
    fi
    export APP_KEY=$(cat storage/app/.app_key)
fi

# Tunggu database siap lalu jalankan migrasi
php -r '
$host = getenv("DB_HOST") ?: "db";
$port = getenv("DB_PORT") ?: "3306";
for ($i = 0; $i < 30; $i++) {
    if (@fsockopen($host, (int)$port)) exit(0);
    sleep(2);
}
fwrite(STDERR, "Database tidak dapat dihubungi.\n");
exit(1);
'

php artisan migrate --force

# Jalankan seeder hanya jika tabel users masih kosong
USER_COUNT=$(php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo App\Models\User::count();
')
if [ "$USER_COUNT" = "0" ]; then
    php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
