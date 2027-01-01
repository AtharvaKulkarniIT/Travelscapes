# Travelscapes

Travelscapes is a PHP/MySQL travel package site. PHP handles database access, authentication, pricing, and payment status; browser code never connects directly to MySQL.

## Requirements

- PHP 8.3+ with `mysqli` and `curl`
- MySQL or MariaDB
- HTTPS and a configured Stripe account for live payments

## Local setup

1. Import `Database/travelscapes.sql`, then apply the SQL files in `Database/migrations/` in filename order. Resolve duplicate admin names, user emails, or usernames before applying migration `003`.
2. Configure the environment variables listed in `.env.example` in the PHP server environment. The example file is documentation only; the app does not load `.env` files.
3. Use Stripe test keys first. Configure a Stripe webhook at `/payments/webhook.php` for `checkout.session.completed`, `checkout.session.async_payment_succeeded`, and `checkout.session.expired`.
4. Create an administrator with a unique password hash. `admin_login.Admin_Password` must contain the result of PHP `password_hash($password, PASSWORD_DEFAULT)`. The schema intentionally creates no default administrator credentials. On an existing database, replace any legacy plaintext admin passwords with new hashes before deploying; the new login rejects plaintext passwords.
5. Serve the repository through PHP with the project base URL set in `APP_BASE_URL`. Set database credentials and Stripe secrets outside the web root and source control.

Checkout totals are computed from the selected destination package plus the selected hotel's nightly rate multiplied by trip days and traveler count. The server stores each booking as pending; only a verified Stripe API response or signed webhook can mark it paid. Returning to the success URL alone does not confirm payment.

The old `/Payment Interface/` URLs are retained only as redirects/deprecation notices; the active checkout code lives under `payments/`. Existing customer/admin public paths remain in place while shared server-side code is under `includes/`.

## CI and security automation

- GitHub Actions CI lints every PHP file, checks JavaScript syntax, and runs Stripe webhook/redirect security checks.
- CodeQL scans JavaScript/TypeScript and GitHub Actions workflows. CodeQL does not support PHP, so PHP receives syntax validation in CI.
- Dependabot checks GitHub Actions dependencies weekly.

## Production deployment

Do not deploy with Stripe test keys. Configure production DB and Stripe credentials through the hosting platform's secret/environment settings, use an HTTPS `APP_BASE_URL`, apply the SQL migrations, and configure the Stripe webhook before accepting payments. Restrict access to `includes/`, `Database/`, `.git/`, and environment files at the web server; the included `.htaccess` does this for Apache, while Nginx needs equivalent location rules. Back up the database and establish rate limits, monitoring, and a tested admin credential rotation process before launch.
