-- The products, added when the database is created. Prices are in sen (RM 1.50 = 150).
-- frontend/js/products.js has a copy for use without the backend. Change both together.
INSERT INTO products (id, name, price, unit, category, colour, position, stock) VALUES
  ('apple', 'Red apple', 150, 'each', 'Fruit', '#ffc9bd', 1, 40),
  ('banana', 'Banana', 90, 'each', 'Fruit', '#ffe48f', 2, 40),
  ('strawberry', 'Strawberries', 1290, '250 g', 'Fruit', '#cdeab5', 3, 40),
  ('orange', 'Orange', 180, 'each', 'Fruit', '#bfe0f7', 4, 40),
  ('watermelon', 'Watermelon slice', 450, 'each', 'Fruit', '#ffd3a6', 5, 40),
  ('grapes', 'Purple grapes', 990, '500 g', 'Fruit', '#e2cdf3', 6, 40),
  ('carrot', 'Carrot', 120, 'each', 'Vegetables', '#cdeab5', 7, 40),
  ('tomato', 'Tomato', 80, 'each', 'Vegetables', '#ffe48f', 8, 40),
  ('broccoli', 'Broccoli', 520, 'each', 'Vegetables', '#ffc9bd', 9, 40),
  ('aubergine', 'Aubergine', 340, 'each', 'Vegetables', '#ffd3a6', 10, 40),
  ('milk', 'Fresh milk', 650, '1 litre', 'Dairy', '#bfe0f7', 11, 40),
  ('eggs', 'Eggs', 890, '6 pack', 'Dairy', '#ffe48f', 12, 40),
  ('cheese', 'Cheddar cheese', 1390, '200 g', 'Dairy', '#e2cdf3', 13, 40),
  ('bread', 'Country bread', 380, 'loaf', 'Bakery', '#bfe0f7', 14, 40),
  ('croissant', 'Butter croissant', 420, 'each', 'Bakery', '#cdeab5', 15, 40),
  ('juice', 'Orange juice', 590, '1 litre', 'Pantry', '#e2cdf3', 16, 40),
  ('rice', 'White rice', 2890, '5 kg', 'Pantry', '#ffd3a6', 17, 40),
  ('honey', 'Honey', 1850, '350 g', 'Pantry', '#ffc9bd', 18, 40);
