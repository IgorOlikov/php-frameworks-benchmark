#!/bin/sh
set -eu
php bin/init.php
php bin/console cache:warmup --no-debug
mkdir -p /run/catalog-fpm
exec php-fpm -F
