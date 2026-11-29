FROM php:8.4-fpm-alpine
# ext-protobuf: roadrunner-http v4 sends every request as protobuf; without the extension google/protobuf
# decodes it in pure PHP. Measured +41% RPS on /up and on the DB benchmark.
RUN apk add --no-cache libpq && apk add --no-cache --virtual .build-deps postgresql-dev linux-headers $PHPIZE_DEPS \
    && docker-php-ext-install -j4 pdo_pgsql sockets \
    && pecl install protobuf && docker-php-ext-enable protobuf && apk del .build-deps
COPY --from=hyperf/hyperf:8.4-alpine-v3.22-swoole /usr/local/bin/composer /usr/local/bin/composer
WORKDIR /srv/catalog
ENV APP_ENV=prod APP_DEBUG=0 OPENSEARCH_HOST=http://opensearch:9200 OPENSEARCH_PRODUCT_INDEX=products OPENSEARCH_REFRESH=false
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --optimize --no-dev && mkdir -p var/cache var/log && chown -R www-data:www-data var
COPY docker/php.ini /usr/local/etc/php/conf.d/99-catalog.ini
ENTRYPOINT ["sh","docker/start.sh"]
COPY --from=ghcr.io/roadrunner-server/roadrunner:2025 /usr/bin/rr /usr/local/bin/rr
