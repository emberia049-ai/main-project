# Playwright browser harness

Phase 7 adds a minimal Playwright runner on top of `CommerceSmokeTest` HTTP smoke.

**Expected pass count:** 26 tests (6 guest + 17 admin + 2 seller signed-in + 1 customer checkout). See `docs/testing/E2E_VERIFICATION.md` for the verification ledger and MySQL prerequisites.

**Windows helper:** `powershell -File scripts/e2e-verify.ps1` (MySQL check, stop stale `:8000`, `route:clear` + `route:cache`, then `npm run test:e2e`).

**Fixture isolation:** Signed-in specs run in the `signed-in` Playwright project (`fullyParallel: true`; workers = `COMMERCE_E2E_WORKERS`, default **2**). Web server runs `commerce:e2e-prepare --workers=N` before serve. See `docs/testing/E2E_FIXTURE_ISOLATION.md`.

## Prerequisites

```bash
npm install
npx playwright install chromium
npm run build
```

Stop `npm run dev` before E2E, or rely on Playwright config deleting `public/hot` so the app uses `public/build` (not the Vite dev server).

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

**Guest (`e2e/commerce-smoke.spec.ts`)**

- Storefront home
- Customer login entry
- Guest checkout redirect
- Seller KYC guard (not public)
- Admin seller payouts guard
- Admin Hallmark dashboard guard

**Admin signed-in (`e2e/admin-inertia.spec.ts`)**

- Admin login (`admin@bighouz.com` / `123456` per `LoginSubmissionTest`) → Hallmark dashboard shows `bh-admin-workspace` chrome

**Signed-in (`e2e/signed-in-commerce.spec.ts`, requires `COMMERCE_E2E_FIXTURES=1`)**

- Seller login → KYC PDF upload → pending review
- Seller login → partial payout request (`15.50`)

Fixture user (created by `php artisan commerce:e2e-prepare`):

| Field | Value |
|-------|--------|
| Email | `e2e-seller@bighouz.test` |
| Password | `E2eSeller!2026` |

## CI notes

- Install Chromium via `npx playwright install --with-deps chromium`.
- Run `npm run build` before E2E so Inertia pages hydrate.
- Set `CI=1` for retries and GitHub reporter (Playwright default).

## Future work

- Signed-in customer checkout in the browser.
- `KYC_FILESYSTEM_DISK=s3` production validation (see `docs/testing/KYC_PRODUCTION_DISK.md`).