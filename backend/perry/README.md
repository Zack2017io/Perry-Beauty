# Perri Beauty API

Laravel backend for the Perri Beauty web and mobile clients.

## Local setup

Requirements are PHP 8.4.1 or later, Composer, the PHP `pdo_pgsql` extension,
and PostgreSQL. Run the following commands from `backend/perry`.

1. Run `composer install`. For a fresh checkout, copy `.env.example` to `.env`
   and run `php artisan key:generate`.
2. Create a PostgreSQL database named `perry` and set the `DB_*` values in
   `.env` for a database user with access to it.
3. Run `php artisan migrate`.
4. Run `composer dev` to start the local API server.

`GET /api/v1/health` returns `{"status":"ok"}` when the application responds.
Run `composer test` to verify API routing. Tests that use the database should
run against a separate PostgreSQL database named `perry_test`.
