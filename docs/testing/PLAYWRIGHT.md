# Playwright browser harness

Phase 7 adds a minimal Playwright runner on top of `CommerceSmokeTest` HTTP smoke.

## Prerequisites

```bash
npm install
npx playwright install chromium
npm run build
```

## Run locally

Starts `php artisan serve` on port 8000 unless `PLAYWRIGHT_SKIP_WEBSERVER=1` (reuse an existing server).

```bash
npm run test:e2e
```

Override base URL:

```bash
PLAYWRIGHT_BASE_URL=http://127.0.0.1:8080 PLAYWRIGHT_SKIP_WEBSERVER=1 npm run test:e2e
```

## Covered flows (smoke)

- Storefront home
- Customer login entry
- Guest checkout redirect
- Seller KYC guard (not public)
- Admin seller payouts guard
- Admin Hallmark dashboard guard

## CI notes

- Install Chromium via `npx playwright install --with-deps chromium`.
- Run `npm run build` before E2E so Inertia pages hydrate.
- Set `CI=1` for retries and GitHub reporter (Playwright default).

## Future work (not Phase 7)

- Signed-in flows with seeded users (checkout, KYC upload, partial payout request).
- `KYC_FILESYSTEM_DISK=s3` production validation (see `docs/testing/KYC_PRODUCTION_DISK.md`).