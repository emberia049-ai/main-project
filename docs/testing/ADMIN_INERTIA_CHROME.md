# Admin Inertia chrome — deferred alignment

**Status:** Implemented (Phase 9).

`resources/js/Layouts/AdminLayout.vue` provides navy sidenav + topbar chrome aligned with `backend/inc/admin_styles.blade.php` tokens. `AdminInertiaChrome` shares MVP navigation (dashboard, ops, moderation, finance, commission) with full-page links into legacy Blade admin screens.

**Wrapped pages:** `Admin/Dashboard/Index`, `Admin/Operations/Dashboard`.

**Tests:** `AdminInertiaLayoutTest`, Playwright `e2e/admin-inertia.spec.ts`.

## Remaining gap

Full legacy sidenav parity (POS, addons, nested menus) stays in Blade until those screens migrate to Inertia; MVP admin slices deep-link out of the layout.