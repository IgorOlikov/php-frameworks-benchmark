#!/bin/sh
set -eu
php bin/init.php
php bin/console cache:warmup --no-debug
# Preload the compiled container classes into OPcache (php-fpm only: the file exists after warmup).
# Measured +20% on the DB benchmark and +14% on search. Set PRELOAD=0 to disable.
if [ "${PRELOAD:-1}" = 1 ]; then
    printf 'opcache.preload=%s\nopcache.preload_user=www-data\n' \
        /srv/catalog/var/cache/prod/App_KernelProdContainer.preload.php > /usr/local/etc/php/conf.d/99-preload.ini
fi
mkdir -p /run/catalog-fpm
exec php-fpm -F
