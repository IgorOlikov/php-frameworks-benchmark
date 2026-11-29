#!/bin/sh
set -eu

compose_file=${APP_COMPOSE_FILE:-compose.yaml}
postgres_user=${POSTGRES_USER:-hyperf}
postgres_db=${POSTGRES_DB:-catalog}
opensearch_index=${OPENSEARCH_PRODUCT_INDEX:-products}

docker compose -f "$compose_file" exec -T postgres psql -U "$postgres_user" -d "$postgres_db" \
    -c "DELETE FROM products WHERE sku LIKE 'LOAD-%' OR sku LIKE 'LOADSEED-%';"

docker compose -f "$compose_file" exec -T opensearch curl -fsS --max-time 120 -X POST \
    "http://127.0.0.1:9200/$opensearch_index/_delete_by_query?conflicts=proceed&refresh=true" \
    -H 'Content-Type: application/json' \
    -d '{"query":{"bool":{"should":[{"prefix":{"sku":"LOAD-"}},{"prefix":{"sku":"LOADSEED-"}}],"minimum_should_match":1}}}'
