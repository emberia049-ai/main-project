# Deployment

Production preparation for this Laravel 10 + Vite storefront. Do not commit `.env` or any live secret.

## Runtime

- PHP `^8.2` (verified with PHP 8.2.26).
- PHP extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- Node.js 18 or newer and npm (verified with Node 24.20.0 and npm 12.0.2).
- MySQL 8 or a compatible MySQL server.
- Web root: `public/`.

## First boot

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan storage:link
npm install
npm run build
php artisan migrate --force
```

`npm run build` writes the Vite manifest to `public/build`. That directory is served by the storefront and is not ignored. Remove `public/hot` on the server so Laravel uses the built assets instead of a Vite dev server.

## COD and POS release settings

- Set `CUSTOMER_CHECKOUT_COD_ONLY=true` on the target before caching configuration. Customer COD orders are placed unpaid and follow the existing collection and confirmation flow.
- Use the established application database as the migration baseline. Rehearse both checkout migrations against a copy of that database. The InnoDB conversion can lock and rebuild legacy tables. Take a restorable backup and schedule the conversion within a maintenance window.
- Enable the POS addon where required and give cashier operators the appropriate permission. Smoke check an unpaid customer COD order and a paid POS cash sale, including the stock change for each.

## Cache

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

`api/v2/razorpay/pay-with-razorpay` is named `api.razorpay.pay`. `api/v2/razorpay/payment` keeps the name `api.razorpay.payment` used by the checkout forms. Other duplicate route names are renamed on the earlier registration. The name `route()` already resolved stays on the later registration.

Run `php artisan optimize:clear` before tests. A cached config ignores PHPUnit database overrides.

## Queue

`QUEUE_CONNECTION` defaults to `sync`, and this slice has no queued job classes. Use a worker only after a human sets a real queue connection:

```bash
php artisan queue:work --sleep=3 --tries=3
```

## Environment

Copy `.env.example`. It lists every required key with empty secrets. Set these before a public deploy:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_KEY` from `php artisan key:generate`
- `APP_URL` as the public https URL
- `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`
- `DEMO_MODE=Off`
- `SESSION_SECURE_COOKIE=true` and `FORCE_HTTPS=true` behind HTTPS
- Mail values only if mail is enabled
- Payment, SMS, and storage secrets only for providers a human has enabled

Leave `REFUND_SAFEPAY_ENABLED=false` and `REFUND_SAFEPAY_PRODUCTION_APPROVED=false` until a human approves that provider.

## Security checklist

- Document root is `public/`. `storage/` and `.env` are not web-accessible.
- `.env`, database dumps, `vendor/`, and `node_modules/` stay untracked.
- `APP_DEBUG` is false and a unique `APP_KEY` is set.
- Database, mail, payment, SMS, and cloud keys are set outside git.
- HTTPS is forced and the session cookie is secure.
- Demo mode is off.
- Safepay and other unused payment providers stay disabled.
- `php artisan storage:link` is the only public storage path.
