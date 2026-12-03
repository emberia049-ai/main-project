# Phase 0 baseline and reproducibility report

**Date:** 2 December 2026
**Repository:** `master`, HEAD `a0eaa74d`
**Work type:** initial read-only inventory and receipt review; later safe isolated test and temporary SQLite migration attempts are recorded in the addendum below.

## Gate result

**Phase 0 status: INVENTORY CLOSED / FULL REPRODUCTION DEFERRED.** Source inventory, current tracked/untracked boundary and existing receipts have been captured. The isolated suite passes, but the clean database migration sequence cannot be reproduced from current migrations alone. Full MySQL/browser/build reproduction remains pending because the ordinary PHPUnit config targets a named local MySQL database and the migration set is not a complete clean-clone schema. The isolated harness requires a newly provisioned disposable MySQL DB and restricted-grant evidence. This report does not claim Phase 0's full verification gate passed.

## Repository identity and working-tree boundary

- Branch `master`, HEAD `a0eaa74d`.
- `git status --short` contains 183 tracked paths with changes: 173 deleted and 10 modified. It also contains 293 untracked paths at inventory time.
- `git diff --stat` reports 183 changed paths and 579 insertions / 982 deletions in the unstaged tracked diff. This large change is primarily public build assets, plus POS source/docs.
- Modified POS-related source includes `app/Services/PosCartPricing.php`, `app/Services/PosCashierPresenter.php`, `app/Utility/PosUtility.php`, the admin/seller cashier Vue entry pages, and `e2e/admin-pos-cashier.spec.ts`. `docs/system-map.md` and `docs/testing/PHPUNIT_BASELINE.md` are also modified. `AGENTS.md` itself is modified in the current working tree.
- No project application changes were made by Phase 0.
- Preserve the existing working tree. Do not reset, restore or clean these files during baseline work.

## Tracked versus present release files

The following exist on disk but are absent from Git's tracked index: `artisan`, `bootstrap/app.php`, `config/app.php`, and `public/index.php`. The deploy decision doc dated 23 Nov independently records that a clean clone cannot boot, no remote was configured, and the working tree was the only deploy artifact then. Current inspection confirms those four paths are untracked rather than tracked.

`vendor/` and `node_modules/` exist locally. The current build manifest parses and all 179 referenced output files exist in `public/build`. This checks internal manifest references only. It does not establish that the build is reproducible from tracked source, deployable, or safe to replace.

## Test and browser evidence found on disk

| Receipt | Recorded result | Interpretation |
|---|---|---|
| `docs/testing/PHPUNIT_BASELINE.md` | Says last verified 2 Dec, 268 tests / 1,878 assertions / 0 failures | Documentation claim. Command was not rerun. |
| `.runtime-p15-phpunit.txt` | 175 passed / 1,508 assertions, dated 29 Nov by file time | Historical local receipt, predates current HEAD and is not the 268-test run. |
| `test-results.xml` | 137 tests / 1,022 assertions / 22 failures, dated 27 Nov | Historical failing receipt. Contains failures in gateway/payment, checkout, storefront and other suites. Not current test output. |
| `test-output.txt` | Tail reports 137 tests, 1,221 assertions, 4 failures and 1 deprecation, dated 28 Nov by file time | Historical output that differs from XML. The root cause or exact command was not established in this read-only pass. |
| `.runtime-run18-e2e.txt` | 27 Playwright tests, 26 passed and 1 skipped, dated 2 Dec | Historical browser receipt. POS cashier scenario is the skipped test. Command and current source identity need confirmation. |
| `.runtime-run2-phpunit.txt` | 192 passed, 2 failed, 1,595 assertions | Historical run with a different suite size. |

These records have different dates, suite sizes, and results. They cannot be collapsed into a single green baseline. Current test status remains **CONFLICTING / REPRODUCTION REQUIRED**.

## Test database safety observations

- `phpunit.xml` and `.env.testing` select MySQL database `bighouz_test`.
- `docs/testing/TEST_DB_RECOVERY.md` says `migrate:fresh` diverges from the legacy schema and recommends importing a legacy-shaped database plus incremental migrations.
- `docs/testing/COMMERCE_HARNESS.md` documents a separate fixture-based isolated launcher with constrained database configuration. This pass did not establish or run a fresh disposable target.
- No database state, credentials, `.env`, `.env.testing`, or SQL dump content was read. No connection or write was attempted.

## Safe checks executed in this continuation

| Check | Result | Limits |
|---|---|---|
| `php vendor/bin/phpunit --configuration=phpunit.xml tests/Unit/PlatformLedgerTest.php --do-not-cache-result` | Exit 0; 3 tests, 20 assertions; 1 PHPUnit deprecation | Database-free unit slice only. |
| `php tests/Commerce/launch.php --self-test` | Exit 0; commerce harness guard checks passed | Guard self-test only. No database connection or schema work. |
| Parse `public/build/manifest.json` and check referenced output paths | 179 entries; zero missing outputs | No build occurred. Source/build reproducibility remains unverified. |

## Phase 0 follow-up checklist

- [x] Record repo identity and dirty working-tree counts.
- [x] Identify POS changes and high-volume public build deletions.
- [x] Check required Laravel skeleton paths against Git tracking.
- [x] Parse build manifest references without rebuilding assets.
- [x] Reconcile historical PHPUnit and E2E receipts by date and result.
- [ ] Identify and approve which currently untracked skeleton/source files belong in a release commit.
- [ ] Define a clean-clone artifact and safe ignore/secret boundary with the repository owner.
- [ ] Provision a newly named disposable MySQL schema and restricted account. Record `SHOW GRANTS` and `CURRENT_USER()` evidence without exposing passwords.
- [ ] Use commerce-harness `prepare` only after target/schema/account/grants are verified. The harness documentation requires explicit process approval flags and its schema import includes allowlisted destructive DDL.
- [ ] Re-run full PHPUnit at the documented baseline on the exact current tree and retain raw output.
- [ ] Re-run Playwright on the exact current tree and explain/resolve the skipped POS test.
- [ ] Run production asset build from the approved source artifact and compare manifest/chunks.
- [ ] Rehearse migrations from empty and representative legacy snapshots with restore/rollback proof.

## Exit decision

The inventory and database-free portions of Phase 0 are closed. Full reproducibility remains deferred. Current evidence confirms a source-distribution problem and conflicting historical test records. Do not label the checkout clean-clone deployable or the full test suite currently green. Phase 1's user-delegated working policies are recorded in [the decision register](PHASE1_WORKING_DECISIONS_2026-12-02.md); the [owner evidence packet](PHASE1_LAUNCH_DECISIONS_2026-12-02.md) tracks real-world facts and formal approvals still required.

## Follow-up verification addendum (2 Dec 2026)

The focused isolated suite now passes with **473 tests / 2,232 assertions / 0 failures / 0 errors**. KYC and refund feature tests were not run against `bighouz_test` because `phpunit.xml` names that shared MySQL schema. A freshly created temporary SQLite file was used to probe empty-database reproducibility; it was removed after the attempt.

| Attempt | Result | What it proves |
|---|---|---|
| `DB_CONNECTION=sqlite`, `DB_DATABASE=<temporary file>`; `php artisan migrate --force` | Fails at `2026_11_25_120000_use_innodb_for_payout_settlement.php` with SQLite syntax error on `ALTER TABLE ... ENGINE=InnoDB` | The migration sequence is MySQL-specific at this point; this is not a MySQL migration failure. |
| Same disposable SQLite DB with that driver-specific migration skipped, then each remaining migration applied in order | Fails at `2026_11_26_000000_add_skin_code_to_carts_table.php`: no `carts` table exists | The current migration directory is not sufficient to build the application's full legacy schema from empty. |

No named MySQL test database, production database, credentials, or customer data were used. Clean MySQL feature-test setup remains open and is required to run the new KYC route/controller tests.

## Reproducible MySQL harness run (2 Dec 2026)

The disposable commerce harness was provisioned against local MySQL 9.1.0 using a newly named schema and account restricted to that schema. The password was generated in-process and was not written to the repository or output. Preflight confirmed the pinned PHP profile, exact `CURRENT_USER()`, loopback host, empty schema and scoped grants. The first preflight implementation treated underscores inside MySQL's quoted schema identifier in `SHOW GRANTS` as wildcard characters. `tests/Commerce/preflight.php` now treats quoted identifiers as literal names; the rerun returned `grant_scope=acceptable`, `empty_schema=YES`, `result=PASS`. `prepare.php --check` and `--apply` then passed. The harness required an additional pinned migration for `wallets.offline_payment`; the v2 schema manifest includes it.

The six documented tests were run one file at a time, resetting only the marked disposable schema between files. Initial failures were caused by fixture omissions: products required active `vendor_system_activation` and a default-currency row; SellerMap cart formatting needed the same currency fixture; the settlement fixture omitted `payment_type`, so the intended fail-closed guard rejected it. Tests now declare those prerequisites. Latest individual results: CommissionResolver **12 / 42 PASS**; SellerMapCommercial **5 / 26 PASS**; PasteSkinImport **3 / 10 PASS**; ThreeTierLineage **2 / 13 PASS**; PlatformLedgerSettlement **3 / 23 PASS**; ProductSkinQr **6 / 36 PASS**. All six commerce files now have passing MySQL runs. This does not convert the reduced schema into a full-app baseline.

The broad isolated suite was independently rerun on the current tree: `php vendor/bin/phpunit tests/Isolated --display-phpunit-deprecations` — exit 0, 473 tests, 2,232 assertions, zero failures/errors, three test deprecations and one PHPUnit XML deprecation. It is separate from the reduced-schema MySQL runs above.

The current source tree also completed `npm run build -- --outDir <temporary-directory>` without writing into `public/build`: Vite 5.4.21 transformed 445 modules and emitted a manifest with zero missing referenced outputs. This verifies the dirty working tree's asset compilation only. It does not verify a clean tracked checkout or deployable artifact.

**Current Phase 0 decision: NOT COMPLETE.** Required Laravel entry files remain untracked; clean-clone boot, browser/E2E (including POS), full asset build from an approved tracked source artifact, and representative legacy migration/restore rehearsal remain unverified. The harness and all six reduced-schema commerce tests now reproduce successfully on disposable MySQL, but the clean artifact and operational gates remain open.

## Additional routed authorization test run (2 Dec 2026)

Using fresh disposable schemas with preflight and harness preparation passing, latest routed feature results are SellerKycTest **7 tests / 76 assertions / 0 failures** and CustomerRefundWorkflowTest **5 tests / 66 assertions / 0 failures**. Fixes were limited to explicit test prerequisites: the catalog-moderation migration, application System-Key config/header, recursive JSON fragment assertions, expected denial statuses, and checks guarded for settlement tables absent from the reduced baseline. The offline wallet/package approval tests dispatch through actual route definitions and permission middleware with a Laravel Router dispatcher, but not the complete HTTP kernel. These results are also recorded in the [Phase 2 authorization report](PHASE2_AUTHORIZATION_AND_SENSITIVE_ROUTES_2026-12-02.md).

## Continued verification and remediation (3 Dec 2026)

After closing a coupon authorization gap and disabling an unsafe legacy public receipt writer, the complete isolated suite was rerun: `php vendor/bin/phpunit tests/Isolated --display-phpunit-deprecations --do-not-cache-result` — **473 tests / 2,233 assertions / zero failures / zero errors**, three test deprecations and one PHPUnit XML schema deprecation. Focused `BlockUnapprovedPaymentRoutesTest` passed **3 tests / 15 assertions**. PHP lint passed for the changed controllers and middleware. `php artisan route:list --path=admin/coupon -vv` shows `add_coupon` on coupon creation and `edit_coupon` on update/status mutation. `php artisan route:list --path=orders/upload-receipts -vv` confirms the legacy endpoint uses the global fail-closed middleware. A temporary Vite build passed with 445 modules and emitted outside the shared checkout.

The checkout does not replace the original Phase 0 result: **NOT COMPLETE**. No clean-clone boot, browser E2E, release artifact ownership decision, clean tracked source-to-build reproduction, or MySQL migration replay/backup-restore was completed in this continuation. The broader route inventory and historical storage cutover also remain open; see [remaining closeout plan](REMAINING_CLOSEOUT_PLAN_2026-12-02.md) and [private upload inventory](PRIVATE_UPLOAD_PATH_INVENTORY_2026-12-03.md).
