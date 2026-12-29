# Drink Online Shop

An online shop for drinks, built with HTML, CSS, JavaScript, PHP and MySQL during my retraining in application development.

![Image 15 05 24 at 12 05](https://github.com/wms198/Drink-Online-Shop/assets/130672683/d35ff036-2989-4dfc-b4c6-d48dd8006f10)

## What it does

- Product list and product pages
- Cart that updates without reloading the page
- Sign-up and login with hashed passwords
- A guest's cart moves into their account when they log in
- Address form and order confirmation (there is no payment step)

## Run it

You need PHP 8.1 or newer and MySQL or MariaDB, for example with XAMPP.

1. Import the database: `mysql -u root < database.sql`
2. Start the shop: `php -S localhost:8000`
3. Open http://localhost:8000

The shop connects to `localhost` as `root` without a password, the XAMPP default. To change that, set `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD` and `DB_NAME`.

## Note

This is a practice project. It is not affiliated with Spindrift. The product images in this repository are placeholders.
