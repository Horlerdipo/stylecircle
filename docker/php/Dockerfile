# Shared base for every PHP process: web, reverb, horizon, scheduler.
FROM php:8.4-cli AS base

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libpq-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        libzip-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_pgsql gd zip bcmath intl pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get purge -y --auto-remove \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

RUN echo 'variables_order=EGPCS' > $PHP_INI_DIR/conf.d/zz-env.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Frontend build for the production image.
FROM node:22-alpine AS assets

WORKDIR /app
COPY package*.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

# Composer dependencies without dev packages, and without needing the app to
# boot during install.
FROM base AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction

# Production runtime: baked code, optimised autoloader, built assets.
FROM base AS prod

ENV APP_ENV=production
ENV APP_DEBUG=false

WORKDIR /app
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

RUN php artisan storage:link || true
