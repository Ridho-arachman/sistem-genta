#!/bin/sh
# Entrypoint prod: config dibaca dari env container (tanpa file .env di image).
# Cache dibentuk saat boot supaya mengikuti env runtime, bukan nilai build.
set -e

php artisan package:discover --ansi
php artisan config:cache
php artisan view:cache
# route:cache sengaja tidak dipakai: routes/web.php memakai closure route dan
# Laravel menolak serialisasi closure route.

exec supervisord -n -c /etc/supervisord.conf