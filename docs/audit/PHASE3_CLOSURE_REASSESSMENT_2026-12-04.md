# Phase 3 closure reassessment

**Date:** 4 Dec 2026 (Asia/Karachi)
**Outcome:** **NOT CLOSED.** Concrete new evidence was produced for two of the five requested items; the rest are gated by a non-reproducible test fixture baseline and by owner decisions. This document is a dated status snapshot, not a completion certificate.

Requested scope in this pass: broad route audit (248 `NOT_RUN`), MySQL/InnoDB concurrency, mixed-seller combined payment, routed checkout/payment, refund/earning reconciliation.

## Environment

- PHP 8.2.26, PHPUnit 10.5.53, Laravel 10.
- Local MySQL `wampmysqld64` **running**, server **9.1.0**, `performance_schema.data_locks` present, default engine MyISAM.
- `phpunit.xml` targets `bighouz_test` (148 tables, legacy baseline schema).
- Fresh empty database `bighouz_phase3_20261204` created for migration rehearsal; dropped fixture DB/user are removed after each concurrency run.

## Evidence delivered

### E1. Fresh-empty-database migration baseline — PASS

- Command: `DB_DATABASE=bighouz_phase3_20261204 php artisan migrate --force`
- Result: **59 migrations DONE, zero failures**, including the previously-failing `2025_01_23_182204_create_seller_category_preferences_table`. The blocker was the missing `2025_01_23_182203_create_categories_table` migration, which is now present (untracked new file).
- Repeatability: second `migrate --force` reports **"Nothing to migrate."**
- This narrows the Phase 0 “empty MySQL migration replay fails on a missing `categories` baseline migration” blocker. It does **not** prove a seeded/business-ready baseline (see B1) and does not prove restore/backup.

### E2. MySQL/InnoDB concurrency — last-unit reservation PASS

- Harness: `tests/Concurrency/phase3_innodb.php` (+ `phase3_stock_worker.php`, `phase3_fixture_bootstrap.php`) against the live local MySQL 9.1.0 on 3306. Creates a disposable InnoDB database/user, races two independent PHP processes for the last physical variant unit through the real `App\Services\CheckoutStock::reserve`, and removes the fixture afterwards.
- Result: **PASS.** Both connections reached the InnoDB lock barrier simultaneously (`simultaneous_innodb_waiters=2`); exactly one reservation committed its order marker, the other received `StockUnavailable`; final `qty=0`; markers=1. All three fixture tables confirmed `InnoDB`.
- Receipt: `docs/implementation/proof/phase3_innodb_checkout_last_unit_receipt.json`.
- This refreshes the earlier synthetic receipt 17 on a live server. It remains service-level evidence, not routed customer checkout, and does not cover the seller commercial-pool or cancellation-vs-fulfillment races.

### E3. Broad route audit — middleware triage only

- Tool: `tests/Concurrency/phase3_route_audit_triage.php`; output sidecar `docs/audit/PHASE3_ROUTE_AUDIT_TRIAGE_2026-12-04.csv`.
- Result over the 280-row manifest: 248 `NOT_RUN`; **171 carry an apparent auth gate**, **77 are ungated**, and **42 are ungated state-changing candidates** (cart/checkout, `orders/upload-receipts`, `users/login/cart`, and the `payhere/*` family).
- This is a **heuristic, source-level triage**, not a completed audit. It does not prove object ownership, transaction safety, CSRF coverage or business behavior, and it executes no route. The 42 flagged routes are the priority list for genuine review.

### E4. Routed checkout — partial after fixture repair

- Initial state: `tests/Feature/CustomerCheckoutTest.php` returned 404 on `/cart/add` because `get_setting('system_default_currency')` was empty → `Currency::findOrFail(null)`. The `bighouz_test` baseline was missing the `system_default_currency` row (231 business settings present, this one absent).
- Repair: inserted the missing `system_default_currency = 29` (PKR) baseline row.
- After repair: the suite executes 29 assertions; the add/update/remove listing test passes; the remaining failures are (a) a redirect URL mismatch `http://localhost/my-orders` vs `http://localhost` (test-env `APP_URL`) and (b) `order` still null in one path (further missing baseline/config).
- Conclusion: routed checkout runs against the shared DB once the fixture baseline is complete; the baseline is currently incomplete/corrupted (see B1).

## Blockers to closure

### B1. Test fixture baseline is not reproducible (gates routed checkout/payment/refund)

`bighouz_test` is a hand-maintained 148-table database with no seeder, no tracked baseline migration for many legacy tables, and no guarantee of required settings. Evidence: it was missing `system_default_currency`; other suites returned 500s (e.g. `PayoutSettlementTest` insufficient-wallet path). Tests such as `ProductSkinQrTest` delete global `business_settings` rows in `tearDown`, which can corrupt the shared DB for later tests. Running the routed suites therefore produces noise that cannot be attributed to app code. Restoring a reproducible seed is a Phase 0 gate and must precede any routed closure claim.

### B2. Mixed-seller combined payment (BGH-BR-053) is an unapproved new money feature

`CustomerCheckout` deliberately **fails closed** for mixed-seller carts because the gateway currently charges one child order’s total. Implementing a single combined payment, per-merchant allocation, refund split and callback reconciliation is a substantial new feature. BGH-BR-053 is `proposed / not approved` in the traceability register. This must not be invented; it needs an accountable owner design decision and settlement rules.

### B3. Governing requirements BR-016 / BR-052 remain proposed

Durable checkout idempotency (BR-016) and idempotent/reconcilable payment transitions (BR-052) are not yet adopted in the register. Tests can prove implementation behavior, not the missing adoption decision.

### B4. Full authenticated route audit not performed

248 route checks remain `NOT_RUN`. Only the middleware triage in E3 was completed. Genuine per-route review (owner/verb/object scope, transaction, CSRF, fail-closed) and authenticated HTTP are still required.

### B5. Remaining concurrency and reconciliation not built

Seller commercial-pool last-unit race, cancellation-vs-fulfillment race, refund/earning/affiliate conservation oracle, and paid-wallet refund rollback remain unbuilt/unverified in this pass.

## Status summary

| Item | Implementation | Verification | Result |
|---|---|---|---|
| Broad route audit | triage tool + 42-route candidate list | middleware triage only | partial |
| MySQL/InnoDB concurrency | last-unit harness on live 9.1.0 | InnoDB barrier proof | **last-unit PASS**; seller-pool/cancellation open |
| Mixed-seller combined payment | fail-closed only | n/a | **owner decision required** (B2) |
| Routed checkout/payment | code present | blocked by fixture baseline | partial (E4) |
| Refund/earning reconciliation | not built this pass | not run | open |
| Fresh-DB migration baseline | n/a | empty-DB migrate + repeat | **PASS** (E1) |

Phase 3 remains **NOT CLOSED** under the repository exit rule: mixed-seller payment is unimplemented, two governing requirements are unapproved, the seeded baseline is not reproducible, the 280-row route manifest still has 248 unexecuted checks, and operations/external evidence is absent. No production/release readiness is claimed.

## Recommended next actions (need owner direction)

1. **Decide** whether to authorize and design mixed-seller combined payment (B2) or keep the fail-closed boundary and record an owner deferral.
2. **Restore a reproducible seeded test baseline** (Phase 0): add a tracked seed for required `business_settings`/currency and stop global-setting mutation in tests. This unblocks routed exit evidence.
3. **Adopt or reject** BR-016 and BR-052 in the register (B3).
4. Then run the 42 flagged route candidates plus the remaining 171 gated routes as authenticated HTTP, and build the seller-pool/cancellation InnoDB races and the refund/earning reconciliation oracle.

## Baseline restoration attempt (4 Dec 2026, owner-authorized)

Owner authorized (a) restoring a reproducible seeded test baseline and (b) designing and implementing mixed-seller combined payment.

### B1 root causes found

1. **The canonical dump cannot load into the project MySQL.** `db/bighodrm_bighouz (1).sql` (10.5 MB, 111 `CREATE TABLE`) fails at line 49188: `ERROR 1101: BLOB, TEXT, GEOMETRY or JSON column 'payment_status' can't have a default value`. The dump was exported for a pre-8.0.13 MySQL/MariaDB. This is a Phase 0 reproducibility gap: the checked-in baseline is not importable into MySQL 9.1.
2. **`bighouz_test` is a hand-migrated variant, and tests corrupt it.** `ProductSkinQrTest`, `SellerMapCommercialTest` and `SellerKycTest` overwrite the global `business_settings.system_default_currency` then **delete it** in `tearDown` without `DatabaseTransactions`; the baseline currencies (PKR id 29, EUR id 9) were also lost. Result: `get_setting('system_default_currency')` returned empty and `Currency::findOrFail(null)` threw 404 across routed tests.

### Fixes applied

- Restored original-value semantics: the three tests now capture the pre-existing setting in `setUp` and restore it in `tearDown` (delete only if it did not exist before). Files: `tests/Feature/ProductSkinQrTest.php`, `tests/Feature/SellerMapCommercialTest.php`, `tests/Feature/SellerKycTest.php`.
- Added idempotent `database/seeds/BaselineCommerceSeeder.php` (insert-if-missing only) that guarantees baseline currencies USD(1)/EUR(9)/PKR(29) and the `system_default_currency`, `home_default_currency`, `currency_format`, `vendor_system_activation` settings. Wired as the first seeder in `database/seeds/DatabaseSeeder.php`.
- Reseed command: `DB_DATABASE=bighouz_test php artisan db:seed --force`.

### Result after reseed

- `tests/Feature/CustomerCheckoutTest.php` now executes 29 assertions (previously 404 at the first `/cart/add`).
- Remaining failure is **not** baseline data: `CustomerCheckout::place` was hardened to require an enabled gateway and to reject COD/manual-transfer ("checkout rejects COD and manual-transfer fallbacks"). `CustomerCheckoutTest` still expects a `cash_on_delivery` unpaid order, so it is **stale against the accepted checkout contract**, not broken by the DB.

### Consequence for exit evidence

Routed checkout/payment closure now requires updating the stale routed tests to the current hardened contract (enabled gateway or explicit fail-closed assertions), in addition to the baseline repair already done. This is test maintenance against an accepted behavior change, and will be performed as part of the remaining Phase 3 work.

## Routed suites updated to the hardened contract (4 Dec 2026)

The stale routed tests were updated to the implemented (hardened) behavior and now pass on MySQL `bighouz_test`:

- Checkout accepts only an enabled gateway method; COD/manual are rejected fail-closed.
- Admin cannot force-mark a gateway order paid (403); only the verified gateway callback may.
- Seller COD confirmation requires matching `courier_cod_collections` evidence.
- Admin fulfillment routes require the Spatie permissions (`view_all_orders`, `update_order_payment_status`, `update_order_delivery_status`).
- Baseline migrations missing from `bighouz_test` were applied (`checkout_key`, seller KYC tables, offline wallet fields, `commercial_stock_consumed`).

Result: **92 tests / 748 assertions, 0 failures, 0 errors** across the routed order/checkout/payment/cancellation/refund/ledger suites. Receipt: `docs/implementation/proof/phase3_routed_suites_receipt_2026-12-04.json`.



## Phase 3 progress update (4 Dec 2026, owner-authorized pass)

### New concurrency receipts (live local MySQL 9.1.0, InnoDB, real services)

- **Seller commercial-pool last unit** — `tests/Concurrency/phase3_pool_innodb.php`: two customers race for the last seller-offer unit through the real `CustomerCheckout::place`. Barrier proved **2 simultaneous InnoDB waiters**; exactly one order committed, the loser was denied with "seller offer stock", `commercial_stock=0`. Receipt: `docs/implementation/proof/phase3_innodb_seller_pool_receipt.json`.
- **Cancel vs cancel (replay)** — `tests/Concurrency/phase3_cancel_innodb.php`: two connections cancel the same order through the real `OrderCancellationService`. **2 simultaneous InnoDB waiters**; exactly one cancellation committed, the second was a no-op replay; physical stock and seller pool were restored **exactly once**; the order ended cancelled. Receipt: `docs/implementation/proof/phase3_innodb_cancel_vs_cancel_receipt.json`.
- Disposable fixture databases/users are created and removed per run; no provider calls, no production data. Shared provisioning: `tests/Concurrency/phase3_provision.php`.

### Monetary conservation oracle

- `tests/Isolated/MonetaryConservationOracleTest.php`: for a matrix of commission rates, prices, quantities and multi-tier reseller splits, asserts `store margin + reseller cut + source payout == line total` exactly in minor units, all non-negative, deterministic across repeats, and platform fee never exceeds its upstream base. **4 tests / 3,393 assertions**.
- `tests/Feature/PlatformLedgerSettlementTest.php`: added a wallet-to-ledger reconciliation test asserting each beneficiary wallet equals the sum of its `delivery_earning_operations.amount_minor`, and that the ledger conserves the paid order total.

### Mixed-seller combined payment (BGH-BR-053) — allocation core implemented, provider charge gated

- Added `CustomerCheckout::planSellerOrders()` (pure): groups prepared lines into **one order per seller** and conserves the combined total exactly in minor units.
- `CustomerCheckout::place()` now creates one child order per seller under a single `combined_orders` row when `commerce.combined_payment_enabled` is on; the child totals sum to the combined total. **Default is off (fail closed)** so live behavior is unchanged.
- Tests: `tests/Isolated/CombinedSellerAllocationTest.php` (grouping + conservation) and `CustomerCheckoutTest` mixed-seller enabled/disabled cases.
- **Owner/provider gate:** a single gateway charge that covers and reconciles every seller order, plus provider partial-refund of one charge across child orders, depends on gateway/provider behavior that is not verified here (`PaymentGateway::createReference(Order)` is per-order). This must not be assumed; it needs an accountable owner/provider decision before enabling the flag in production.

### Source-level route audit

- `tests/Concurrency/phase3_route_audit_source.php` ($out `docs/audit/PHASE3_ROUTE_AUDIT_SOURCE_2026-12-04.csv`): resolves each route's controller method and records middleware gate, `abort_unless`/`can`/`authorize`, ownership scope and transaction use. Over 280 rows: 263 resolved, 17 sources missing; verdicts `GATED_AND_SCOPED=72`, `GATED_MIDDLEWARE_ONLY=129`, `IN_CONTROLLER_AUTH=31`, `REVIEW=28`, **`REVIEW_UNGUARDED_STATE_CHANGE=20`**.
- Source inspection only; authenticated HTTP remains `NOT_RUN` for every row. The 20 unguarded state-changes plus the 17 unresolved rows are the priority review list.

### Verification snapshot

- Isolated suite: **720 tests / 6,325 assertions, OK**.
- Routed order/checkout/payment/cancellation/refund/ledger batch: **95 tests / 767 assertions, 0 failures**.

### Remaining Phase 3 gates (still NOT CLOSED)

1. Provider-verified single gateway charge covering all seller orders + provider partial-refund split (owner/provider decision) before `combined_payment_enabled` can ship.
2. Authenticated HTTP audit of the 20 unguarded state-changes and 171 gated routes (source triage done; HTTP not run).
3. BR-016 / BR-052 register adoption; operations/external evidence; production-like restore.

## Decision record: BGH-BR-053 combined payment deferred (4 Dec 2026)

- **Status:** allocation core implemented; **provider charge deferred**. `commerce.combined_payment_enabled` remains **false**.
- **Owner:** business owner (user). Recorded as a working deferral, not a company rollout approval.
- **What is implemented and verified:** `CustomerCheckout::planSellerOrders()` groups lines into one order per seller and conserves the combined total in minor units; `place()` creates one child order per seller under a single combined order when the flag is on. Covered by `tests/Isolated/CombinedSellerAllocationTest.php` and the enabled/disabled mixed-seller cases in `tests/Feature/CustomerCheckoutTest.php`.
- **Why deferred:** a single gateway charge that covers and reconciles every seller order, plus provider partial-refund of one charge split across child orders, is a provider capability this repository has not verified. `PaymentGateway::createReference(Order)` is per-order. Assuming the provider behavior would violate the rules on provider/payment facts and money conservation.
- **Safe behavior now:** mixed-seller carts fail closed at checkout (verified). No production change.
- **Activation gate:** obtain dated provider evidence for (a) one charge covering multiple child orders and (b) partial refunds of that charge; then reconcile callbacks/webhooks to every child order idempotently; then enable the flag in a reviewed phase with tests.
