#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"
sed -i "s/Listen [0-9]*/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

mkdir -p /var/www/html/storage/app/public \
         /var/www/html/storage/framework/cache \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

rm -rf /var/www/html/public/storage
php artisan storage:link || true

php artisan config:clear
php artisan route:clear
php artisan view:clear

php artisan migrate --force

# Jalankan DatabaseSeeder otomatis HANYA jika tabel users masih kosong
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (\Illuminate\Support\Facades\Schema::hasTable("users") && \Illuminate\Support\Facades\DB::table("users")->count() === 0) {
    echo "Database masih kosong, menjalankan DatabaseSeeder...\n";
    \Illuminate\Support\Facades\Artisan::call("db:seed", ["--force" => true]);
    echo \Illuminate\Support\Facades\Artisan::output();
}
'

php artisan config:cache

exec apache2-foreground