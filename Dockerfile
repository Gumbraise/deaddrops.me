# syntax=docker/dockerfile:1

#
# Base: FrankenPHP (Caddy + PHP) with the extensions the app needs
#
FROM dunglas/frankenphp:1-php8.5 AS base

WORKDIR /app

# Inter and JetBrains Mono (OFL): used to draw the Open Graph images (App\Seo\OgImageRenderer)
RUN apt-get update && apt-get install -y --no-install-recommends \
        acl \
        file \
        fonts-inter \
        fonts-jetbrains-mono \
        git \
        unzip \
    && rm -rf /var/lib/apt/lists/*

RUN install-php-extensions \
        @composer \
        apcu \
        gd \
        intl \
        opcache \
        pdo_mysql \
        redis \
        xsl \
        zip

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    PHP_INI_SCAN_DIR=":$PHP_INI_DIR/app.conf.d" \
    # HTTP only inside the container, TLS is the job of the reverse proxy in front of it
    SERVER_NAME=":80"

COPY --link docker/php/conf.d/10-app.ini $PHP_INI_DIR/app.conf.d/
COPY --link --chmod=755 docker/php/docker-entrypoint.sh /usr/local/bin/docker-entrypoint
COPY --link docker/frankenphp/Caddyfile /etc/frankenphp/Caddyfile

ENTRYPOINT ["docker-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

#
# Dev: the code is bind-mounted, dependencies are installed by the entrypoint
#
FROM base AS dev

ENV APP_ENV=dev

RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY --link docker/php/conf.d/20-app.dev.ini $PHP_INI_DIR/app.conf.d/

#
# Prod: self-contained image
#
FROM base AS prod

ENV APP_ENV=prod

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --link docker/php/conf.d/20-app.prod.ini $PHP_INI_DIR/app.conf.d/

COPY --link composer.* symfony.* ./
RUN composer install --no-cache --prefer-dist --no-dev --no-autoloader --no-scripts --no-progress

COPY --link . ./
RUN rm -Rf docker/ \
    && mkdir -p var/cache var/log var/share var/storage \
    && composer dump-autoload --classmap-authoritative --no-dev \
    && composer dump-env prod \
    && composer run-script --no-dev post-install-cmd \
    && php bin/console tailwind:build --minify \
    && php bin/console asset-map:compile \
    && chmod +x bin/console && sync
