# Stockroom

A Laravel 12 inventory page built with Blade, Bootstrap 5 and the browser Fetch API. Add a product, quantity and unit price, or select **Edit** on any row. The table and totals update without a page reload. **Cancel edit** discards unsaved changes.

## Run the packaged app

[Download stockroom-laravel.zip](https://github.com/Vid876/stockroom-laravel/releases/latest/download/stockroom-laravel.zip) from the latest release. This ZIP includes the production Composer dependencies, Bootstrap CSS and the Inter font. It starts with an empty inventory.

1. Extract the ZIP on a server with 64-bit PHP 8.2 or newer and the standard Laravel PHP extensions, including Mbstring, OpenSSL, Fileinfo, DOM and XML.
2. Serve the extracted `public/` directory as the web root. The PHP process needs write access to `storage/` and `bootstrap/cache/`. On Apache, enable URL rewriting and allow the included `.htaccess` files.
3. For a local preview, run `php artisan serve` in the extracted folder and open [http://127.0.0.1:8000](http://127.0.0.1:8000).

The ZIP needs no file edits, database, Composer install or frontend build. The first run generates a private key in `storage/app/private/app.key` unless the host supplies `APP_KEY`. The app is a shared inventory without sign-in. Anyone with access to the running page can view and edit its products.

## Storage and calculations

- Products are saved to `storage/app/private/inventory.json` on the first submission. A separate file lock protects the read, update and atomic replacement of the JSON file.
- Each row has a UUID and a UTC submission timestamp. The table shows local time and defaults to newest first. Editing preserves both the ID and the original timestamp.
- Product names accept up to 120 characters. Quantities accept whole numbers from 0 to 999,999. Unit prices use USD from $0.00 to $999,999.99.
- Prices are stored as two-decimal strings. PHP multiplies quantity by unit price in integer cents and sums the results for the grand total.

## Develop from source

GitHub's source archive and a Git clone omit `vendor/`. Run these commands from the project root with PHP and Composer installed.

```sh
composer install
php artisan test
php artisan serve
```

The tests use isolated storage. They cover JSON persistence, chronological ordering, duplicate names, validation, edits, cent arithmetic and malformed JSON.

Bootstrap and Inter are bundled with their license files in `public/assets/`.
