# Bighouz Rebrand Plan — Active eCommerce Cleanup

**Constraint:** Zero disruption to running Codex/ChatGPT session. Read-only analysis only.

---

## Brand Strategy

| Asset | Decision |
|-------|----------|
| **Primary Brand** | **Bighouz** (marketplace name) |
| **Company/Legal** | NSD SOFT (only in `LICENSE.md`, `composer.json`, footer copyright) |
| **Product** | Bighouz Marketplace |
| **Package** | `nsd-soft/bighouz` (composer.json) |

---

## Files to Remove (Dead Code)

Since **already installed**, these installer/update views are unused:

| File | Action |
|------|--------|
| `resources/views/installation/` (entire folder) | **Delete** — 5 files, all contain Active eCommerce branding |
| `resources/views/update/` (entire folder) | **Delete** — 3 files, all contain Active eCommerce branding |
| Routes: `routes/install.php`, `routes/update.php` | **Delete** — no longer needed |

**Impact:** Zero. These only run during fresh install.

---

## Files to Update (19 → 7 after removals)

### 🔴 Phase 1: Legal/Identity (Do First)

| File | Changes |
|------|---------|
| `LICENSE.md` | Replace with full **Bighouz Proprietary License** (NSD SOFT copyright) |
| `composer.json` | `name: nsd-soft/bighouz`, `description: Bighouz Marketplace Platform`, `license: Proprietary`, `keywords: ["bighouz", "marketplace", "ecommerce"]` |

### 🟠 Phase 2: Admin/Backend

| File | Changes |
|------|---------|
| `resources/views/backend/addons/index.blade.php` | Replace `activeitzone.com` addon marketplace URLs → internal route `admin.addons.marketplace` (to be built) or remove external links |
| `app/Http/Controllers/Auth/LoginController.php` | Lines 461-467: Replace CodeCanyon Flutter app links → internal `/apps` page or remove |

### 🟡 Phase 3: Demo/Login Pages

| File | Changes |
|------|---------|
| `resources/views/frontend/inc/demo_nav.blade.php` | Replace 11 `demo.activeitzone.com` links → local demo routes (`/demo/grocery`, `/demo/electronics`, etc.) or remove demo section |
| `resources/views/frontend/handle_demo_login.blade.php` | Replace 4 external demo logins → local login routes; replace 3 CodeCanyon app links → remove or internal app store |

---

## Routes Cleanup

| Route File | Action |
|------------|--------|
| `routes/install.php` | Delete |
| `routes/update.php` | Delete |
| `RouteServiceProvider` | Remove install/update route loading |

---

## Execution Order (Non-Breaking)

```bash
# 1. Legal identity (safe, no runtime impact)
edit LICENSE.md
edit composer.json
composer dump-autoload

# 2. Remove dead installer code (safe, unused routes)
rm -rf resources/views/installation resources/views/update
rm routes/install.php routes/update.php
# Update RouteServiceProvider.php

# 3. Admin addon page (admin-only, low risk)
edit resources/views/backend/addons/index.blade.php

# 4. Login controller (auth flow, test after)
edit app/Http/Controllers/Auth/LoginController.php

# 5. Demo pages (public-facing, test in browser)
edit resources/views/frontend/inc/demo_nav.blade.php
edit resources/views/frontend/handle_demo_login.blade.php
```

---

## Testing Checklist (After Each Phase)

| Phase | Test |
|-------|------|
| 1 | `composer validate`, `php artisan --version` works |
| 2 | `php artisan route:list` — no install/update routes; admin addons page loads |
| 3 | Login page loads, no CodeCanyon links |
| 4 | Homepage `/` loads, demo nav links work (or section hidden) |

---

## Zero-Disruption Guarantees

- **No database changes** — pure view/config edits
- **No middleware/kernel changes** — only route file deletions
- **No running process affected** — `php artisan serve` continues uninterrupted
- **Rollback:** `git checkout -- <file>` for any single file

---

## Estimated Effort

| Phase | Files | Time |
|-------|-------|------|
| 1. Legal | 2 | 15 min |
| 2. Dead code removal | 8 files + routes | 10 min |
| 3. Admin addon | 1 | 10 min |
| 4. Login controller | 1 | 10 min |
| 5. Demo pages | 2 | 15 min |
| **Total** | **14 files** | **~1 hour** |

---

## Notes

- **NSD SOFT** appears only in: `LICENSE.md` (copyright), `composer.json` (vendor), footer copyright (`© 2026 Bighouz by NSD SOFT`)
- **Bighouz** becomes the sole user-facing brand everywhere else
- Installer removal reduces codebase by ~8 files and eliminates attack surface
- Codex/ChatGPT session continues unchanged — only file edits via tools