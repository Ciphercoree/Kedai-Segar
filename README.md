# Kedai Segar

An online grocery shop with a JavaScript frontend, a PHP backend and a database (SQLite on your computer, MySQL or MariaDB on a web host).

![The market photo from the top of the shop](frontend/photos/hero.jpg)

**Try it:** https://ciphercoree.github.io/Kedai-Segar/

The online demo runs the frontend only, so orders are saved on your own device. Run the project on a computer to use the backend and database.

## Features

- 18 products with search, categories, sorting and favourites
- Basket with quantities, your own items, a budget bar and Undo
- Promo code `SEGAR10`: 10% off from RM 30
- Checkout with a collection time, and a receipt to send or print
- Order history with spending totals, buy again and cancel
- Private staff page to see new orders and mark them ready or collected
- Dark mode and a phone layout

Prices are samples and no payment is taken.

## Run it

You need PHP 8.1 or newer with SQLite. XAMPP includes both.

**Windows, quickest:** double-click `start.bat`. The shop opens at http://localhost:8000.

**With XAMPP:** copy this folder into `C:\xampp\htdocs`, start Apache, then open http://localhost/Kedai-Segar/.

**Mac or Linux:** run this in the project folder, then open http://localhost:8000.

```
php -S localhost:8000 -t . backend/router.php
```

The database is created the first time the shop opens. To start again with an empty one, stop the server and delete `backend/data/shop.sqlite`.

If you open `frontend/index.html` without a server, the shop still works, but orders are saved in that browser only.

## Staff page

Run `set-password.bat` once to choose a password, then open `/backend/staff.php` in your shop's address. It shows new orders as they arrive. When you mark one ready, the shopper sees it on their Orders page.

If you run the shop from a copy in `htdocs`, run the `set-password.bat` in that copy.

## Put it online

[HOSTING.md](HOSTING.md) shows how to put the full shop on a free web host.

## Folders

```
frontend/
  index.html        the page
  css/shop.css      the design
  css/staff.css     the staff page design
  js/shop.js        basket, checkout, orders and everything you click
  js/api.js         sends requests to the backend
  js/products.js    copy of the products for use without the backend
  js/staff.js       small helpers for the staff page
  js/photos.js      photographer credits
  photos/           the photos
backend/
  api.php           reads each request and calls the right function
  orders.php        checks, saves, reads and cancels orders
  staff.php         the private orders page
  database.php      opens the database
  schema.sql        the tables for SQLite
  schema.mysql.sql  the tables for MySQL or MariaDB
  products.sql      the 18 products
  setup.php         used by set-password.bat and prepare-upload.bat
  router.php        used by start.bat
  data/             the database is created here
```

## API

| Request | What it does |
| --- | --- |
| `GET /backend/api.php/products` | Lists the products |
| `POST /backend/api.php/orders` | Places an order |
| `GET /backend/api.php/orders/1001` | Reads one order |
| `POST /backend/api.php/orders/1001/cancel` | Cancels one order |

The last two need the order's token in an `X-Order-Token` header. The shopper's browser gets the token when the order is placed.

The backend looks up prices and adds up the total itself, so changing a price in the browser does not work.

## Photos

The photos are from Wikimedia Commons. The photographers and licences are in [frontend/photos/CREDITS.md](frontend/photos/CREDITS.md).
