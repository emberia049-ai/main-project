# Admin Blade → Inertia migration phases

**Context:** Phase 11 shipped MVP ops navigation (`AdminInertiaNav`). The legacy sidenav still owns ~148 links (POS, addons, legacy CRUD).

## Phase A — Done (MVP ops chrome)

- Inertia dashboards (`admin.dashboard`, `admin.operations.dashboard`)
- Deep links for moderation, KYC, brand, fulfillment, finance (`AdminInertiaNavParityTest`)

## Phase B — Marketplace catalog — **Done** (Phase 20)

- Target: high-traffic MVP ops + finance + commission settings on `AdminLayout`
- Deliverable per screen: Inertia page + `AdminInertiaChrome` + preserved route names
- Tests: layout/feature tests per screen; Playwright admin-inertia smokes (`docs/testing/ADMIN_PHASE_B_SCOPE.md`)

## Phase C — Kickoff (Phase 21)

- Scope doc: `docs/testing/ADMIN_PHASE_C_SCOPE.md`
- Rule: no bulk Blade conversion; POS/addons remain isolated or Blade with chrome links only

## Phase C — POS & addons (future)

- Target: POS flows and addon marketplace admin
- Deliverable: isolated Inertia shells or retain Blade with shared top chrome only
- Tests: contract tests against existing business rules; no settlement side effects

## Phase D — Long tail CRUD (future)

- Remaining Blade entries from `admin_sidenav.blade.php`
- Rule: migrate only when a feature slice ships; do not bulk-convert

## Acceptance per phase

1. `AdminInertiaNav` updated with new deep links (if Inertia-owned).  
2. PHPUnit green; Playwright smoke extended when user-visible.  
3. `ADMIN_NAV_PARITY.md` inventory note updated.