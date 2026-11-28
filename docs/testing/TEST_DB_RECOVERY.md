# Test database recovery (`bighouz_test`)

## Why bare `migrate:fresh` is insufficient

This application ships a **legacy MySQL dump** (`users.id` and `wallets.id` are `INT`, not `BIGINT`). A from-scratch `php artisan migrate:fresh --env=testing` runs Laravel’s stock `2014_10_12_000000_create_users_table` migration and diverges from production-shaped data (missing seed rows, incompatible FK targets for newer tables such as `settlement_entries`).

**Acceptance for local PHPUnit:** a database that matches the imported legacy schema **plus** applied `2025_*` / `2026_*` migrations.

## Recommended bootstrap (WAMP / local)

1. Recreate the database:
   ```sql
   DROP DATABASE IF EXISTS bighouz_test;
   CREATE DATABASE bighouz_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Import the full dump (schema + data):
   ```bash
   mysql -u root bighouz_test < database/bighouz_db_full.sql
   ```
   (Use the path under `database/` or your team’s canonical dump location.)
3. Run incremental migrations only:
   ```bash
   php artisan migrate --env=testing --force
   ```
   Ignore “table already exists” errors for migrations that duplicate legacy tables (`addons`, `wallets`, etc.); mark those batches in the `migrations` table if they block reruns.

4. Clear caches before a suite:
   ```bash
   php artisan optimize:clear --env=testing
   ```

## `settlement_entries`

Migration `2026_11_25_110000_create_settlement_entries` stores `user_id` / `wallet_id` as `unsignedBigInteger` **without** database foreign keys so both legacy `INT` and greenfield `BIGINT` user/wallet IDs work. Indexes enforce lookup performance only.

## After a broken `RefreshDatabase` run

If tests were run with `RefreshDatabase` against an empty or half-migrated DB:

1. Drop and recreate `bighouz_test` as above.
2. Re-import `bighouz_db_full.sql`.
3. Run `php artisan migrate --env=testing --force`.
4. Full suite:
   ```bash
   php -d memory_limit=512M vendor/bin/phpunit --do-not-cache-result
   ```

## `migrate:fresh` status

`migrate:fresh --env=testing` is **not** the supported local workflow until a single migration path replaces the legacy dump. Use import + incremental migrate instead.