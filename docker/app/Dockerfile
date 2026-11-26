# PHP and Node in one image: Wayfinder's Vite plugin runs `php artisan wayfinder:generate`.
FROM node:26-bookworm-slim AS node
FROM composer:2 AS composer

FROM php:8.5-fpm-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev \
    && docker-php-ext-install pdo_pgsql pcntl zip \
    && rm -rf /var/lib/apt/lists/* \
    && echo "memory_limit=512M" > "$PHP_INI_DIR/conf.d/memory.ini"

COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
