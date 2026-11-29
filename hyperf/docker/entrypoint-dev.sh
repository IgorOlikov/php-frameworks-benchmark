#!/bin/sh
set -e

composer install --no-scripts --no-interaction --prefer-dist

exec catalog-entrypoint
