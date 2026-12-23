-- The MySQL or MariaDB tables, used on a web host. They are created on the first visit.
-- Money is stored in sen (RM 1.50 = 150).

CREATE TABLE IF NOT EXISTS products (
  id       VARCHAR(40) PRIMARY KEY,
  name     VARCHAR(80) NOT NULL,
  price    INT UNSIGNED NOT NULL,
  unit     VARCHAR(20) NOT NULL,
  category VARCHAR(40) NOT NULL,
  colour   VARCHAR(20) NOT NULL,
  position INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  number     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token_hash CHAR(64) NOT NULL,
  name       VARCHAR(24) NOT NULL,
  slot       VARCHAR(40) NOT NULL,
  status     ENUM('placed', 'ready', 'collected', 'cancelled') NOT NULL DEFAULT 'placed',
  items      INT UNSIGNED NOT NULL,
  subtotal   INT UNSIGNED NOT NULL,
  discount   INT UNSIGNED NOT NULL,
  total      INT UNSIGNED NOT NULL,
  created_at CHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1001;

CREATE TABLE IF NOT EXISTS order_lines (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number INT UNSIGNED NOT NULL,
  product_id   VARCHAR(40),
  name         VARCHAR(80) NOT NULL,
  price        INT UNSIGNED NOT NULL,
  qty          INT UNSIGNED NOT NULL,
  FOREIGN KEY (order_number) REFERENCES orders(number),
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attempts (
  action VARCHAR(80) NOT NULL,
  at     INT UNSIGNED NOT NULL,
  INDEX (action, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
