// A copy of the products, used only when the backend is not running.
// The backend's own list is in backend/products.sql. Change both together.
// Prices are in sen (RM 1.50 = 150 sen), so sums have no decimal mistakes.
let PRODUCTS = [
  { id: "apple",      name: "Red apple",        price: 150,  unit: "each",       group: "Fruit",      colour: "#ffc9bd" },
  { id: "banana",     name: "Banana",           price: 90,   unit: "each",       group: "Fruit",      colour: "#ffe48f" },
  { id: "strawberry", name: "Strawberries",     price: 1290, unit: "250 g",      group: "Fruit",      colour: "#cdeab5" },
  { id: "orange",     name: "Orange",           price: 180,  unit: "each",       group: "Fruit",      colour: "#bfe0f7" },
  { id: "watermelon", name: "Watermelon slice", price: 450,  unit: "each",       group: "Fruit",      colour: "#ffd3a6" },
  { id: "grapes",     name: "Purple grapes",    price: 990,  unit: "500 g",      group: "Fruit",      colour: "#e2cdf3" },
  { id: "carrot",     name: "Carrot",           price: 120,  unit: "each",       group: "Vegetables", colour: "#cdeab5" },
  { id: "tomato",     name: "Tomato",           price: 80,   unit: "each",       group: "Vegetables", colour: "#ffe48f" },
  { id: "broccoli",   name: "Broccoli",         price: 520,  unit: "each",       group: "Vegetables", colour: "#ffc9bd" },
  { id: "aubergine",  name: "Aubergine",        price: 340,  unit: "each",       group: "Vegetables", colour: "#ffd3a6" },
  { id: "milk",       name: "Fresh milk",       price: 650,  unit: "1 litre",    group: "Dairy",      colour: "#bfe0f7" },
  { id: "eggs",       name: "Eggs",             price: 890,  unit: "6 pack",     group: "Dairy",      colour: "#ffe48f" },
  { id: "cheese",     name: "Cheddar cheese",   price: 1390, unit: "200 g",      group: "Dairy",      colour: "#e2cdf3" },
  { id: "bread",      name: "Country bread",    price: 380,  unit: "loaf",       group: "Bakery",     colour: "#bfe0f7" },
  { id: "croissant",  name: "Butter croissant", price: 420,  unit: "each",       group: "Bakery",     colour: "#cdeab5" },
  { id: "juice",      name: "Orange juice",     price: 590,  unit: "1 litre",    group: "Pantry",     colour: "#e2cdf3" },
  { id: "rice",       name: "White rice",       price: 2890, unit: "5 kg",       group: "Pantry",     colour: "#ffd3a6" },
  { id: "honey",      name: "Honey",            price: 1850, unit: "350 g",      group: "Pantry",     colour: "#ffc9bd" }
];
