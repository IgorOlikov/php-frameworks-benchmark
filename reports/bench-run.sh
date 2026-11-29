#!/bin/sh
# usage: bench.sh LABEL [pg|os|both] [PGVUS] [OSVUS]   (app must be running)
B=$(cd "$(dirname "$0")" && pwd)
L=$1; M=${2:-both}
if [ $M != os ]; then $B/bench-k6.sh pg warm 8s ${3:-100} >/dev/null; $B/bench-k6.sh pg "$L" ${PGDUR:-30s} ${3:-100}; fi
if [ $M != pg ]; then $B/bench-k6.sh os warm 8s ${4:-200} >/dev/null; $B/bench-k6.sh os "$L" ${OSDUR:-40s} ${4:-200}; fi
