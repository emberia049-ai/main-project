# E2E smoke harness

**Current approach:** HTTP feature smoke via `tests/Feature/CommerceSmokeTest.php` (no Playwright/Cypress in-repo yet).

## Run

```bash
php vendor/bin/phpunit tests/Feature/CommerceSmokeTest.php --do-not-cache-result
```

## Covered paths

- Storefront home + login
- Guest checkout redirect
- Seller KYC and admin operations/deposits return 404 without appropriate session

## Future

- Add Playwright when CI can run a browser against `php artisan serve` + built Vite assets.
- Extend smoke list to signed checkout, seller KYC upload, and partial payout request once a browser runner exists.