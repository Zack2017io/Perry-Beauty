# Perri Beauty

Laravel, Inertia and React (TypeScript) web application for Perri Beauty.

## Local setup

Requirements are PHP 8.4.1 or later, Composer, Node.js 22.12 or later, the PHP
`pdo_pgsql` and `intl` extensions, and PostgreSQL.

1. Run `composer install` and `npm install`. For a fresh checkout, copy
   `.env.example` to `.env` and run `php artisan key:generate`.
2. Create a PostgreSQL database named `perry` and set the `DB_*` values in
   `.env` for a database user with access to it.
3. Run `php artisan migrate` and `php artisan storage:link`.
4. Run `php artisan user:create` to create the first user, who gets full
   access, and to name their role.
5. Run `composer dev` and `npm run dev` in separate terminals.
6. For Perri Beauty, load the client's confirmed brand, menu, home page wording,
   collections and lengths. Products start as drafts, without shades or prices:
   `php artisan db:seed --class='Modules\Storefront\Database\Seeders\ClientStorefrontSeeder'`.

Two things must run next to the web server, in production too:

- `php artisan queue:work` sends emails
- `php artisan schedule:work` checks unfinished payments every minute, frees the
  items of orders nobody paid, deletes old bags, updates
  automatic exchange rates once a day, and retries sales tax reports every hour
  (in production, a cron entry for `php artisan schedule:run` does the same)

Checkout is closed until a Stripe secret key is saved under Payments in the
admin. Use a test key on your machine and pay with card 4242 4242 4242 4242.
Production accepts only a live key. The key is encrypted with `APP_KEY`: if that
changes, enter the Stripe key again. Gift card codes are encrypted with it too:
they keep working, but cannot be emailed again.

Sales tax is off until it is ticked under Payments. Stripe Tax works it out from
the delivery address and adds it on the payment page, only for places where the
store is registered in its Stripe account. The order gets the tax once it is paid.

`composer dev` raises PHP's upload limits with `config/php/uploads.ini`. Set the
same limits in production, or product photos over 2 MB and customers' videos will
be refused.

The admin is at `/admin`. All users must set up an authenticator app on first
sign-in. The shop is at `/`. With `MAIL_MAILER=log`,
emails such as user invitations are written to `storage/logs/laravel.log`.

## Structure

Each feature area lives in `Modules/<Name>` with its own routes, migrations,
policies, services and tests, and registers its provider in
`bootstrap/providers.php`. React pages are in `resources/js/pages`.

Permissions are enums named `module::resource::action`. List each module's enum
in `config/permissions.php`; roles are database
records, created and named in the admin. Never check a role name in code.

- `Core`: users, roles, audit log, settings
- `Catalog`: products, options, variants, photos, collections
- `Inventory`: stock per location and its history. It uses Catalog; Catalog must
  never use Inventory, because a store can switch Inventory off.
- `Storefront`: the public shop, and its home page, menus and information pages
- `Customers`: shop accounts and saved addresses. They have their own table and
  sign-in, separate from the users of the admin
- `Sales`: bag, checkout, orders, shipping zones, discounts, gift cards
- `Loyalty`: points for orders, swapped for one-time discount codes. It listens to
  the `OrderChanged` event of Sales; Sales must never use Loyalty
- `Ambassadors`: applications, personal links and codes, commission and payouts. It
  listens to `OrderReserved` and `OrderChanged`; Sales must never use it. Payouts are
  only recorded: the store sends the money itself
- `Groups`: customer groups such as salons or resellers, with their own application
  form, prices and minimum quantities. It replaces `BuyerTerms` of Storefront, which
  every price goes through; other modules must never use Groups
- `Payments`: the store's Stripe key and the only class that talks to Stripe
- `Reviews`: product reviews, checked in the admin before they are shown
- `Support`: the Help & Feedback page and its tickets

An order starts as unpaid and reserves its items. `OrderPayments` asks Stripe what
happened and then places the order or removes it. Never trust the browser on this.

Photos and videos from customers go through `CustomerMedia`. They stay in private
storage (`storage/app/private`, include it in backups) and a controller decides
who may open them. Photos are drawn again to remove hidden details such as where
they were taken. Videos are kept as they were sent.

A module adds shop pages in `Routes/shop.php`, which use the `shop` middleware
group. Prices and totals are always worked out on the server, in whole cents
(`Money`), and orders keep their own copy of names, prices and address.

Everything the shop shows comes from the database. Never write placeholder
content in code or seeders: leave out a section that has nothing to show.

A module that stores may switch off is listed in `config/modules.php`.

Static files live in a folder named after their use:

- `resources/sounds/notifications`: one sound per notification type
- `storage/app/public/branding`, `home`, `collections` and `products/{id}`: uploads,
  saved through `PublicFiles`

Keep the code light. Reuse what exists before adding something new, and give each
function one job:

- `resources/js/components/ui.tsx`: buttons, fields, cards, tables, pagination
- `resources/js/components/forms.tsx`: checkbox lists, save and cancel buttons,
  new password fields, search
- `resources/js/components/shop`: product and collection grids, swatches, search
- `resources/js/components/orders.tsx`: order items, totals and tracking
- `resources/js/lib/money.ts`: writing prices, in the shopper's currency unless told otherwise
- `resources/js/lib/lists.ts`: changing one row of a list in a form
- `resources/js/layouts`: the admin, sign-in and shop page frames
- `Notify::success()`, `error()`, `warning()` and `info()`: pop-up notifications
- `AuditEvent::record()`: the audit log
- `ModuleServiceProvider`: loads a module's migrations and admin routes
- `HasSlug`: unique web addresses
- `AdminAlert`: messages on the admin home page
- The `admin` route middleware group: sign-in, active account and two-factor
- `Modules\Core\Tests\CreatesUsers`: signed-in users for tests
- `Modules\Catalog\Tests\CreatesProducts`: products with variants for tests

Branding and currency defaults for a new installation are in `config/store.php`.
They can be changed under Settings.

Prices are typed in the default currency. Shoppers can choose any other store
currency that has an exchange rate under Settings, and pay in it. Each rate is
either typed or fetched daily from Frankfurter (`EXCHANGE_RATES_URL`).
An order keeps the rate it used, and Stripe gets it with the payment. A product can
have a fixed price in a currency instead of the converted one. In shop code,
always ask `ShopCurrency` what something costs, never read `price` directly.

A bag gets one discount: the shopper's code, or an automatic one if that saves
more. `Discounts` decides, and every rule is set in the admin. An order keeps the
discount's name and each item's part of it. An order with nothing left to pay
skips Stripe.

A gift card is a product with "This is a gift card" ticked. `GiftCards` makes and
emails the cards once the order is paid, and `GiftCardPayments` spends them. A card
is a way to pay, not a discount: the order keeps its full total. Sales tax is due on
that total, so `OrderTaxes` asks Stripe Tax for it and reports it when a card pays.
Never show or log a card's code; only its email does.

What customers read in emails and on their order page is changed under Messages in
the admin. The original texts are in `config/messages.php`; add new ones there and
read them with `Messages::text()`.

Give every `throttle` its own name, as in `throttle:10,1,checkout`. Without one,
all of a visitor's limited actions count together.

Run `composer test` for the tests and `npm run build` to type-check and build
the frontend. Tests that use the database should run against a separate
PostgreSQL database named `perry_test`.
