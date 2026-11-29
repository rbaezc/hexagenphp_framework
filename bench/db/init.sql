-- Same table and data for every framework.
CREATE TABLE items (
    id         SERIAL PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    price      INTEGER      NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO items (name, price)
SELECT 'Item ' || n, (n * 37) % 10000
FROM generate_series(1, 10000) AS n;
