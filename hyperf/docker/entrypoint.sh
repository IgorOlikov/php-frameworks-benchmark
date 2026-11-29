#!/bin/sh
set -e

php /opt/www/bin/hyperf.php migrate --force --no-interaction
php /opt/www/bin/hyperf.php catalog:create-search-index --no-interaction

exec php /opt/www/bin/hyperf.php start
