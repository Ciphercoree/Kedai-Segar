-- The database for Kedai Segar. It is created the first time the backend runs.
-- Money is stored in sen (RM 1.50 = 150).

CREATE TABLE products (
  id       TEXT PRIMARY KEY,
  name     TEXT NOT NULL,
  price    INTEGER NOT NULL CHECK (price >= 0),
  unit     TEXT NOT NULL,
  category TEXT NOT NULL,
  colour   TEXT NOT NULL,
  position INTEGER NOT NULL
);

CREATE TABLE orders (
  number     INTEGER PRIMARY KEY AUTOINCREMENT,
  token_hash TEXT NOT NULL,               -- proves an order belongs to this shopper
  name       TEXT NOT NULL,
  slot       TEXT NOT NULL,
  status     TEXT NOT NULL DEFAULT 'placed' CHECK (status IN ('placed', 'cancelled')),
  items      INTEGER NOT NULL,
  subtotal   INTEGER NOT NULL,
  discount   INTEGER NOT NULL,
  total      INTEGER NOT NULL,
  created_at TEXT NOT NULL                -- UTC
);

CREATE TABLE order_lines (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  order_number INTEGER NOT NULL REFERENCES orders(number),
  product_id   TEXT REFERENCES products(id),   -- empty for a shopper's own item
  name         TEXT NOT NULL,
  price        INTEGER NOT NULL,          -- the price on the day
  qty          INTEGER NOT NULL CHECK (qty BETWEEN 1 AND 99)
);

-- The first order will be number 1001
INSERT INTO sqlite_sequence (name, seq) VALUES ('orders', 1000);

INSERT INTO products (id, name, price, unit, category, colour, position) VALUES
  ('apple', 'Red apple', 150, 'each', 'Fruit', '#ffc9bd', 1),
  ('banana', 'Banana', 90, 'each', 'Fruit', '#ffe48f', 2),
  ('strawberry', 'Strawberries', 1290, '250 g', 'Fruit', '#cdeab5', 3),
  ('orange', 'Orange', 180, 'each', 'Fruit', '#bfe0f7', 4),
  ('watermelon', 'Watermelon slice', 450, 'each', 'Fruit', '#ffd3a6', 5),
  ('grapes', 'Purple grapes', 990, '500 g', 'Fruit', '#e2cdf3', 6),
  ('carrot', 'Carrot', 120, 'each', 'Vegetables', '#cdeab5', 7),
  ('tomato', 'Tomato', 80, 'each', 'Vegetables', '#ffe48f', 8),
  ('broccoli', 'Broccoli', 520, 'each', 'Vegetables', '#ffc9bd', 9),
  ('aubergine', 'Aubergine', 340, 'each', 'Vegetables', '#ffd3a6', 10),
  ('milk', 'Fresh milk', 650, '1 litre', 'Dairy', '#bfe0f7', 11),
  ('eggs', 'Eggs', 890, '6 pack', 'Dairy', '#ffe48f', 12),
  ('cheese', 'Cheddar cheese', 1390, '200 g', 'Dairy', '#e2cdf3', 13),
  ('bread', 'Country bread', 380, 'loaf', 'Bakery', '#bfe0f7', 14),
  ('croissant', 'Butter croissant', 420, 'each', 'Bakery', '#cdeab5', 15),
  ('juice', 'Orange juice', 590, '1 litre', 'Pantry', '#e2cdf3', 16),
  ('rice', 'White rice', 2890, '5 kg', 'Pantry', '#ffd3a6', 17),
  ('honey', 'Honey', 1850, '350 g', 'Pantry', '#ffc9bd', 18);
