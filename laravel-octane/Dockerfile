FROM hyperf/hyperf:8.4-alpine-v3.22-swoole
WORKDIR /srv/catalog
ENV APP_ENV=production APP_DEBUG=false
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-scripts --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --optimize && php -m | grep -ix swoole
COPY docker/php.ini /etc/php84/conf.d/99-catalog.ini
ENTRYPOINT ["sh", "docker/start.sh"]
