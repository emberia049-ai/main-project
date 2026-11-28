# Commerce future work (post–Phase 9)

Items below remain **out of MVP scope** unless a dedicated phase ships them with full lifecycle (code + tests + docs).

## 1. Legacy admin Blade mega-menu / POS / addons

**Gap:** `AdminLayout.vue` covers MVP admin Inertia pages with deep links into Blade. The full `admin_sidenav` (POS, addons, hundreds of CRUD routes) is unchanged.

**Recommendation:** Phase B kickoff: `docs/testing/ADMIN_PHASE_B_SCOPE.md`. Phased program: `ADMIN_MIGRATION_PHASES.md`. Chrome: `ADMIN_INERTIA_CHROME.md`.

**Acceptance for a future phase:** Shared admin layout on migrated pages; PHPUnit + Playwright for each slice; no regression to MVP payout/KYC/fulfillment routes.

## 2. KYC private disk — production S3

**Status:** App path tested (`SellerKycS3DiskTest`). Staging checklist: `docs/testing/KYC_STAGING_VALIDATION.md`. Production flip: `docs/testing/KYC_PRODUCTION_DISK.md`.

## 3. Signed-in customer checkout (browser)

**Status:** Implemented in Phase 11 — `e2e/signed-in-customer-checkout.spec.ts` with `CommerceE2eFixtureService` checkout listing/cart hygiene.

## 4. API v2 retirement

**Status:** Plan + Phase B guards done. Full removal is a multi-release program (`docs/api-v2-deprecation-plan.md`).