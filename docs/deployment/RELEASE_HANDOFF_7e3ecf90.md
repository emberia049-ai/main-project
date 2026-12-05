# Bighouz release handoff · 7e3ecf90

The release ZIP was extracted and verified locally on 5 December 2026 using a disposable MySQL database. Staging and live deployment remain deferred.

## Release artifact

- [bighouz-7e3ecf90-release.zip](../../.runtime/bighouz-7e3ecf90-release.zip) is a local workspace artifact.
- SHA-256: `ED1F3308BB3186FA567887B018762DBEB55EF2625BE3B710CF8850161675E66D`
- The ZIP contains committed application source and built frontend assets. Install production Composer dependencies after extraction.

## Local verification

| Check | Observed result |
| --- | --- |
| Admin login | Dashboard opened at `/admin` and fit a 360px viewport. |
| Seller login | Dashboard opened at `/seller/dashboard` and fit a 360px viewport. |
| Keyword search | `/shop?keyword=Recovery%20POS` returned HTTP 200 and preserved the keyword. |
| Customer COD | PKR 99 order persisted as `cash_on_delivery` and `unpaid`. Stock decreased from 48 to 47. |
| POS cash sale | PKR 99 order persisted as `cash` and `paid`. Stock decreased from 8 to 7. The cashier fit a 360px viewport. |

## Migration and cutover

1. Verify the ZIP checksum. Retain the previous application artifact and a target database backup with a verified restore procedure.
2. Extract the ZIP to a separate release directory. Run `composer install --no-dev --prefer-dist --optimize-autoloader`. Preserve the target environment configuration and existing `APP_KEY`. Set `CUSTOMER_CHECKOUT_COD_ONLY=true`, point the document root to `public/`, and verify POS addon activation and cashier permissions.
3. Rehearse the pending migrations on a copy of the target database. Schedule a maintenance window for the schema changes because the InnoDB conversion can lock and rebuild legacy tables.
4. Run `php artisan migrate --force` and check `php artisan migrate:status`. The two release migrations add `users.phone` when missing and convert applicable MySQL checkout tables to InnoDB.
5. Run `php artisan optimize:clear`, then rebuild configuration, route, and view caches. Smoke check admin and seller login, keyword search, COD order state, POS cash sale state, and both stock changes.

See [Deployment](DEPLOYMENT.md) for runtime requirements and cache commands.

## Rollback

1. If cutover fails, stop writes, switch traffic to the previous application artifact, and rebuild caches using that release's configuration.
2. The two release migrations retain their schema changes on rollback. If the previous application works with the migrated schema, retain it and run the previous release's smoke checks before reopening writes.
3. If the database must be restored, capture and reconcile orders, payments, and stock changes made after cutover before restoring the verified backup. Run smoke checks before resuming traffic.
