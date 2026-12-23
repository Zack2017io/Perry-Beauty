# Perri Beauty

Laravel, Inertia and React (TypeScript) web application for Perri Beauty.

## Local setup

Requirements are PHP 8.4.1 or later, Composer, Node.js 22.12 or later, the PHP
`pdo_pgsql` extension, and PostgreSQL.

1. Run `composer install` and `npm install`. For a fresh checkout, copy
   `.env.example` to `.env` and run `php artisan key:generate`.
2. Create a PostgreSQL database named `perry` and set the `DB_*` values in
   `.env` for a database user with access to it.
3. Run `php artisan migrate` and `php artisan storage:link`.
4. Run `php artisan user:create` to create the first user, who gets full
   access, and to name their role.
5. Run `composer dev` and `npm run dev` in separate terminals.

The admin is at `/admin`. All users must set up an authenticator app on first
sign-in. There is no storefront yet, so `/` returns 404. With `MAIL_MAILER=log`,
emails such as user invitations are written to `storage/logs/laravel.log`.

## Structure

Each feature area lives in `Modules/<Name>` with its own routes, migrations,
policies, services and tests, and registers its provider in
`bootstrap/providers.php`. React pages are in `resources/js/pages`.

Permissions are enums named `module::resource::action`. List each module's enum
in `config/permissions.php`; roles are database
records, created and named in the admin. Never check a role name in code.

Branding and currency defaults for a new installation are in `config/store.php`.
They can be changed under Settings.

Run `composer test` for the tests and `npm run build` to type-check and build
the frontend. Tests that use the database should run against a separate
PostgreSQL database named `perry_test`.
