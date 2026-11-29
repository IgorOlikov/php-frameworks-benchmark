# syntax=docker/dockerfile:1

FROM hyperf/hyperf:8.4-alpine-v3.22-swoole AS base

WORKDIR /opt/www
ENV TZ=UTC

COPY docker/php/base.ini /etc/php84/conf.d/90-catalog.ini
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
COPY docker/php/dev.ini /etc/php84/conf.d/91-environment.ini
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

COPY docker/php/prod.ini /etc/php84/conf.d/91-environment.ini
COPY --from=prod-build /opt/www /opt/www
RUN mkdir -p runtime/logs
