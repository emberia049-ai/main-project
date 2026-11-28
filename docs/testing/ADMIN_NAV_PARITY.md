# Admin Inertia nav vs legacy Blade sidenav

## Scope

- **Legacy:** `resources/views/backend/inc/admin_sidenav.blade.php` (~148 `route()` links across POS, addons, catalog CRUD, and unmigrated surfaces).
- **Inertia chrome:** `AdminInertiaNav` feeds `AdminLayout.vue` for migrated dashboards and deep-links into Blade where pages are not yet Inertia.

## Phase 11 parity target

Inertia navigation now includes **all commerce MVP admin surfaces**:

- Command / operational dashboards  
- Seller + product moderation, KYC, brand partner activity, brand inquiries  
- Fulfillment, payouts (seller/courier), COD remittance, refunds, deposit requests  
- Commission settings + legacy all-orders index  

PHPUnit `AdminInertiaNavParityTest` asserts each registered href returns **&lt; 500** for an admin session.

## Not in this slice (future phased migration)

Full Blade mega-menu parity (POS, addon marketplace, legacy CRUD) remains a **multi-phase** program. New admin work should:

1. Add the route to `AdminInertiaNav` when the screen is part of the commerce ops surface.  
2. Migrate the page to Inertia + `AdminLayout` when the UX is owned by the MVP stack.  
3. Extend `AdminInertiaNavParityTest` if new hrefs are added.

See `docs/testing/COMMERCE_FUTURE_WORK.md` §1 and phased plan in `docs/testing/ADMIN_MIGRATION_PHASES.md`.