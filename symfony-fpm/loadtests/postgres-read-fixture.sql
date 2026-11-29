-- Fixture for postgres-read.js. Run in the isolated benchmark database.
INSERT INTO products (id, sku, name, description, price_minor, currency, active, created_at, updated_at)
SELECT ('00000000-0000-4000-8000-' || lpad(n::text, 12, '0'))::uuid,
       'LOADSEED-PG-' || n, 'Benchmark Product', 'PostgreSQL primary-key lookup',
       100, 'RUB', true, now(), now()
FROM generate_series(1, 200) AS n
ON CONFLICT (id) DO NOTHING;
