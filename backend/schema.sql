-- The SQLite tables, used on your own computer. They are created on the first visit.
-- schema.mysql.sql has the same tables for a web host. Change both together.
-- Money is stored in sen (RM 1.50 = 150).

CREATE TABLE IF NOT EXISTS products (
  id       TEXT PRIMARY KEY,
  name     TEXT NOT NULL,
  price    INTEGER NOT NULL CHECK (price >= 0),
  unit     TEXT NOT NULL,
  category TEXT NOT NULL,
  colour   TEXT NOT NULL,
  position INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS orders (
  number     INTEGER PRIMARY KEY AUTOINCREMENT,
  token_hash TEXT NOT NULL,               -- proves an order belongs to this shopper
  name       TEXT NOT NULL,
  slot       TEXT NOT NULL,
  status     TEXT NOT NULL DEFAULT 'placed' CHECK (status IN ('placed', 'ready', 'collected', 'cancelled')),
  items      INTEGER NOT NULL,
  subtotal   INTEGER NOT NULL,
  discount   INTEGER NOT NULL,
  total      INTEGER NOT NULL,
  created_at TEXT NOT NULL                -- UTC
);

CREATE TABLE IF NOT EXISTS order_lines (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  order_number INTEGER NOT NULL REFERENCES orders(number),
  product_id   TEXT REFERENCES products(id),   -- empty for a shopper's own item
  name         TEXT NOT NULL,
  price        INTEGER NOT NULL,          -- the price on the day
  qty          INTEGER NOT NULL CHECK (qty BETWEEN 1 AND 99)
);

-- Recent logins and orders, counted so that nobody can flood the shop
CREATE TABLE IF NOT EXISTS attempts (
  action TEXT NOT NULL,
  at     INTEGER NOT NULL
);

-- The first order will be number 1001
INSERT INTO sqlite_sequence (name, seq) VALUES ('orders', 1000);
