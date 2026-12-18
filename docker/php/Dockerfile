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
