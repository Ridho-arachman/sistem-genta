# syntax=docker/dockerfile:1
# Multi-stage ala Docker Desktop: stage `base` (PHP 8.5 + ekstensi Laravel) dan
# `dev` (Composer + Node untuk build aset Vite). Stage builder/prod menyusul.
# Build dari root repo: docker build --target dev -t genta-app:dev .
#
# Issue #168: base php:8.5-fpm (bukan cli) — app dilayani php-fpm di belakang
# nginx, bukan `php artisan serve`. Ekstensi, tools, node, dan composer IDENTIK
# dengan versi cli sebelumnya (paritas diverifikasi).
#
# php:8.6-fpm DITAHAN (revert bump dependabot 98c004e): image 8.6 (PHP 8.6.1,
# build 19 Des 2026) tidak menyertakan pecl/pear, padahal image ini membutuhkannya
# untuk phpredis (base) dan xdebug (dev) — build gagal `pecl: not found` (exit 127).
# Bump lolos karena CI tidak mem-build Docker. Revisit 8.6 saat image-nya sudah
# lengkap atau Dockerfile diadaptasi (build phpredis/xdebug manual tanpa pecl).

FROM php:8.5-fpm AS base

# mbstring, xml, curl, dan opcache sudah bawaan image php resmi (opcache di sini
# hanya di-enable untuk CLI lewat ini); yang dipasang: pgsql, zip, gd, intl, bcmath,
# dan redis (driver queue/cache Redis — REDIS_CLIENT default phpredis, issue #152).
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip zip curl xz-utils \
        libpq-dev libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev libzip-dev libonig-dev libxml2-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql bcmath zip gd intl \
    && printf 'no\n' | pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /tmp/pear \
    && printf 'opcache.enable_cli=1\n' > /usr/local/etc/php/conf.d/opcache-cli.ini \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

FROM base AS dev

# Node.js 24 (LTS) untuk build aset Vite (npm run build) di dalam image.
COPY --from=node:24 /usr/local /usr/local

# User non-root dibuat sejak sini agar hasil instalasi (vendor, node_modules)
# dimiliki genta — vite/npm menulis cache di dalamnya saat runtime.
RUN groupadd --gid 1000 genta && useradd --uid 1000 --gid genta --create-home genta

COPY composer.json composer.lock package.json package-lock.json ./
# --no-scripts: artisan belum ada di stage ini (post-autoload-dump butuh artisan).
RUN composer install --no-interaction --no-progress --no-scripts \
    && npm ci --no-audit --no-fund \
    && chown -R genta:genta /app/vendor /app/node_modules

# Xdebug opsional, off by default (aktifkan dengan XDEBUG_MODE=debug).
RUN pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && printf 'xdebug.mode=off\n' > /usr/local/etc/php/conf.d/xdebug.ini \
    && rm -rf /tmp/pear

# Opcache dev: kapasitas default (10.000 file / 128M) kurang untuk vendor Laravel
# (>10.000 file PHP) — cache penuh bikin PHP meng-compile ulang lewat bind-mount
# Windows di tiap request (diukur di issue #143: 404 0,25–1,15 dtk → 0,10–0,17 dtk
# saat dikombinasikan dengan config cache). Hanya di stage dev, bukan base.
RUN printf 'opcache.max_accelerated_files=20000\nopcache.memory_consumption=192\n' \
    > /usr/local/etc/php/conf.d/opcache-dev-tuning.ini

# FPM pool (issue #168): user/group genta, listen 9000. Default www.conf dihapus
# dan diganti pool eksplisit. php-fpm jalan foreground via CMD (bukan daemon).
RUN rm -f /usr/local/etc/php-fpm.d/www.conf \
    && printf '%s\n' \
        '[www]' \
        'user = genta' \
        'group = genta' \
        'listen = 9000' \
        'pm = dynamic' \
        'pm.max_children = 10' \
        'pm.start_servers = 4' \
        'pm.min_spare_servers = 2' \
        'pm.max_spare_servers = 6' \
        'catch_workers_output = yes' \
        'decorate_workers_output = no' \
        > /usr/local/etc/php-fpm.d/zz-genta.conf

COPY --chown=genta:genta . .
# Build aset Vite sebagai user `genta`, bukan root (issue #164): artefak build
# (mis. node_modules/.vite-temp, public/build) langsung genta-owned, sehingga
# langkah `chown -R genta:genta /app/node_modules` tidak diperlukan lagi —
# langkah itu makan 30-60 menit karena copy-up overlayfs per file di Docker
# Desktop dan terulang tiap `composer docker` (COPY . . meng-invalidate cache).
# Jaminan issue #143 tetap terjaga: tidak ada artefak root-owned yang tersisa
# di image, jadi vite yang jalan sebagai genta tidak EACCES saat volume anonim
# di-renew dari image. Runtime dev juga sebagai genta (UID/GID 1000 menyamai
# user pertama host); storage & bootstrap/cache ditulis lewat bind mount host.
USER genta
RUN npm run build

EXPOSE 9000
CMD ["php-fpm"]
