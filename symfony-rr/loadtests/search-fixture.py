"""Emit 200 deterministic documents for the isolated catalog benchmark index."""
# Dates use the same ATOM format as the API indexes (+00:00). PHP parses a trailing "Z"
# about 15x slower (timezone abbreviation lookup), which skewed hydration cost.
import json

for n in range(1, 201):
    uid = f"00000000-0000-4000-8000-{n:012}"
    product = {
        "id": uid,
        "sku": f"PERF-{n}",
        "name": "Saturation Product",
        "description": "benchmark",
        "active": True,
        "price_minor": 100,
        "currency": "RUB",
        "created_at": "2026-11-01T00:00:00+00:00",
        "updated_at": "2026-11-01T00:00:00+00:00",
    }
    print(json.dumps({"index": {"_id": uid}}))
    print(json.dumps(product))
