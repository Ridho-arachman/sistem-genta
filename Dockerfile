# syntax=docker/dockerfile:1
# Multi-stage ala Docker Desktop: stage `base` (PHP 8.5 + ekstensi Laravel) dan
# `dev` (Composer + Node untuk build aset Vite). Stage builder/prod menyusul.
# Build dari root repo: docker build --target dev -t genta-app:dev .

FROM php:8.5-cli AS base

# mbstring, xml, curl, dan opcache sudah bawaan image php resmi (opcache di sini
# hanya di-enable untuk CLI lewat ini); yang dipasang: pgsql, zip, gd, intl, bcmath.
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip zip curl xz-utils \
        libpq-dev libpng-dev libjpeg-dev libfreetype6-dev libzip-dev libonig-dev libxml2-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql bcmath zip gd intl \
    && printf 'opcache.enable_cli=1\n' > /usr/local/etc/php/conf.d/opcache-cli.ini \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

FROM base AS dev

# Node.js 24 (LTS) untuk build aset Vite (npm run build) di dalam image.
COPY --from=node:24 /usr/local /usr/local

COPY composer.json composer.lock package.json package-lock.json ./
# --no-scripts: artisan belum ada di stage ini (post-autoload-dump butuh artisan).
RUN composer install --no-interaction --no-progress --no-scripts \
    && npm ci --no-audit --no-fund

# Xdebug opsional, off by default (aktifkan dengan XDEBUG_MODE=debug).
RUN pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && printf 'xdebug.mode=off\n' > /usr/local/etc/php/conf.d/xdebug.ini \
    && rm -rf /tmp/pear

COPY . .
RUN npm run build

# Runtime dev sebagai user non-root `genta` (bukan root); instalasi di atas tetap
# sebagai root. UID/GID 1000 menyamai user pertama host. Tidak perlu chown -R /app:
# yang ditulis runtime (storage, bootstrap/cache) datang dari bind mount host.
RUN groupadd --gid 1000 genta && useradd --uid 1000 --gid genta --create-home genta
USER genta

EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
