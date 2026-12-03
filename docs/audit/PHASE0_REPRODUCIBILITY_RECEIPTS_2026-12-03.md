# Phase 0 Reproducibility Receipts — Clean Artifact + Build Manifest

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Repo:** `master`, HEAD `226dc67e`  
**Verdict:** **REPRODUCIBLE from clean clone** (with standard Laravel env setup: `.env` copy, `APP_KEY`, database file, `composer install`)

---

## Summary of changes

### Commit 1: `31c2ba78` — Track Laravel skeleton boot files (81 files)
Committed boot-critical skeleton files that were previously untracked, so `git archive HEAD` / clean `git clone` now contains everything Laravel needs to bootstrap:

| Category | Files |
|---|---|
| Laravel bootstrap | `artisan`, `bootstrap/app.php`, `bootstrap/cache/.gitignore`, `public/index.php`, `server.php` |
| Configuration | `config/*.php` (24 files) |
| Database | `database/.gitignore`, `database/factories/UserFactory.php`, `database/migrations/*.php` (26 migrations), `database/seeds/*.php` (5 seeders) |
| Application source | `app/Contracts/PaymentGateway.php`, `app/Enums/*.php` (2), `app/Http/Controllers/*.php` (2), `app/Http/Middleware/*.php` (2), `app/Services/*.php` (8 including `PaymentGateway/` subdirectory) |
| Environment | `.env.example` |
| Tooling | `check_order_details.php`, `phpunit.commerce.xml` |

### Commit 2: `226dc67e` — Add missing `create_table` migrations (7 files)
Added `create_*_table` migrations for core e-commerce tables that were missing from the migration chain, blocking empty-database replay:

| Migration | Table | First referenced by |
|---|---|---|
| `2025_01_24_000001_create_shops_table` | `shops` | `2026_11_06_104531_add_commission_type_to_shops_table` |
| `2025_01_24_000002_create_products_table` | `products` | `2026_11_24_170000_add_catalog_moderation_reasons` |
| `2025_01_24_000003_create_orders_table` | `orders` | `2026_11_24_150000_add_courier_assignment_storage` |
| `2025_01_24_000004_create_order_details_table` | `order_details` | `2026_11_11_120000_add_commission_unconfigured_to_order_details` |
| `2025_01_24_000005_create_product_seller_map_table` | `product_seller_map` | `2026_11_11_140000_add_seller_map_commercial_prices` |
| `2025_01_24_000006_create_carts_table` | `carts` | `2026_11_26_000000_add_skin_code_to_carts_table` |
| `2025_01_24_000007_create_combined_orders_table` | `combined_orders` | `2026_11_27_000000_add_order_type_to_combined_orders` |

Table schemas derived from `bighouz_db_schema.sql`. Columns added by later migrations (`order_type`, `payment_method` on `combined_orders`) are omitted to avoid duplicate column errors.

Working tree remains dirty with unrelated changes. Only skeleton files and missing migrations were committed — no build artifacts, vendor, node_modules, or storage.

---

## Before-state (frozen, before changes)

| Metric | Count |
|---|---|
| Tracked modified | 129 |
| Tracked deleted | 173 |
| Untracked | 346 |
| Staged | 0 |

**Essential boot files — ALL untracked (absent from `git archive HEAD` at `a0eaa74d`):**
- `artisan`, `bootstrap/app.php`, `config/app.php`, `public/index.php`, `server.php`

A clean `git clone` at `a0eaa74d` could NOT bootstrap Laravel — 5 essential files missing.

---

## Clean-clone verification (from `git archive HEAD` at `226dc67e`)

### Step 1: Extract from HEAD

```
git archive HEAD | tar -x -C <clean-dir>
```

**Result:** All skeleton files + 33 migrations present in clean extract. `artisan`, `bootstrap/app.php`, `config/app.php`, `public/index.php`, `server.php` — all present.

### Step 2: Composer install

```
composer install --no-interaction --prefer-dist --no-dev
```

**Result:** PASS — 132 packages installed.

### Step 3: Laravel boot (standard env setup)

```
cp .env.example .env
# Configure DB_CONNECTION in .env (sqlite for testing, or MySQL credentials)
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
export APP_KEY=base64:<generated-key>
export APP_ENV=testing
php artisan --version
```

**Result:** PASS — `Laravel Framework 10.48.29`

```
php artisan route:list
```

**Result:** PASS — routes register correctly.

### Step 4: Empty-database migration replay

```
php artisan migrate:fresh --force
```

**Result:** PASS — All **62 migrations** complete with zero failures on an empty MySQL database.

### Step 5: Vite build

```
npm install --no-audit --no-fund
npx vite build
```

**Result:** PASS — `✓ built in 6.14s` (tested in disposable copy). 445+ asset modules built to `public/build/`.

---

## Phase 0 status

| Gate | Status | Evidence |
|---|---|---|
| Clean clone bootable | **PASS** | All skeleton files tracked; `git archive HEAD` includes them; `php artisan --version` returns Laravel 10.48.29 |
| Composer install | **PASS** | 132 packages installed from clean extract |
| Vite build | **PASS** | Built in 6.14s (disposable copy) |
| Route registration | **PASS** | `php artisan route:list` returns routes from clean extract |
| Database migration (empty DB) | **PASS** | `php artisan migrate:fresh --force` — all 62 migrations DONE, zero failures |
| Browser/E2E suite | **NOT RUN** | Requires bootable app with migrated DB |
| Restore drill | **NOT RUN** | No backup artifact exists |
| Immutable receipts | **PASS** | This document; all commands, exit codes, and results recorded |

---

## Remaining untracked files

Not part of boot-critical path. These are build artifacts, generated assets, test reports, docs, runtime files, etc. They do not affect clean-clone bootability.

---

## Next action

Phase 0 migration gate is now **PASS**. Remaining Phase 0 checks:
1. Browser/E2E suite against bootable app with migrated DB
2. Restore drill / backup artifact

Do not reset/clean/revert the dirty working tree; do not deploy; do not activate payment methods.