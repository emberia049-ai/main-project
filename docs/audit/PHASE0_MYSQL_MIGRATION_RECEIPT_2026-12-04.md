# Phase 0 MySQL and clean-build receipt

**Executed:** 4 Dec 2026 (Asia/Karachi)  
**Checkout baseline:** `master`, `a66b78b7d4fdd0b4407b9368093c7071620ae053`; the migration and test changes exercised here are present in this checkout. Documentation changes for this receipt remain uncommitted.  
**Scope:** disposable MySQL migration replay, isolated test suite, clean archived build, and route registration. No production or shared project database was used.

## Results

| Gate | Result | Evidence and limit |
|---|---|---|
| Empty InnoDB migration | PASS | `migrate:fresh --force` applied 56 migrations; second `migrate --force` reported nothing to migrate. `categories`, `products`, `seller_category_preferences`, and `seller_imported_products` are InnoDB. `category_id` and `categories.id` are signed `INT`; expected category/user/product foreign keys exist. |
| Normal MyISAM migration | PASS, engine-limited | Fresh chain completes under the local MyISAM default. Resulting `seller_category_preferences` is MyISAM with no enforced FK; this does not satisfy the InnoDB constraint proof. |
| Existing category preservation | PASS | Synthetic disposable schema had an existing InnoDB `categories` table and one synthetic row; pending migrations preserved the row and added the expected FK. |
| Backup/restore drill | PASS | Synthetic InnoDB source restored into a separate disposable schema. Restore exited 0; restored schema had 51 tables, 56 migration rows, synthetic user/preference rows, and the category FK. Dump SHA-256: `3f8c859ce70af79b26b7ead6eb67d91489de8c85d8574a09e9d29492e420ba1f` (78,084 bytes). This is a fixture drill, not a production backup test. |
| Isolated suite | PASS with deprecations | `php vendor/bin/phpunit tests/Isolated --display-warnings --display-deprecations --display-phpunit-deprecations`: 720 tests, 6,325 assertions, zero failures/errors/warnings/risky tests; 3 PHP deprecations in purchase-history/helper null handling and 1 PHPUnit XML schema deprecation. Executed with a temporary account granted only on the disposable InnoDB test schema. |
| Clean current-revision dependency/build | PASS with warnings | `git archive HEAD` at `a66b78b7d4fdd0b4407b9368093c7071620ae053`; `composer install --no-interaction --prefer-dist --no-scripts` succeeded, then `npm ci` and `npm run build` succeeded. Vite 5.4.21 transformed 445 modules and built `public/build`. Composer reported existing PSR-4 mismatches and abandoned packages. npm reported 4 dependency vulnerabilities (2 moderate, 1 high, 1 critical), deprecated packages, and blocked the esbuild install script; no dependency updates were attempted. Composer scripts were skipped, so script hooks are not verified. |
| Route registration with full local schema reference | PASS, bounded | From that clean current-revision archive, `php artisan route:list --except-vendor --json`: 1,469 routes when connected to a separate disposable schema populated from the ignored, data-free local DDL snapshot (118 tables). This is not proof that the snapshot is current or deployable. |
| Route registration on migration-created empty schema | BLOCKED | Laravel route registration queries missing `business_settings`; the migration chain currently creates 51 tables while 97 table names from the local 118-table schema snapshot are absent. Do not merge/import the old snapshot wholesale without an authoritative, approved baseline and migration strategy. |

## Changes exercised

- Added `2025_01_23_182203_create_categories_table.php` as a guarded baseline for empty databases while preserving an existing table on forward replay.
- Matched `seller_category_preferences.category_id` signedness to the parent key.
- Deferred the seller-imported-product FK until after `products` exists and added it in a follow-up migration.
- Updated two isolated-test fixtures/assertions discovered during the repeated run; these do not change product behavior.

## Exit status

Phase 0 remains **OPEN / PARTIAL**. Empty InnoDB migrations, a synthetic legacy preservation check, a fixture restore, isolated tests, clean asset build, and route listing against the old full schema reference have evidence. The clean migration-created application schema is incomplete, so empty-schema route registration and browser/E2E remain blocked. The local schema snapshot is ignored, dated 19 Oct 2026, and is only a working technical reference. Current deployed schema ownership, a complete authoritative migration baseline, browser smoke/accessibility, production-like restore, staging, and release sign-off remain unverified. The migration rollback methods intentionally preserve shared category/constraint schema; forward repair is the recovery path.

## Reproduction and artifact notes

- MySQL: local 9.1.0; acceptance cases and exact database isolation are in [the Phase 0 acceptance document](PHASE0_MYSQL_MIGRATION_ACCEPTANCE_2026-12-04.md).
- Tests: PHP 8.2.26 and PHPUnit 10.5.53. The shared `bighouz_test` and other existing databases were not used.
- Clean checkout: temporary archive at `a66b78b7d4fdd0b4407b9368093c7071620ae053` under the OS temp directory; build output remained in that disposable temp checkout. Composer lifecycle scripts were deliberately skipped, and the warnings above remain part of the result.
- Tests and migrations ran against the stated HEAD. The clean archive was created from the then-current base revision and overlaid with the same migration changes; its asset build verifies the source bundle but is not a complete clone/build/deploy rehearsal. The receipt itself is not committed and does not represent a production rehearsal.
