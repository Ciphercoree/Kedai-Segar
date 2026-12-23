# Kedai Segar

An online grocery shop with a JavaScript frontend, a PHP backend and a database (SQLite on your computer, Postgres on Vercel).

![The market photo from the top of the shop](frontend/photos/hero.jpg)

**Try it:** https://kedai-segar.vercel.app

## Features

- 18 products with search, categories, sorting and favourites
- Live stock: low stock warnings, sold out products, and no overselling
- Basket with quantities, your own items, a budget bar and Undo
- Promo code `SEGAR10`: 10% off from RM 30
- Checkout with a collection time and a note for the shop, and a receipt to send or print
- Order progress that updates by itself: placed, ready, collected
- Order history with spending totals, buy again and cancel
- Private staff pages for orders, prices and stock, sales figures and the password
- Can be installed like an app, and opens without internet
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

The Products page changes prices and stock. The Sales page shows the last 7 days and the best sellers.

If you run the shop from a copy in `htdocs`, run the `set-password.bat` in that copy.

## Put it online

The shop runs on Vercel. To update it, run `npx vercel --prod` in this folder. To set up your own copy:

1. Import the repository into Vercel.
2. In the project's **Storage** tab, create a Neon Postgres database on the free plan and connect it. This adds `DATABASE_URL`. The tables are created on the first visit.
3. Add an environment variable called `STAFF_PASSWORD_HASH`, made with PHP's `password_hash`. You can change the password later on the staff page.
4. Redeploy.

Without a database, the site still works as a demo that saves orders on each visitor's own device.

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
  sw.js             opens the shop without internet
  photos/           the photos
api/
  index.php         passes visits to the backend on Vercel
backend/
  api.php           reads each request and calls the right function
  orders.php        checks, saves, reads and cancels orders
  staff.php         the private staff pages
  sessions.php      keeps staff logins in the database
  database.php      opens the database
  schema.sql        the tables for SQLite
  schema.pgsql.sql  the tables for Postgres
  products.sql      the 18 products
  setup.php         used by set-password.bat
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
