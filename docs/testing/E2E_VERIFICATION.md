# E2E verification ledger (Playwright)

**Purpose:** Phase 10 acceptance checklist for `npm run test:e2e` on a machine with MySQL + app DB available.

## Prerequisites

1. MySQL/MariaDB running (local WAMP: start `wampmysqld64` as administrator).
2. `.env` database matches an migrated app DB (`bighouz` or your local name).
3. `npm install`, `npx playwright install chromium`, `npm run build`.
4. No stale `public/hot` (Playwright config deletes it; stop `npm run dev` if unsure).

## Expected suite size

| Spec | Tests |
|------|------:|
| `e2e/commerce-smoke.spec.ts` (guest) | 6 |
| `e2e/admin-inertia.spec.ts` (admin signed-in) | 17 |
| `e2e/signed-in-commerce.spec.ts` (`COMMERCE_E2E_FIXTURES=1`) | 2 |
| `e2e/signed-in-customer-checkout.spec.ts` (`COMMERCE_E2E_FIXTURES=1`) | 1 |
| **Total** | **26** |

(Historical Phase 8 target was **8/8** before the admin layout spec was added.)

## Run

```bash
npm run test:e2e
```

`package.json` runs `commerce:e2e-prepare` first (requires DB). Admin test uses `admin@bighouz.com` / `123456` (`LoginSubmissionTest`). Seller signed-in flows use `e2e-seller@bighouz.test` / `E2eSeller!2026`.

## Verification log

| Date | PHPUnit | Playwright | Notes |
|------|---------|------------|-------|
| 2026-11-28 (Phase 8) | 163 / 1422, 0 fail | 8 / 8 pass | KYC `storage_disk` migration fix applied |
| 2026-11-28 (Phase 10) | 166 / 1450, 0 fail | **9 / 9 pass** (~30s) | Guest checkout smoke asserts `/login` redirect |
| 2026-11-28 (Phase 11) | 170 / 1480, 0 fail | **10 / 10 pass** (~56s) | Customer checkout E2E + admin nav parity |
| 2026-11-28 (Phase 12) | 170 / 1483, 0 fail | **10 / 10 pass** (~1m) | `signed-in` Playwright project; checkout primary button + unpaid assert |
| 2026-11-28 (Phase 14) | 173 / 1500, 0 fail | **11 / 11 pass** (~1m) | Moderation on `AdminLayout`; KYC staging preflight script |
| 2026-11-29 (Phase 15) | 175 / 1508, 0 fail | **12 / 12 pass** (~1.2m) | Seller KYC index on `AdminLayout`; KYC readiness + per-worker doc |
| 2026-11-29 (Phase 16) | 176 / 1513, 0 fail | **13 / 13 pass** (~58s) | Seller payouts on `AdminLayout`; KYC staging sign-off table |
| 2026-11-29 (Phase 17) | 177 / 1518, 0 fail | **14 / 14 pass** (~1m) | Courier payouts on `AdminLayout`; fulfillment deferred in scope |
| 2026-11-29 (Phase 18) | 178 / 1523, 0 fail | **15 / 15 pass** (~1.1m) | Order fulfillment on `AdminLayout`; route cache + fresh `artisan serve` on :8000 |
| 2026-11-29 (Phase 19) | 181 / 1538, 0 fail | **18 / 18 pass** (~49s) | COD remittances, refunds, deposits on `AdminLayout`; route cache + MySQL on :3306 |
| 2026-11-29 (Phase 20) | 182 / 1543, 0 fail | **19 / 19 pass** (~1.3m) | Commission settings on `AdminLayout`; route cache + fresh serve on :8000 |
| 2026-11-30 (Run 1 — Phase 21 + 22) | 187 / 1564, 0 fail | **22 / 22 pass** (~1.1m) | Dashboard testid; legacy products/orders/reports on `AdminLayout`; route cache + MySQL on :3306 |
| 2026-11-30 (Run 2 — Phase 23 + 24) | 194 / 1597, 0 fail | **25 / 25 pass** (~4.5m) | Settings hub, general/addons, brand partners on `AdminLayout`; legacy mega-menu + POS shells; route cache + MySQL on :3306 |
| 2026-11-30 (Run 3 — Phase 25 + 26) | 200 / 1612, 0 fail | **25 / 25 pass** (~3.7m) | KYC staging preflight + per-worker E2E fixtures; `signed-in` after `guest`; `COMMERCE_E2E_WORKERS=2`; route cache + MySQL on :3306; stopped stale :8000 |
| 2026-11-30 (Run 4 — backlog + polish) | 203 / 1620, 0 fail | **26 / 26 pass** (~3.6m) | `Admin/Addons/Create` Inertia + admin addon install smoke; route cache + MySQL on :3306 |
| 2026-11-30 (Run 5 — E2E ops + settings polish) | 205 / 1628, 0 fail | **26 / 26 pass** (~3.1m) | `scripts/e2e-verify.ps1` (MySQL, stale :8000, route cache); settings hub polish |

## Failure triage

| Symptom | Likely cause |
|---------|----------------|
| `commerce:e2e-prepare` SQL error | MySQL down or wrong `.env` |
| Stale Vite / blank login | `public/hot` present or missing `npm run build` |
| Admin login strict mode | Use `getByRole('button', { name: 'Login' })` (see `e2e/helpers/admin-auth.ts`) |
| KYC upload 500 | Run migrations / `SellerKycWorkflow::ensureTable()` on app DB |
| Admin `/admin/login` 404 or missing `#app` | Stale `php artisan serve` on :8000 — stop listener, `route:cache`, re-run E2E |