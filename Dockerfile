# syntax=docker/dockerfile:1
# Multi-stage ala Docker Desktop: stage `base` (PHP 8.5 + ekstensi Laravel) dan
# `dev` (Composer + Node untuk build aset Vite). Stage builder/prod menyusul.
# Build dari root repo: docker build --target dev -t genta-app:dev .

FROM php:8.5-cli AS base

# mbstring, xml, dan curl sudah bawaan image php resmi; yang dipasang di sini:
# pgsql, zip, gd, intl (+ bcmath untuk PhpSpreadsheet), lalu opcache di-enable.
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip zip curl xz-utils \
        libpq-dev libpng-dev libjpeg-dev libfreetype6-dev libzip-dev libonig-dev libxml2-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql bcmath zip gd intl \
    && docker-php-ext-enable opcache \
    && printf 'opcache.enable_cli=1\n' > /usr/local/etc/php/conf.d/opcache-cli.ini \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

FROM base AS dev

# Node untuk build aset Vite (npm run build) di dalam image.
ARG TARGETARCH
ARG NODE_VERSION=22.14.0
RUN curl -fsSL "https://nodejs.org/dist/v${NODE_VERSION}/node-v${NODE_VERSION}-linux-${TARGETARCH}.tar.xz" -o /tmp/node.tar.xz \
    && tar -xJf /tmp/node.tar.xz -C /usr/local --strip-components=1 \
    && rm /tmp/node.tar.xz

COPY composer.json composer.lock package.json package-lock.json ./
RUN composer install --no-interaction --no-progress \
    && npm ci --no-audit --no-fund

COPY . .
RUN npm run build

EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
