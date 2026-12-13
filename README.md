<div align="center">

# uShop

**A full-stack campus store: storefront, cart, checkout, staff dashboard and a built-in shopping assistant.**

[**Live demo →**](https://ushop-mocha.vercel.app)

![PHP](https://img.shields.io/badge/PHP-8-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-vanilla-F7DF1E?logo=javascript&logoColor=black)
![Vercel](https://img.shields.io/badge/hosted%20on-Vercel-000000?logo=vercel&logoColor=white)

<img src="docs/screenshots/home.jpg" alt="uShop home page" width="100%">

</div>

## Overview

uShop is a campus store with two sides: a **Heritage** collection of apparel, headwear, gifts and prints, and an **Essentials** aisle of textbooks, tech, study supplies and snacks. Shoppers browse, search, fill a bag and check out. Staff sign in to a dashboard to manage products, review orders and read customer messages. Everything is server-rendered PHP on a MySQL database, with no framework.

## Features

**Storefront**
- Editorial home page with a full-bleed hero, lookbook and featured collection
- Shop page with category filters, sorting and search
- Product pages with image galleries, stock status, SKUs and "pairs well with" suggestions

**Cart and checkout**
- Session-based bag with quantity updates and a live count in the header
- Checkout with field-by-field validation, pickup or delivery, and free delivery over $35
- Order receipt page; stock is decremented in a single database transaction

**Staff dashboard**
- Sign-in with hashed passwords (`password_hash` / `password_verify`)
- Revenue, order and low-stock summary
- Product, order and contact-message views

**Store assistant**
- "Ask the store" chat panel that answers questions about products, hours, shipping and returns

**Security and quality**
- PDO prepared statements everywhere, CSRF tokens on every form, output escaping
- Least-privilege database account (not root)
- Database-backed sessions for serverless hosting, file sessions locally
- Responsive layout and accessible markup (labels, landmarks, keyboard-friendly controls)

## Screenshots

| Shop | Product |
|---|---|
| <img src="docs/screenshots/shop.jpg" alt="Shop page"> | <img src="docs/screenshots/product.jpg" alt="Product page"> |
| **Bag** | **Checkout** |
| <img src="docs/screenshots/cart.jpg" alt="Shopping bag"> | <img src="docs/screenshots/checkout-filled.jpg" alt="Checkout form"> |
| **Receipt** | **Store assistant** |
| <img src="docs/screenshots/receipt.jpg" alt="Order receipt"> | <img src="docs/screenshots/chatbot.jpg" alt="Store assistant chat"> |
| **Search** | **Staff dashboard** |
| <img src="docs/screenshots/search.jpg" alt="Search results"> | <img src="docs/screenshots/admin-orders.jpg" alt="Staff dashboard"> |

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8, PDO |
| Database | MySQL / MariaDB locally, TiDB Cloud (MySQL-compatible) in production |
| Frontend | Bootstrap 5, custom CSS, vanilla JavaScript |
| Hosting | Vercel (PHP runtime) |

## Run it locally (XAMPP)

1. Copy this folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open <http://localhost/phpmyadmin> and **Import** `sql/ushop.sql`. This creates the database, a limited `ushop_user` account and the seed catalog.
4. Visit `http://localhost/<folder-name>/`.

### Environment variables (hosting)

Local runs need none. In production, set:

| Variable | Purpose |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Database connection |
| `DB_SSL` | Turn on TLS for hosted MySQL |
| `DB_SESSIONS` | Store PHP sessions in the database |

## Project structure

```
├── index.php            Home page
├── shop.php             Catalog with filters and search
├── productPage.php      Product detail
├── userCart.php         Shopping bag
├── checkout.php         Checkout and receipt
├── contact.php          Contact form and FAQ
├── admin.php            Staff dashboard
├── chatbot.php          Store assistant endpoint
├── config.php           DB connection, sessions, helpers
├── product.php          Product model
├── includes/            Header, footer, product card
├── css/ js/ fonts/      Styles, scripts, self-hosted fonts
├── images/              Product and home photography
└── sql/ushop.sql        Schema and seed data
```

## Author

Built by **Muhammad Baig** ([@MuhammadB786](https://github.com/MuhammadB786)).
