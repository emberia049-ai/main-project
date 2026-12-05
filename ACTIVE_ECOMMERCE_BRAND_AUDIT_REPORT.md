# Active eCommerce CMS Brand Audit Report

**Project:** Bighouz / NSD SOFT eCommerce
**Date:** 2026-12-05
**Purpose:** Identify all remaining references to "Active eCommerce CMS" / "ActiveITZone" that need replacement for full IP independence under NSD SOFT license.

---

## Executive Summary

The codebase has been **substantially rebranded** to "Bighouz" / "NSD SOFT eCommerce". However, **19 files** still contain hardcoded references to the original "Active eCommerce CMS" brand, "ActiveITZone" domain, and CodeCanyon marketplace links. These must be replaced before claiming full IP independence.

---

## Findings by Category

### 1. Installation & Update Views (4 files, 6 occurrences)

| File | Line | Current Text | Action |
|------|------|--------------|--------|
| `resources/views/installation/step5.blade.php` | 33 | "Active eCommerce CMS Settings" | → "Bighouz Setup" |
| `resources/views/update/step0.blade.php` | 33 | "Active eCommerce CMS Update Process" | → "Bighouz Update Process" |
| `resources/views/installation/common.blade.php` | 21, 27, 44 | Links to `activeitzone.com` | → `nsdsoft.com` / `bighouz.com` |
| `resources/views/update/common.blade.php` | 21, 27, 44 | Links to `activeitzone.com` | → `nsdsoft.com` / `bighouz.com` |

### 2. Addon Management (1 file, 3 occurrences)

| File | Line | Current Text | Action |
|------|------|--------------|--------|
| `resources/views/backend/addons/index.blade.php` | 14, 19, 110 | `activeitzone.com/activation/addon`, `activeitzone.com/addons/public/addons` | Replace with internal addon registry or NSD SOFT marketplace |

### 3. Demo/Login Screens (2 files, 22 occurrences)

| File | Lines | Current References | Action |
|------|-------|-------------------|--------|
| `resources/views/frontend/inc/demo_nav.blade.php` | 57-138 | 11 demo links to `demo.activeitzone.com/ecommerce-*` | Replace with local demo routes or NSD SOFT demo URLs |
| `resources/views/frontend/handle_demo_login.blade.php` | 75-90 | 4 demo login links + 3 CodeCanyon mobile app links + portfolio link | Replace with local auth routes; remove CodeCanyon references |

### 4. Authentication Controller (1 file, 5 occurrences)

| File | Lines | Current References | Action |
|------|-------|-------------------|--------|
| `app/Http/Controllers/Auth/LoginController.php` | 461-467 | CodeCanyon links for Flutter apps + "NSD SOFT eCommerce" label | Keep NSD SOFT label; replace CodeCanyon URLs with internal app store links |

### 5. Frontend Footers (3 files, 3 occurrences) — **Already Branded Correctly**

| File | Line | Current Text | Status |
|------|------|--------------|--------|
| `resources/views/frontend/inc/customer_footer.blade.php` | 107 | "©2026 Bighouz by NSD SOFT. All Rights Reserved." | ✅ Correct |
| `resources/views/frontend/inc/seller_footer.blade.php` | 102 | "©2026 Bighouz by NSD SOFT. All Rights Reserved." | ✅ Correct |
| `resources/views/frontend/inc/demo_nav.blade.php` | 52 | "NSD SOFT eCommerce Main Demo" | ✅ Correct |

### 6. License File (1 file) — **Incomplete**

| File | Issue | Action |
|------|-------|--------|
| `LICENSE.md` | Only contains "Copyright (C) 2018" — incomplete | Replace with full NSD SOFT proprietary license text |

### 7. Composer.json (1 file) — **Generic Laravel**

| Field | Current Value | Action |
|-------|---------------|--------|
| `name` | `laravel/laravel` | → `nsd-soft/bighouz` |
| `description` | "The Laravel Framework." | → "Bighouz Marketplace Platform by NSD SOFT" |
| `license` | "MIT" | → "Proprietary (NSD SOFT License)" |
| `keywords` | ["framework", "laravel"] | → ["marketplace", "ecommerce", "bighouz", "nsd-soft"] |

---

## Files Requiring Changes (Priority Order)

### 🔴 Critical (Public-facing, legal exposure)
1. `LICENSE.md` — Complete rewrite with NSD SOFT proprietary license
2. `composer.json` — Update package identity and license
3. `resources/views/installation/common.blade.php` — Remove activeitzone.com links
4. `resources/views/update/common.blade.php` — Remove activeitzone.com links
5. `resources/views/installation/step5.blade.php` — Rebrand title
6. `resources/views/update/step0.blade.php` — Rebrand title

### 🟠 High (Admin/Backend exposure)
7. `resources/views/backend/addons/index.blade.php` — Replace addon marketplace URLs
8. `app/Http/Controllers/Auth/LoginController.php` — Replace CodeCanyon mobile app links

### 🟡 Medium (Demo/Marketing pages)
9. `resources/views/frontend/inc/demo_nav.blade.php` — Replace demo URLs
10. `resources/views/frontend/handle_demo_login.blade.php` — Replace demo URLs and CodeCanyon links

---

## Replacement Mapping

| Old Value | New Value |
|-----------|-----------|
| `Active eCommerce CMS` | `Bighouz` or `Bighouz Marketplace` |
| `ActiveITZone` | `NSD SOFT` |
| `activeitzone.com` | `nsdsoft.com` or `bighouz.com` |
| `demo.activeitzone.com` | `demo.bighouz.com` or local demo routes |
| `codecanyon.net/item/active-ecommerce-*` | Internal app store links or remove |
| `codecanyon.net/user/activeitzone/portfolio` | `nsdsoft.com/marketplace` or remove |
| `MIT` (license) | `Proprietary (NSD SOFT License)` |
| `laravel/laravel` (package name) | `nsd-soft/bighouz` |

---

## Legal/IP Risk Assessment

| Risk | Current State | Mitigation |
|------|---------------|------------|
| **Copyright notice** | Incomplete (only "Copyright (C) 2018") | Add full NSD SOFT copyright with year range |
| **License declaration** | MIT in composer.json | Change to proprietary; add LICENSE.md |
| **Third-party branding** | ActiveITZone/CodeCanyon in 19 files | Full rebrand per mapping above |
| **Addon marketplace** | Points to activeitzone.com | Build internal registry or partner marketplace |
| **Mobile app references** | CodeCanyon Flutter apps | Replace with NSD SOFT branded apps or remove |

---

## Recommended Action Plan

1. **Phase 1 (Immediate):** Update `LICENSE.md`, `composer.json`, installation/update views
2. **Phase 2 (Before production):** Update admin addon page, login controller mobile app links
3. **Phase 3 (Polish):** Update demo navigation, handle_demo_login page
4. **Phase 4 (Legal):** Final legal review of LICENSE.md terms

---

## Notes

- **No changes made** — this is an audit report only
- The core application logic, models, controllers, and Inertia/Vue frontend are **already fully rebranded** to Bighouz/NSD SOFT
- Database seeders, migrations, and business logic contain **no Active eCommerce references**
- The "NSD SOFT" branding is already present in footers, demo nav, and login controller
- **Total effort estimate:** 2-4 hours for complete replacement across 19 files