# syntax=docker/dockerfile:1

FROM php:8.4-fpm-alpine AS base

# Official PHP image (8.4.28) instead of hyperf/hyperf (Alpine php84 8.4.16 packages). Swoole is built
# from PECL with the same features the hyperf image had: coroutine PostgreSQL (PDO hook), native curl
# hook, c-ares DNS, OpenSSL and sockets.
ARG SWOOLE_VERSION=6.2.2
RUN apk add --no-cache libpq libstdc++ libcurl c-ares \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev linux-headers openssl-dev curl-dev c-ares-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pcntl sockets \
    && cd /tmp && curl -fsSL -o swoole.tgz "https://pecl.php.net/get/swoole-${SWOOLE_VERSION}.tgz" \
    && tar xzf swoole.tgz && cd "swoole-${SWOOLE_VERSION}" && phpize \
    && ./configure --enable-openssl --enable-sockets --enable-swoole-curl --enable-cares --enable-swoole-pgsql \
    && make -j"$(nproc)" && make install \
    && docker-php-ext-enable swoole && cd / && rm -rf /tmp/swoole* && apk del .build-deps \
    && php --ri swoole | grep -E "coroutine_pgsql => enabled" && php --ri swoole | grep -E "curl-native => enabled"
COPY --from=hyperf/hyperf:8.4-alpine-v3.22-swoole /usr/local/bin/composer /usr/local/bin/composer

WORKDIR /opt/www
ENV TZ=UTC

COPY docker/php/base.ini /usr/local/etc/php/conf.d/90-catalog.ini
COPY docker/entrypoint.sh /usr/local/bin/catalog-entrypoint
RUN chmod +x /usr/local/bin/catalog-entrypoint

ENTRYPOINT ["catalog-entrypoint"]
EXPOSE 9501 9502

FROM base AS dev

ENV APP_ENV=dev \
    SCAN_CACHEABLE=false

COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-interaction --prefer-dist --optimize-autoloader

COPY . .
COPY docker/php/dev.ini /usr/local/etc/php/conf.d/91-environment.ini
RUN chmod +x bin/hyperf.php \
    && composer dump-autoload --optimize \
    && php bin/hyperf.php

FROM base AS prod-build

ENV APP_ENV=prod \
    SCAN_CACHEABLE=true

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader

COPY . .
RUN chmod +x bin/hyperf.php \
    && composer dump-autoload --no-dev --optimize \
    && php bin/hyperf.php

FROM base AS prod

ENV APP_ENV=prod \
    SCAN_CACHEABLE=true

COPY docker/php/prod.ini /usr/local/etc/php/conf.d/91-environment.ini
COPY --from=prod-build /opt/www /opt/www
RUN mkdir -p runtime/logs
