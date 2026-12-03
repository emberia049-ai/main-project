# Commerce test harness

This harness is a reduced-schema runner for the six existing commerce feature tests. It does not change those tests, production code, vendor code, or application schema rules.

Start tests only through `tests/Commerce/launch.php`. The commerce PHPUnit file rejects a process that did not suppress the MyFatoorah autoload file first. `phpunit.xml` is unchanged and is not the commerce entry.

## Startup sequence

1. `launch.php` loads `tests/Commerce/bootstrap.php` as a library. Composer is not loaded.
2. The launcher reads `vendor/composer/autoload_files.php` and requires file id `25816eff4fe327907d5e058e7312d09b` to be the only mapping to `myfatoorah/library/autoload.php`.
3. It sets that Composer file id as already loaded, then sets `COMMERCE_TEST_MYFATOORAH_SUPPRESSED=1`.
4. It rejects configuration overrides and any argument that carries database input.
5. It rejects `APP_CONFIG_CACHE`, `bootstrap/cache/config.php`, `DB_URL`, `DATABASE_URL`, a database socket, an inherited database setting that disagrees with the commerce inputs, and a database identity outside the rules below. No connection is opened.
6. It forces the test-only runtime values (`APP_ENV=testing`, array cache and session, sync queue, array mail).
7. If this process loaded cURL, it starts again with `php -c tests/Commerce/php-cli.ini`. That file is the only PHP profile the harness selects. It does not edit the WAMP `php.ini`. `COMMERCE_TEST_NETWORK_ISOLATED` is not accepted as evidence. If that profile still exposes `curl_init`, startup stops.
8. Otherwise it loads Composer and starts PHPUnit with `phpunit.commerce.xml`. The XML still has no database name, user, or password. The commerce bootstrap defines `commerce_harness_attach()`. `tests/CreatesApplication.php` calls it after `bootstrap/app.php` returns and before kernel bootstrap when that function exists. A normal test run that never loaded the commerce bootstrap does not define the function, so its application creation stays the same. The function check is not the security boundary; the launcher and bootstrap still reject an unapproved process before PHPUnit starts.

Root `artisan` and `bootstrap/app.php` are unchanged. The migration child does not load `artisan`. It creates the application from `bootstrap/app.php`, calls `commerce_harness_attach()`, then uses the console kernel `handle()` for the one allowlisted migration. A second attach on the same instance does not register the callbacks again. Those callbacks do not cover code that ran before attachment.

## Process inputs

Set these in the process environment. Do not put them in PHP, XML, Markdown, or command arguments.

| Input | Rule |
| --- | --- |
| `COMMERCE_TEST_DB_CONNECTION` | `mysql` |
| `COMMERCE_TEST_DB_HOST` | `127.0.0.1` |
| `COMMERCE_TEST_DB_PORT` | `1`–`65535` |
| `COMMERCE_TEST_DB_DATABASE` | `bighouz_commerce_` plus 6–40 characters from `a-z`, `0-9`, and `_` |
| `COMMERCE_TEST_DB_USERNAME` | 3–32 characters from `A-Z`, `a-z`, `0-9`, and `_`; not `root`, `admin`, or `sa` |
| `COMMERCE_TEST_DB_PASSWORD` | Required and non-empty. Maximum 256 characters. Never printed or compared in output. |

If `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, or `DB_PASSWORD` is already set, it must equal the matching commerce input. `DB_URL`, `DATABASE_URL`, and `DB_SOCKET` must be unset or empty. `COMMERCE_TEST_DB_URL` and `COMMERCE_TEST_DB_SOCKET` must be empty. `APP_CONFIG_CACHE` must be unset.

The harness copies the accepted inputs onto `DB_*` before PHPUnit or schema work. It does not read `.env` or `.env.testing`.

## Schema preparation

`get_current_user()` is the owner of the PHP file, not the database. The harness does not use it and does not treat a username other than `root` as proof of limited grants.

`php tests/Commerce/prepare.php --check` validates the pins and database inputs. It reads the pinned files and does not open a connection.

`php tests/Commerce/prepare.php --apply` is refused while raw cURL is loaded, before any connection. When that gate is clear, a write also requires:

- `COMMERCE_TEST_SCHEMA_ACTION=prepare` or `reset`
- `COMMERCE_TEST_SCHEMA_APPROVED=yes`, which is only an operator confirmation for this process
- for reset, `COMMERCE_TEST_SCHEMA_RESET=yes`
- `COMMERCE_TEST_SCHEMA_FORCE` unset; setting it is rejected

`prepare` requires every base table to be absent. It does not treat matching table names as ownership. After the import and the five pinned migrations succeed, the same PDO connection creates `commerce_harness_marker` and stores one `ready` row: harness id `bighouz-commerce-harness`, manifest version `2`, the `SELECT DATABASE()` name, and the full `CURRENT_USER()` value. Anything else leaves the run failed. Where the connection still accepts a statement, the harness writes that row with state `incomplete` instead. An incomplete row is not success.

`reset` reads that row. It allows the drop only when the harness id, manifest version, database name, and full `user@host` account match, the state is `ready` or `incomplete`, and every base table is inside the allowlist. The same table names without that row are refused. There is no force-reset path.

If a failed import never manages to write the marker, this harness will not drop the schema. Create a new empty database with a new name and run `prepare` there. Leave the unmarked database for a human to drop outside this harness. If the incomplete marker is present and the identity matches, `reset` is the recovery: it drops only the allowlisted tables, imports again, migrates, and writes `ready` only at the end.

Provisioning evidence is still required before either command is approved. A human must record `SHOW GRANTS` for the exact `CURRENT_USER()` account outside this harness. `GRANT USAGE ON *.*` is MySQL's default connection line and is not global access; that line is not a rejection by itself. Effective privileges must stay on the disposable schema: no `ALL PRIVILEGES`, no `GRANT OPTION`, no privilege other than `USAGE` on `*.*`, and no privilege on any other schema. The accepted account text is `username@127.0.0.1` or `username@localhost`. `username@%` is rejected. This batch does not connect and does not query grants.

The schema file is pinned to `bighouz_db_schema.sql` in the project root, byte size `105599`, and the SHA-256 recorded in `tests/Commerce/schema-manifest.php`. The harness rejects the file if that pin changes. It rejects a statement whose SQL starts with `INSERT`, `REPLACE`, `LOAD`, `GRANT`, `REVOKE`, `CALL`, `DELIMITER`, `SOURCE`, or `USE`, and a statement that creates or drops a database, account, view, trigger, procedure, function, event, or server. `DEFINER`, `INTO OUTFILE`, `INTO DUMPFILE`, and `LOAD_FILE(` are rejected anywhere in a statement. Words inside table definitions do not by themselves reject the file.

On reset, every existing base table must already belong to the 118 baseline names, `delivery_earning_operations`, `customer_wallet_deposit_requests`, or `commerce_harness_marker` (121 allowlisted names total). Any other table, view, or unexpected object stops the run before a drop. `prepare` refuses a database that already has a table.

The baseline dump has 118 `CREATE TABLE` statements. `migrations` is one of those 118. The earlier allowlist count of 119 was those 118 names plus `delivery_earning_operations`, which the dump does not create. `migrations` was not a 119th baseline table. A finished harness database allowlist has 120 names: the 118, `delivery_earning_operations`, and `commerce_harness_marker`.

After the import, only these migrations run, in this order, each checked against its pinned SHA-256:

1. `database/migrations/2026_10_27_110000_create_delivery_earning_operations.php`
2. `database/migrations/2026_11_06_104531_add_commission_type_to_shops_table.php`
3. `database/migrations/2026_11_11_120000_add_commission_unconfigured_to_order_details.php`
4. `database/migrations/2026_11_11_140000_add_seller_map_commercial_prices.php`
5. `database/migrations/2026_12_02_100000_add_offline_wallet_request_fields.php`

`database/migrations/2014_10_12_000000_create_users_table.php` is not run. The full migration directory is not run. After a connection, `SELECT DATABASE()` and `SELECT CURRENT_USER()` must match before any drop, import, or migration. Each migration child is `php -c tests/Commerce/php-cli.ini prepare.php --migrate-child`. `PHP_INI_SCAN_DIR` is pinned to the empty `tests/Commerce/ini-scan` directory so an inherited scan path cannot load another ini. The child marks the MyFatoorah file, loads Composer, creates the application from `bootstrap/app.php`, and attaches the harness before the console kernel. It does not load root `artisan` and does not shadow a framework class. The parent writes `ready` only after every child exits 0. A child does not read or write `commerce_harness_marker`. A failed child leaves the parent path able to write `incomplete` on the same connection that started the import.

Without `--apply`, the script exits `2` after the input checks and writes nothing. `--check` and `--apply` cannot be combined.

## Running the six tests

Run one file at a time so a failure does not hide which case left rows behind. The tests share `business_settings` and are not isolated from each other. Reload the approved database before the next file when a run wrote data.

```text
php tests/Commerce/launch.php tests/Feature/CommissionResolverTest.php
php tests/Commerce/launch.php tests/Feature/SellerMapCommercialTest.php
php tests/Commerce/launch.php tests/Feature/PasteSkinImportTest.php
php tests/Commerce/launch.php tests/Feature/ThreeTierLineageTest.php
php tests/Commerce/launch.php tests/Feature/PlatformLedgerSettlementTest.php
php tests/Commerce/launch.php tests/Feature/ProductSkinQrTest.php
```

`tests/Unit/PlatformLedgerTest.php` does not use the database. It is outside this suite.

## Limits

- This is a reduced schema for these tests, not certification of the whole application.
- `product_stocks.variant` is `NOT NULL` and has no default. `products.category_id` is `NOT NULL`. The harness does not change the tests that omit those values. If an insert fails, report that mismatch.
- The candidate schema has no foreign keys on the commerce tables these tests use. The harness does not add any.
- Once attached, the after-`LoadConfiguration` callback validates resolved database config before `RegisterProviders`. HTTP stray-request rejection and the live `CURRENT_USER()` check run after `RegisterProviders` and before provider `boot()`. That second hook does not cover `register()`. Neither callback covers code that ran before `commerce_harness_attach()`.
- `tests/Commerce/php-cli.ini` omits cURL and is not a network sandbox. URL stream wrappers are also installed at approved startup. `preventStrayRequests()` runs only from the attached before-boot hook. The profile itself does not load the cURL extension.
- Starting `vendor/phpunit/phpunit/phpunit` directly can still execute the MyFatoorah autoload file before `bootstrap.php` rejects the run.
- `QUEUE_CONNECTION=sync` runs jobs inside the request. It does not prove a queue worker.
- `config/database.php` still defines `sqlite`, `pgsql`, and `sqlsrv`. Retargeting those connections is in the after-`LoadConfiguration` callback.
- Laravel still loads `.env` for values that are not already set in the process. The harness sets the database and mail inputs before boot so those are not replaced. It does not read, print, or modify `.env`.
- A present `bootstrap/cache/config.php` is refused and is not deleted.
- `*.sql` remains ignored. The pin does not make the schema dump a committed artifact.
- The schema file contains `DROP TABLE IF EXISTS`. Reset can drop every allowlisted table in the approved database. It has no path to another database name.
- Migration failure output is discarded after password redaction rather than printed. The reported path and exit code identify which pinned migration failed. A failed migration can leave the approved database partly loaded; reset is a separate approved run.
- In-process HTTP from the existing tests still exercises the application. Settlement is not given a fake HTTP result.
