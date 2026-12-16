# syntax=docker/dockerfile:1
FROM dunglas/frankenphp:1-php8.4 AS app_base

WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends acl file git unzip \
    && rm -rf /var/lib/apt/lists/*

RUN install-php-extensions @composer apcu intl opcache pdo_pgsql zip

ENV COMPOSER_HOME=/composer \
    SERVER_NAME=:80 \
    PHP_INI_SCAN_DIR=":$PHP_INI_DIR/app.conf.d"

COPY docker/php/conf.d/ $PHP_INI_DIR/app.conf.d/

# Les conteneurs tournent avec l'UID/GID de l'hôte (voir compose.yaml), inconnu au build :
# FrankenPHP garde le droit d'ouvrir le port 80, et ses dossiers comme le home Composer restent inscriptibles.
RUN setcap cap_net_bind_service=+ep /usr/local/bin/frankenphp \
    && mkdir -p /data/caddy /config/caddy /composer \
    && chmod -R a+rwX /data/caddy /config/caddy /composer

# Image de dev : le code est mont? par docker compose sur /app.
FROM app_base AS app_dev

ENV APP_ENV=dev

RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
