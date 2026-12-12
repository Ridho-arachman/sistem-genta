# syntax=docker/dockerfile:1
# Image sistem-genta — satu file multi-stage.
#   --target dev    : php -S dev server, source di-bind-mount saat runtime
#   --target prod   : nginx + php-fpm + supervisor (queue & scheduler), non-root
# Build dari root repo:
#   docker build --target dev  -t genta-app:dev  .
#   docker build --target prod -t genta-app:prod .
#
# Ekstensi PHP dipilih berdasarkan bukti (composer.lock + penggunaan runtime):
#   gd, zip        -> phpoffice/phpspreadsheet + phpoffice/wmf (require ext-gd, ext-zip)
#   pdo_pgsql      -> driver pgsql di config/database.php (DB prod tetaplah pgsql)
#   pcntl          -> graceful signal queue worker & schedule:work
#                     (Illuminate\Queue\Worker, Illuminate\Console\Scheduling\Event)
#   opcache        -> TIDAK di-install: sejak PHP 8.5 opcache non-optional, sudah
#                     ter-build di binary dan aktif default di image resmi
#                     (RFC make_opcache_required; docker-php-ext-install opcache
#                     sengaja gagal karena tak ada shared module — php-src#23062).
#                     Setting prod tetap dari opcache.ini, berlaku apa adanya.
#   bcmath         -> DIBUANG: nol penggunaan di app/ dan nol package require ext-bcmath
# Ekstensi lain yang dibutuhkan (mbstring, dom/xml, ctype, filter, fileinfo,
# session, tokenizer, iconv, openssl, curl, pdo_sqlite) sudah aktif di image dasar.

###############################################################################
# base: runtime app tanpa build tools
# Catatan versi: 8.5 (bukan 8.3) karena composer.lock terkunci ke symfony/*
# v8.2.1 yang require php >=8.4.1. composer.json masih menyatakan php ^8.3
# (stale, dilaporkan ke pemilik repo; tidak ditambal di sini).
###############################################################################
FROM php:8.5-fpm-alpine AS base

RUN apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS postgresql-dev libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pcntl zip gd \
    && runDeps="$(scanelf --needed --nobanner --format '%n#p' --recursive /usr/local/lib/php/extensions | tr ',' '\n' | sed 's/^/so:/' | sort -u)" \
    && apk add --no-cache --virtual .php-rundeps $runDeps \
    && apk del .build-deps \
    && rm -rf /tmp/*

WORKDIR /app

###############################################################################
# dev: base + composer/tooling; TANPA copy source — source di-bind-mount runtime
###############################################################################
FROM base AS dev

RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

EXPOSE 8000

# Serve langsung `php -S` (bukan `php artisan serve`) — sama alasannya seperti
# command dev di docker-compose.override.yml (#107): artisan serve men-spawn
# child dengan env MINIMAL (passthrough saja) sehingga ENV container tidak
# terlihat oleh server; php -S mewarisi env container penuh. Router =
# server.php framework Laravel (file yang sama dipakai artisan serve), cwd
# public/ karena router memakai getcwd() sebagai docroot.
CMD ["sh", "-c", "cd public && exec php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"]

###############################################################################
# builder: vendor prod + aset frontend. Stage dibuang — hanya vendor/ dan
# public/build/ yang dicopy ke prod.
###############################################################################
FROM base AS builder

ENV COMPOSER_ALLOW_SUPERUSER=1
RUN apk add --no-cache nodejs npm
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --optimize-autoloader

COPY package.json package-lock.json .npmrc vite.config.js ./
COPY resources/ ./resources/
COPY public/ ./public/
RUN npm ci && npm run build

###############################################################################
# prod: nginx + php-fpm + supervisor (queue worker + scheduler). Tanpa
# composer/npm/node di final layer. Non-root (www-data).
###############################################################################
FROM base AS prod

ENV APP_ENV=production \
    APP_DEBUG=false

RUN apk add --no-cache nginx supervisor

COPY . .
COPY entrypoint.sh /usr/local/bin/genta-entrypoint.sh
COPY --from=builder /app/vendor/ /app/vendor/
COPY --from=builder /app/public/build /app/public/build
COPY opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY supervisord.conf /etc/supervisord.conf
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf

RUN chmod +x /usr/local/bin/genta-entrypoint.sh \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache /var/lib/nginx /var/log/nginx \
    && chmod -R ug+rwx /app/storage /app/bootstrap/cache

USER www-data

EXPOSE 8080

# CMD (bukan ENTRYPOINT) supaya orchestrator tetap bisa override command,
# mis. `docker run --rm <image> id` untuk verifikasi user non-root.
CMD ["/usr/local/bin/genta-entrypoint.sh"]

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD ["wget", "-q", "-O", "/dev/null", "http://127.0.0.1:8080/up"]