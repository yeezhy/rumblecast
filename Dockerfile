# syntax=docker/dockerfile:1
FROM dunglas/frankenphp:1-php8.4 AS app_base

WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends acl file git unzip \
    && rm -rf /var/lib/apt/lists/*

RUN install-php-extensions @composer apcu intl opcache pdo_pgsql zip

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    SERVER_NAME=:80 \
    PHP_INI_SCAN_DIR=":$PHP_INI_DIR/app.conf.d"

COPY docker/php/conf.d/ $PHP_INI_DIR/app.conf.d/

# Image de dev : le code est mont? par docker compose sur /app.
FROM app_base AS app_dev

ENV APP_ENV=dev

RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
