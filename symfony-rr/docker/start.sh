#!/bin/sh
set -eu
php bin/init.php
php bin/console cache:warmup --no-debug
exec rr serve -c .rr.yaml -o "http.pool.num_workers=${WORKERS:-24}"
