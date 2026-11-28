# Admin Inertia chrome — deferred alignment

**Status:** Documented future work (Phase 8 item #4).

The Hallmark admin dashboard (`GET /admin`) and the operational dashboard use the **storefront Inertia shell** (`resources/views/app.php`): shared header, navigation categories, and Vite bundle — not the legacy Blade admin layout (`backend.layouts.app` + `admin_sidenav`).

## Why not in Phase 8

- Legacy admin shell is hundreds of Blade partials and AIZ plugins tied to jQuery/Bootstrap 4.
- Introducing `AdminLayout.vue` with sidenav parity requires routing most admin links through Inertia or iframe-hybrid patterns — outside Phase 8 scope.

## Recommended follow-up

1. Add `resources/js/Layouts/AdminLayout.vue` with sidenav tokens from `admin_styles.blade.php` / Hallmark KPI CSS.
2. Wrap `Admin/Dashboard/Index` and `Admin/Operations/Dashboard` with that layout.
3. Keep deep links to Blade admin screens as full-page navigations until those screens migrate.

Until then, admins use the ops dashboard link and direct named routes for fulfillment, KYC, and payouts.