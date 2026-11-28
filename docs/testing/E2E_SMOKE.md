# E2E smoke harness

**Current approach:** HTTP feature smoke via `tests/Feature/CommerceSmokeTest.php`, plus Playwright browser smoke (`e2e/commerce-smoke.spec.ts`). See `docs/testing/PLAYWRIGHT.md`.

## Run

```bash
php vendor/bin/phpunit tests/Feature/CommerceSmokeTest.php --do-not-cache-result
```

## Covered paths

- Storefront home + login
- Guest checkout redirect
- Seller KYC and admin operations/deposits return 404 without appropriate session

## Browser smoke

```bash
npm run build
npm run test:e2e
```

## Future

- Extend Playwright with signed-in checkout, seller KYC upload, and partial payout request (seeded users).