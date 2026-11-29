CREATE TABLE IF NOT EXISTS products (
    id uuid PRIMARY KEY, sku varchar(64) UNIQUE NOT NULL, name varchar(255) NOT NULL,
    description text NOT NULL, price_minor bigint NOT NULL, currency char(3) NOT NULL,
    active boolean NOT NULL DEFAULT true, created_at timestamp(6) NOT NULL, updated_at timestamp(6) NOT NULL
);
CREATE INDEX IF NOT EXISTS products_active_created_at_index ON products(active, created_at);
