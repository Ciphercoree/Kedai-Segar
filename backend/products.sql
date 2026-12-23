-- The products, added when the database is created. Prices are in sen (RM 1.50 = 150).
-- frontend/js/products.js has a copy for use without the backend. Change both together.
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
