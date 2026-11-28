# Commerce future work (post–Phase 9)

Items below remain **out of MVP scope** unless a dedicated phase ships them with full lifecycle (code + tests + docs).

## 1. Legacy admin Blade mega-menu / POS / addons

**Gap:** `AdminLayout.vue` covers MVP admin Inertia pages with deep links into Blade. The full `admin_sidenav` (POS, addons, hundreds of CRUD routes) is unchanged.

**Recommendation:** Migrate one admin domain at a time to Inertia; keep full-page Blade navigation until each slice ships. See `docs/testing/ADMIN_INERTIA_CHROME.md`.

**Acceptance for a future phase:** Shared admin layout on migrated pages; PHPUnit + Playwright for each slice; no regression to MVP payout/KYC/fulfillment routes.

## 2. KYC private disk — production S3

**Status:** Env-flip only; ops-owned hardening.

**Reference:** `docs/testing/KYC_PRODUCTION_DISK.md` — set `KYC_FILESYSTEM_DISK`, validate `SellerKycTest` on staging, bucket policy / lifecycle / CDN block.

## 3. Signed-in customer checkout (browser)

**Gap:** Guest checkout redirect is in `commerce-smoke.spec.ts`. No Playwright flow places an order as a logged-in customer.

**Recommendation:** Fixture customer + approved SKU + `commerce:e2e-prepare` extension (or dedicated command); assert order history row and unpaid COD state; reuse `CustomerCheckout` HTTP tests as contract.

**Risks:** Flaky stock/SKIN data; parallel workers vs single fixture user — prefer idempotent marker orders like payout E2E.

## 4. API v2 retirement

**Status:** Plan + Phase B guards done. Full removal is a multi-release program (`docs/api-v2-deprecation-plan.md`).