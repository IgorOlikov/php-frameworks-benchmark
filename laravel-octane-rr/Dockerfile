# Laravel Octane on RoadRunner. Official PHP image (same PHP build as the other projects) plus:
# - ext-protobuf: roadrunner-http v4 sends every request as protobuf; without the extension
#   google/protobuf decodes it in pure PHP (+41% RPS for Symfony RoadRunner);
# - the rr binary from the official RoadRunner image.
FROM php:8.4-fpm-alpine
RUN apk add --no-cache libpq \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev linux-headers \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pcntl sockets \
    && pecl install protobuf && docker-php-ext-enable protobuf \
    && apk del .build-deps
COPY --from=hyperf/hyperf:8.4-alpine-v3.22-swoole /usr/local/bin/composer /usr/local/bin/composer
COPY --from=ghcr.io/roadrunner-server/roadrunner:2025 /usr/bin/rr /usr/local/bin/rr
WORKDIR /srv/catalog
ENV APP_ENV=production APP_DEBUG=false
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-scripts --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --optimize && php -m | grep -ix protobuf
COPY docker/php.ini /usr/local/etc/php/conf.d/99-catalog.ini
ENTRYPOINT ["sh", "docker/start.sh"]
