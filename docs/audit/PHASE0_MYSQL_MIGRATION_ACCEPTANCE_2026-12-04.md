# Phase 0 MySQL Migration Acceptance Cases

**Date:** 4 Dec 2026 (Asia/Karachi)  
**Scope:** Empty-database migration reproducibility on the current source, with MySQL/InnoDB constraints enabled.  
**Plan mapping:** Phase 0, “Establish trusted baseline.” No business-policy decision or production mutation is authorized by these cases.

## Before-state evidence

- Current checkout: `master`, `0e562ba87c7d9a4c5dd62b1d11b59be756f9f4e5`.
- Existing Phase 0 receipt reports a successful 62-migration run, while the Phase 3 closeout records an InnoDB failure at `seller_category_preferences` because `categories` was absent.
- The local MySQL 9.1 server reports `@@default_storage_engine=MyISAM`; a fresh migration there passed, but the table engine inspection showed `seller_category_preferences` as MyISAM, so that run did not exercise its declared foreign keys.
- Replaying the same migration chain with the session default set to InnoDB failed at `2025_01_23_182204_create_seller_category_preferences_table`: `Failed to open the referenced table 'categories'`.
- The ignored local schema-only snapshot `bighouz_db_schema.sql` contains 118 `CREATE TABLE` statements and no `INSERT`/`REPLACE` statements. Its `categories.id` is signed `INT`; treat this dated local reference as a working technical basis, not confirmation of current deployed schema.

## Acceptance cases

| ID | Setup / action | Required result |
|---|---|---|
| P0-MIG-01 | Empty disposable MySQL 9.1 schema; set session default engine to InnoDB; run `migrate:fresh --force` at the recorded tree identity. | All current migrations complete. `categories` exists before its dependent table; `seller_category_preferences.category_id` is signed `INT` compatible with `categories.id`; the category and seller-imported-product foreign keys exist and are enforced. No application or unrelated database is touched. |
| P0-MIG-02 | Run `migrate --force` a second time against the same disposable schema. | No migrations run; schema and applied migration count remain unchanged. |
| P0-MIG-03 | Repeat empty migration with the server’s normal MyISAM session default. | Migration chain remains compatible with the existing local default; resulting engine differences are recorded and not represented as InnoDB proof. |
| P0-MIG-04 | Disposable legacy-shaped schema has an existing `categories` table before pending migrations are applied. | The category migration preserves the existing table and rows; no table replacement or data deletion occurs. |

The categories and seller-imported-product constraint migrations are intentionally non-destructive on rollback. The category migration may have either created the empty-database baseline or encountered a pre-existing legacy table; the constraint migration may encounter a pre-existing foreign key. Their `down()` methods cannot safely distinguish these cases, so rollback retains shared schema. Forward repair is the recovery path.

## Exit boundary

These cases verify migration replay only. They do not prove that every legacy application table is represented in the migration chain, that all routes operate on an empty database, or that a deployment migration is safe for production data. Existing app data, production databases and provider credentials are out of scope. Backup/restore, browser/E2E and staging remain separate Phase 0/release gates.
