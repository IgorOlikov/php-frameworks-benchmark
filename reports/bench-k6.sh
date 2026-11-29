#!/bin/sh
# usage: k6.sh pg|os|osn LABEL DURATION [VUS]
T=$1; L=$2; D=$3; J=$(cd "$(dirname "$0")" && pwd)/k6.json
case $T in
  pg)  SCR=postgres-read.js; V=${4:-100}; X="";;
  os)  SCR=opensearch-app.tmp.js; V=${4:-200}; X="-e EXPECTED_HITS=20";;                                   # OpenSearch SDK
  osn) SCR=opensearch-app.tmp.js; V=${4:-200}; X="-e EXPECTED_HITS=20 -e SEARCH_PATH=/api/v1/native/products";; # native HTTP client
esac
taskset -c 2,5,8,11 k6 run --quiet --summary-export=$J -e BASE_URL=http://127.0.0.1:9601 -e VUS=$V -e DURATION=$D $X \
  /opt/php-frameworks-benchmark/laravel-octane/loadtests/$SCR >/dev/null 2>&1
python3 -c "
import json;m=json.load(open('$J'))['metrics'];d=m['http_req_duration'];c=m['checks']
print('$T $L vus=$V rps=%.0f p95=%.2f p99=%.2f checks_fail=%s req_fail=%s'%(m['http_reqs']['rate'],d['p(95)'],d['p(99)'],c.get('fails',0),m['http_req_failed'].get('passes',0)))" | tee -a $(cd "$(dirname "$0")" && pwd)/benchmark-raw.txt
