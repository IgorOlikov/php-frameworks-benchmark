#!/bin/sh
# usage: bench-measure.sh LABEL pg|os|osn   (app must be running via bench-app.sh)
# Records idle memory, runs an 8 s warmup, then the k6 measurement while bench-mon.py samples CPU/memory from cgroups.
B=$(cd "$(dirname "$0")" && pwd); L=$1; T=$2
APP=bench-app; docker ps --format '{{.Names}}' | grep -q '^bench-web$' && APP=bench-app,bench-web
if [ "$T" = pg ]; then D=30; DB=bench-pg; else D=45; DB=bench-os; fi
python3 "$B/bench-mon.py" "idle $L" 3 app=$APP | tee -a "$B/benchmark-raw.txt"
"$B/bench-k6.sh" "$T" warm 8s >/dev/null
( sleep 2; python3 "$B/bench-mon.py" "$T $L" $((D-4)) app=$APP db=$DB ) >> "$B/benchmark-raw.txt" &
"$B/bench-k6.sh" "$T" "$L" ${D}s
wait; tail -1 "$B/benchmark-raw.txt"
