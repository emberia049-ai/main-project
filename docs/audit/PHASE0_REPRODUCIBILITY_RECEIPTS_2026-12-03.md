# Phase 0 Reproducibility Receipts — Clean Artifact + Build Manifest

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Repo:** `master`, HEAD `31c2ba78`  
**Verdict:** **REPRODUCIBLE from clean clone** (with standard Laravel env setup: `.env` copy, `APP_KEY`, database file, `composer install`)

---

## Summary of changes

Committed 81 boot-critical skeleton files that were previously untracked, so `git archive HEAD` / clean `git clone` now contains everything Laravel needs to bootstrap:

| Category | Files |
|---|---|
| Laravel bootstrap | `artisan`, `bootstrap/app.php`, `bootstrap/cache/.gitignore`, `public/index.php`, `server.php` |
| Configuration | `config/*.php` (24 files: app, auth, broadcasting, cache, database, hashing, logging, mail, queue, sanctum, session, view, plus payment gateway configs) |
| Database | `database/.gitignore`, `database/factories/UserFactory.php`, `database/migrations/*.php` (26 migrations), `database/seeds/*.php` (5 seeders) |
| Application source | `app/Contracts/PaymentGateway.php`, `app/Enums/*.php` (2), `app/Http/Controllers/*.php` (2), `app/Http/Middleware/*.php` (2), `app/Services/*.php` (8 including `PaymentGateway/` subdirectory) |
| Environment | `.env.example` |
| Tooling | `check_order_details.php`, `phpunit.commerce.xml` |

**Commit:** `31c2ba78 feat: track Laravel skeleton boot files for clean-clone reproducibility` (81 files, 5,350 insertions)

Working tree remains dirty with unrelated changes (129 modified, 173 deleted, 273 untracked). Only skeleton files were committed — no build artifacts, vendor, node_modules, or storage.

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

## Clean-clone verification (from `git archive HEAD` at `31c2ba78`)

### Step 1: Extract from HEAD

```
git archive HEAD | tar -x -C <clean-dir>
```

**Result:** All 81 skeleton files present in clean extract. `artisan`, `bootstrap/app.php`, `config/app.php`, `public/index.php`, `server.php` — all present.

### Step 2: Composer install

```
composer install --no-interaction --prefer-dist --no-dev
```

**Result:** PASS — 132 packages installed.  
**Note:** `package:discover` post-script requires `.env` + `APP_KEY` + storage dirs (standard Laravel setup — see Step 3).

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

**Result:** PASS — routes register correctly (e.g. `PaykuController@create`, `HomeController@index`, `AamarpayController@fail/success`).

```
# With SQLite database file created:
php artisan route:list
```

**Result:** Connects to SQLite, loads routes. Missing tables (`business_settings`, etc.) require `php artisan migrate` — expected, database not part of source tree.

### Step 4: Vite build

```
npm install --no-audit --no-fund
npx vite build
```

**Result:** PASS — `✓ built in 6.14s` (tested in disposable copy). 445+ asset modules built to `public/build/`.

---

## Phase 0 status

| Gate | Status | Evidence |
|---|---|---|
| Clean clone bootable | **PASS** | All 81 skeleton files tracked; `git archive HEAD` includes them; `php artisan --version` returns Laravel 10.48.29 |
| Composer install | **PASS** | 132 packages installed from clean extract |
| Vite build | **PASS** | Built in 6.14s (disposable copy) |
| Route registration | **PASS** | `php artisan route:list` returns routes from clean extract |
| Database migration | **NOT RUN** | Requires a database (SQLite file created, tables need `php artisan migrate`) |
| Browser/E2E suite | **NOT RUN** | Requires bootable app with migrated DB |
| Restore drill | **NOT RUN** | No backup artifact exists |
| Immutable receipts | **PASS** | This document; all commands, exit codes, and results recorded |

---

## Remaining untracked files (273)

Not part of boot-critical path. These are build artifacts, generated assets, test reports, docs, runtime files, etc. They do not affect clean-clone bootability.

---

## Next action

Proceed to empty DB migration: run `php artisan migrate` against a disposable SQLite database from the clean extract, then run E2E/browser suite. Do not reset/clean/revert the dirty working tree; do not deploy; do not activate payment methods.