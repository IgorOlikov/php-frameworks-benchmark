#!/bin/sh
# Benchmark harness used for reports/benchmark-2026-11-29.md. Needs containers bench-pg (aliases postgres)
# and bench-os (alias opensearch) on docker network "bench"; see the report for the CPU layout.
# usage: app.sh PROJECT IMAGE WORKERS [extra docker run args...]
P=$1; IMG=$2; W=$3; shift 3
CPUS=3,4,9,10
docker rm -f bench-app bench-web >/dev/null 2>&1; docker volume rm bench-sock >/dev/null 2>&1
COMMON="--network bench --cpuset-cpus $CPUS"
case $P in
 octane)
  docker run -d --name bench-app $COMMON -p 127.0.0.1:9601:9501 "$@" -e APP_KEY=${BENCH_APP_KEY:-base64:$(head -c32 /dev/urandom | base64)} \
   -e OCTANE_WORKERS=$W -e DB_CONNECTION=pgsql -e DB_HOST=postgres -e DB_DATABASE=c_octane -e DB_USERNAME=catalog -e DB_PASSWORD=secret \
   -e OPENSEARCH_HOST=http://opensearch:9200 -e OPENSEARCH_PRODUCT_INDEX=p_octane -e OPENSEARCH_REFRESH=false \
   -e SESSION_DRIVER=array -e CACHE_STORE=array -e LOG_CHANNEL=stderr $IMG >/dev/null; H=/up;;
 hyperf)
  docker run -d --name bench-app $COMMON -p 127.0.0.1:9601:9501 "$@" -e APP_NAME=catalog -e APP_ENV=prod -e SCAN_CACHEABLE=true \
   -e SWOOLE_WORKER_NUM=$W -e SWOOLE_REACTOR_NUM=${REACTORS:-4} -e DB_HOST=postgres -e DB_PORT=5432 -e DB_DATABASE=c_hyperf -e DB_USERNAME=catalog -e DB_PASSWORD=secret \
   -e DB_POOL_MIN=1 -e DB_POOL_MAX=${DBPOOL:-10} -e DB_CONNECT_TIMEOUT=5 -e DB_WAIT_TIMEOUT=3 -e OPENSEARCH_HOST=http://opensearch:9200 -e OPENSEARCH_PRODUCT_INDEX=p_hyperf \
   -e OPENSEARCH_REFRESH=false -e OPENSEARCH_CONNECT_TIMEOUT=3 -e OPENSEARCH_TIMEOUT=5 -e OPENSEARCH_POOL_WAIT_TIMEOUT=3 -e OPENSEARCH_COROUTINE_CONCURRENCY=${OSCONC:-11} \
   -e DEFAULT_METRIC_INTERVAL=2 -e METRIC_BUFFER_INTERVAL=2 $IMG >/dev/null; H=/;;
 sffpm)
  docker volume create bench-sock >/dev/null
  docker run -d --name bench-app $COMMON -v bench-sock:/run/catalog-fpm "$@" -e APP_SECRET=x -e DB_DSN='pgsql:host=postgres;port=5432;dbname=c_sffpm' \
   -e DB_USER=catalog -e DB_PASSWORD=secret -e WORKERS=$W -e OPENSEARCH_PRODUCT_INDEX=p_sffpm $IMG >/dev/null
  docker run -d --name bench-web $COMMON -p 127.0.0.1:9601:9501 -v ${NGINX_CONF:-/opt/php-frameworks-benchmark/symfony-fpm/docker/nginx.conf}:/etc/nginx/nginx.conf:ro \
   -v bench-sock:/run/catalog-fpm ${NGINX_IMG:-nginx:stable-alpine} >/dev/null; H=/up;;
 sfrr)
  docker run -d --name bench-app $COMMON -p 127.0.0.1:9601:9501 "$@" -e APP_SECRET=x -e DB_DSN='pgsql:host=postgres;port=5432;dbname=c_sfrr' \
   -e DB_USER=catalog -e DB_PASSWORD=secret -e WORKERS=$W -e OPENSEARCH_PRODUCT_INDEX=p_sfrr $IMG >/dev/null; H=/up;;
esac
for i in $(seq 90); do curl -fsS -o /dev/null http://127.0.0.1:9601$H 2>/dev/null && break; sleep 1; done
curl -fsS -o /dev/null http://127.0.0.1:9601$H || { echo "START FAILED $P"; docker logs bench-app 2>&1 | tail -20; docker logs bench-web 2>&1 | tail -5; exit 1; }
# seed (idempotent)
DB=c_$P; IDX=p_$P
docker exec -i bench-pg psql -q -U catalog -d $DB < /opt/php-frameworks-benchmark/laravel-octane/loadtests/postgres-read-fixture.sql >/dev/null
CNT=$(docker exec bench-os curl -s "localhost:9200/$IDX/_count" | python3 -c "import json,sys;print(json.load(sys.stdin).get('count',0))")
if [ "$CNT" != "200" ]; then
  docker exec bench-os curl -s -XPOST "localhost:9200/$IDX/_delete_by_query?refresh=true" -H 'Content-Type: application/json' -d '{"query":{"match_all":{}}}' >/dev/null
  python3 /opt/php-frameworks-benchmark/symfony-fpm/loadtests/search-fixture.py | docker exec -i bench-os curl -s -o /dev/null -H 'Content-Type: application/x-ndjson' -XPOST "localhost:9200/$IDX/_bulk?refresh=true" --data-binary @-
fi
exit 0
