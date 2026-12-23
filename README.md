# Perri Beauty

Laravel, Inertia and React (TypeScript) web application for Perri Beauty.

## Local setup

Requirements are PHP 8.4.1 or later, Composer, Node.js 22.12 or later, the PHP
`pdo_pgsql` extension, and PostgreSQL.

1. Run `composer install` and `npm install`. For a fresh checkout, copy
   `.env.example` to `.env` and run `php artisan key:generate`.
2. Create a PostgreSQL database named `perry` and set the `DB_*` values in
   `.env` for a database user with access to it.
3. Run `php artisan migrate`.
4. Run `composer dev` and `npm run dev` in separate terminals.

Add routes in `routes/web.php` and React pages in `resources/js/pages`. There
are no pages yet, so `/` returns 404.

Run `composer test` for the tests and `npm run build` to type-check and build
the frontend. Tests that use the database should run against a separate
PostgreSQL database named `perry_test`.
