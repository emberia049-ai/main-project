# Admin Phase C — POS, addons, and legacy finance (kickoff scope)

**Status:** **Slice 1 done** (Phase 22). Admin Phase B MVP ops screens are on `AdminLayout` (`ADMIN_PHASE_B_SCOPE.md`). Phase C does **not** bulk-migrate Blade CRUD.

## Slice 1 (done)

| Screen | Route | Inertia page |
|--------|-------|--------------|
| All products (list) | `products.all` | `Admin/Legacy/ProductsIndex.vue` |
| All orders (list) | `all_orders.index` | `Admin/Legacy/OrdersIndex.vue` |
| Reports hub | `admin.reports.index` | `Admin/Legacy/ReportsHub.vue` |
| Stock report | `stock_report.index` | `Admin/Legacy/StockReport.vue` |

Create/edit, order show, and other report slices remain Blade.

## First migration candidates (remaining)

| Area | Examples | Approach | Notes |
|------|----------|----------|-------|
| POS admin | POS dashboard, cashier sessions | Thin Inertia shell or shared top chrome only | Out of commerce MVP spine until requested |
| Addon marketplace admin | Installed addons, activation | Retain Blade; link from `AdminInertiaNav` when needed | Conditional routes |
| Legacy seller withdraw | `money_withdraw_requests` Blade | Keep Blade; commission **minimum withdraw** now on Inertia commission settings | Settlement-free config |
| Long-tail CRUD | `admin_sidenav` remainder | Migrate only when a feature slice ships | See `ADMIN_MIGRATION_PHASES.md` Phase D |

## Phase C acceptance (per screen)

1. No new wallet, payout, or fulfillment writers unless the slice explicitly requires them.  
2. Feature test: admin authorized, non-admin blocked.  
3. `ADMIN_NAV_PARITY.md` updated when a link moves from Blade-only to Inertia.

## Out of scope for Phase C

KYC live S3 staging execution (ops gate — `KYC_STAGING_VALIDATION.md`), per-worker Playwright fixture users (`E2E_FIXTURE_ISOLATION.md`), and API v2 removal beyond existing guards.