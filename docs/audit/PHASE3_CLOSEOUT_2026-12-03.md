# Phase 3 closeout review

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Outcome:** **NOT CLOSED — mandatory acceptance and evidence gates remain open.** This is a dated status snapshot, not a Phase 3 completion certificate.

**Continuation note (3 Dec):** Work continued after this closeout snapshot. Customer checkout now has a durable UUID replay key and pending gateway-intent reuse; the new key migration preserves old rows, is repeatable in SQLite, and rejects duplicate keys. Gateway confirmation validates correlated order, amount and currency under a lock; Stripe/Razorpay use stable create keys and Razorpay duplicate-receipt recovery. Legacy admin/seller payment writers now require COD collection proof, permission/ownership and transactional idempotent updates; the `finance_manager` role receives the payment permission from an idempotent seeder. Routine single/bulk hard order deletion now fails closed and its UI controls are removed, preserving order/financial history. The orphaned bulk-order-status route was removed. SSLCommerz setup is lazy-loaded; route listing confirms payment/delete middleware. At that checkpoint the isolated suite passed 494 tests / 2,333 assertions; that count is superseded by the latest verification note below. Vite built 445 modules to a temporary ignored output directory. These changes reduce P3-ORD-03, P3-ORD-09 and P3-ORD-13 risk but do not close Phase 3. Authenticated routed behavior, the project MySQL baseline, provider behavior, role assignment to named staff, and other Phase 3 exit gates remain open.

Synthetic checkout stock concurrency now also passed on isolated MySQL 9.1/InnoDB: two independent connections raced for one variant unit through `CheckoutStock`; exactly one committed the reservation marker and one received stock-unavailable, leaving quantity zero. The disposable server was shut down and fixture DB/user removed; its local data directory remains because shell safety policy blocked recursive deletion. Receipt: [`17_innodb_checkout_stock_receipt.json`](../implementation/proof/17_innodb_checkout_stock_receipt.json). This does not exercise routed customer checkout or seller commercial-stock pool races.

Admin physical product create/update/delete and product-stock duplication now use parent product row locking with transaction boundaries; spreadsheet imports persist product plus stock together. This narrows P3-ORD-11 source risk, but its routed acceptance and real InnoDB race cases have not run. Seller-account deletion and indirect product removal remain open.

Admin single/bulk order deletion is fail-closed with 409 and removed from the sales UI, so it no longer invokes legacy restock or deletes order/financial history. Cancellation remains the available operational remedy. Route-list verification initially exposed SSLCommerz constructor database access; moving configuration loading to payment initiation fixed route inspection. Runtime output confirms POST verbs and middleware; authenticated HTTP outcomes are still untested.

## Scope completed in this pass

- Restricted `/seller/orders` resource registration to implemented `index` and `show` handlers; dedicated delivery/payment status routes remain. The current Laravel route collection was inspected without controller construction. Receipt: [seller order route registry](PHASE3_SELLER_ORDER_ROUTE_RECEIPT_2026-12-03.md).
- `CheckoutStock` now locks product rows before exact variant rows and fails closed when duplicate product/variant rows exist. POS, seller web/API stock replacement, seller catalog import, and commercial-offer stock paths now share product-first locking where traced. Seller API product updates use owner-authorizing `SellerProductUpdateRequest`.
- Seller marketplace imports recheck seller eligibility, parent-map identity and duplicate offer identity while product/map locks are held, then create offers transactionally. Imported-offer commercial edits now lock product then map and save transactionally.
- At the earlier manifest checkpoint, 279 rows were counted (28 receipts, 251 `NOT_RUN`). The latest refreshed manifest has 280 rows: 139 read, 95 pending source review, 40 partial, 6 fail-closed, 32 receipts and 248 `NOT_RUN`; some receipts prove route registration or isolated service behavior only. See [payment/order-retention receipt](PHASE3_PAYMENT_DELETE_ROUTE_RECEIPT_2026-12-03.md).

## Requirement status

| Requirement | Adoption (traceability register) | Implementation | Verification | Operations | External dependency |
|---|---|---|---|---|---|
| BGH-BR-012 | User-decided direction; operating details pending | partial | not run for end-to-end monetary allocation; isolated subsets passed | not assessed | open: tax, discounts, shipping and allocations |
| BGH-BR-013 | User-decided direction; operating details pending | partial | isolated rollback/variant subsets passed; production-engine race not run | not assessed | open: inventory authority and MySQL/InnoDB |
| BGH-BR-015 | User-decided direction; operating details pending | partial | local cancellation/refund transition subsets passed; end-to-end remedy not run | not assessed | open: merchant terms and operations |
| BGH-BR-016 | proposed / not approved | partial | duplicate checkout and unknown-response recovery not run | not assessed | open: adoption and idempotency contract |
| BGH-BR-025 | User-decided direction; operating details pending | partial | selected stock writer tests passed; all-writer race not run | not assessed | open: authoritative pools and remaining writers |
| BGH-BR-052 | proposed / not approved | partial | gateway replay/failure/reconciliation not run end to end | not assessed | open: adoption and provider evidence |
| BGH-BR-053 | User-decided direction; operating details pending | partial / safe-blocked | mixed-seller checkout is proven to fail closed; required combined payment is not implemented | not assessed | open: payment allocation and settlement design |
| BGH-BR-058 | User-decided direction; operating details pending | partial / fail-closed | local disabled-method checks exist; approved provider flow not run | not assessed | open: merchant/provider agreements and capabilities |
| BGH-BR-062 | User-decided direction; operating details pending | partial | snapshots exist in selected paths; whole-flow money oracle not run | not assessed | open: accepted allocations and fees |
| BGH-BR-063 | User-decided direction; operating details pending | partial | local refund state subsets exist; provider completion/concurrent disputes not run | not assessed | open: funding, provider and dispute evidence |

These adoption labels are copied from the 2 Dec traceability register. This closeout does not change proposed requirements into approved scope or convert user-delegated working policy into company/provider/legal approval.

## Verification receipts

- `php vendor/bin/phpunit tests/Isolated --display-phpunit-deprecations` — latest continuation run **491 tests / 2,315 assertions passed**, 3 test deprecations and 1 PHPUnit XML schema deprecation (PHP 8.2.26, PHPUnit 10.5.53). SQLite isolated harness; no InnoDB guarantee for this suite. Earlier 482/2,277, 485/2,290, 487/2,297, 489/2,306 and 490/2,312 snapshots are superseded.
- Admin order-delete verb regression check — **1 isolated test / 6 assertions passed**; verifies source route method, POST form, CSRF field and confirmation. Runtime Laravel route listing and HTTP behavior remain unverified due route-list constructor DB dependency and unavailable project test database.
- Checkout replay/migration focused run — **8 tests / 46 assertions passed**. It checks durable replay, single stock effect, preservation of existing orders, migration repeatability and unique-key enforcement on SQLite.
- Gateway confirmation correlation checks — **2 isolated tests / 7 assertions passed** for exact order identity, exact amount, configured currency, and missing/mismatched evidence rejection. A routed wrong-amount test was added but could not run because MySQL connection to `bighouz_test` was refused; no route outcome is claimed.
- Gateway adapter retry and payload checks — **2 isolated tests / 9 assertions passed** for stable Razorpay receipt, 40-character bound, local intent/amount/currency match, mismatched order rejection, and nested webhook entity extraction. Stripe/Razorpay provider network behavior remains untested.
- `tests/Concurrency/stock_innodb.php` — **PASS** on a dedicated loopback MySQL 9.1.0 database with all fixture tables confirmed InnoDB; two separate connections and barrier proved one last-unit reservation and one denial, no partial second marker.
- `php vendor/bin/phpunit tests/Isolated/CatalogImportCommercialStockTest.php tests/Isolated/CheckoutStockTest.php --display-errors` — **7 tests / 22 assertions passed**, SQLite in memory.
- PHP lint passed for `CatalogImport.php`, seller marketplace/controller and checkout stock files, seller web/API product controllers, `ProductController.php`, route definitions, and new/updated isolated tests. Scoped `git diff --check` passed.
- `php artisan route:list --path=... -vv` passed against the disposable MySQL database for seller orders, generic admin/courier cancellation, customer checkout, admin POS checkout, seller import and commercial-stock routes. Middleware and exact route output are linked in [DB route receipts](PHASE3_DB_ROUTE_RECEIPTS_2026-12-03.md); route registration does not prove business behavior.
- `php artisan migrate --force` against the disposable empty database failed at `2025_01_23_182204_create_seller_category_preferences_table` because `categories` has no earlier tracked create migration. No migration was bypassed.
- The cancellation feature files reran on SQLite: **11 tests / 95 assertions passed**. The combined run that included `PosCashierCheckoutCompletionTest` had **3 errors** in that test file because the isolated MySQL database lacks the `addons` table and full legacy commerce schema.
- The `wampmysqld64` service remains stopped; starting it via Windows service control failed with access denied. The disposable MySQL server was shut down after route checks. Its OS-temp data directory remains disconnected because recursive deletion was blocked by the shell safety policy. This disposable server is not evidence of a reproducible project migration baseline.

## Mandatory blockers to closure

1. BGH-BR-016 and BGH-BR-052 remain proposed / not approved in the authoritative register. Customer checkout replay is now partially guarded, but InnoDB concurrent collision handling, production-like migration rehearsal, routed replay, provider network behavior and unknown-response recovery remain unverified. Gateway paid-state matching and stable provider-side creation keys are implemented, but routed confirmation and provider-account evidence are blocked by the unavailable project test database.
2. BGH-BR-053 is unmet: mixed-seller checkout is rejected to prevent charging only one child order. A single buyer payment, merchant allocations, refund split, callback correlation and reconciliation are not implemented.
3. Shared checkout stock reservation has one synthetic MySQL/InnoDB last-unit race receipt, but routed customer/POS races, seller commercial-pool races, cancellation vs fulfillment concurrency, full migration replay and backup/restore are not verified. The test suite remains predominantly isolated SQLite.
4. Product-stock writers have received additional parent-lock/transaction coverage, but routed admin/import behavior, InnoDB races, seller-account deletion and indirect product-removal routes still need owner/middleware/transaction review and matching lock proof. Seller catalog/import route registration and middleware are verified; their business requests remain `NOT_RUN`.
5. Cancellation/refund/earning reconciliation remains incomplete for generic admin/courier routes, paid-wallet refund failure, and seller commission/affiliate effects. Customer web/API cancellation was changed to POST-only in the latest continuation; GET rejection and POST state effects remain unverified because the feature test bootstrap cannot connect to `bighouz_test`. Order deletion itself is fail-closed and no longer mutates history.
6. Legacy admin/seller payment-state writers now use `ManualCodPaymentConfirmation`, exact courier-collection evidence, permission/ownership checks and idempotent transactions; online payments remain gateway-driven. Isolated tests and registered middleware pass, but authenticated HTTP behavior, InnoDB concurrency, named staff assignment and complete commission/earning reconciliation remain unverified. Manual transfer stays disabled pending evidence.
7. End-to-end monetary conservation, approved gateway execution, callback replay/unknown outcomes, return/stock-disposition policy and historical migration/restore need evidence or accountable owner decisions.
8. The 280-row candidate manifest currently has 95 source-review-pending actions and 248 route checks `NOT_RUN`; Phase 0 test/database reproducibility and Phase 2 release verification remain open.

## Final gate decision

Phase 3 cannot be marked complete under repository rules because mandatory acceptance cases are unmet or unverified, two governing requirements remain unapproved, and no accountable owner-approved deferrals were provided. Code implementation is **partial**; verification is **partial with SQLite receipts**; operations are **not assessed**; external dependencies are **open**. Production/release readiness is **not established**.

## Latest continuation and closure reassessment (3 Dec 2026)

- Finance authorization now also covers `POST admin/collection-from-delivery-boy`: route middleware and the controller action both require `update_order_payment_status`. `route:list -vv` confirms the permission middleware. This limits who can record the idempotent courier remittance row; it does not prove cash was physically transferred or provide transfer evidence.
- The placeholder `POST admin/delivery-boy/order-collection` previously returned a misleading success JSON without performing work. It now fails closed with HTTP 501. It remains registered as a route and is not a usable collection feature.
- Admin `POST admin/orders/details` is treated as a read action, has existing order-view permission middleware, and no longer calls `save()` on the retrieved order. Laravel route listing confirms that middleware.
- Latest focused COD/courier/route-policy suite: **10 tests / 39 assertions passed**. Latest full isolated suite: **510 tests / 2,400 assertions passed**, with 3 test deprecations and 1 PHPUnit XML schema deprecation. PHP lint passed for touched controllers/routes; `git diff --check` passed (Git emitted existing line-ending conversion warnings).
- Current route manifest is **280 rows**: 139 read, 95 action-review-pending, 40 partial, 6 fail-closed; **32 PASSED_WITH_RECEIPT and 248 NOT_RUN**. Receipts distinguish source checks and route registration from authenticated HTTP verification.
- Customer API and web order cancellation routes have been changed from GET to POST; Blade/Inertia cancel controls submit POST. `route:list` confirms POST-only registration. The updated routed feature test did not reach its own SQLite setup because the Laravel test bootstrap attempted an `information_schema` query on unavailable `bighouz_test` MySQL. GET 405/no mutation and POST cancellation effects are therefore NOT_RUN in this revision. Existing clients that used the API GET contract need a coordinated client update; no external client was contacted.
- Cancellation inventory now locks product parents before exact stock rows and seller pools, like checkout; missing or duplicate physical stock fails closed, digital lines do not invent stock, and already-cancelled seller lines are not restored again. `tests/Isolated/OrderCancellationInventoryTest.php` passes **6 tests / 23 assertions**. Routed and InnoDB cancellation races remain NOT_RUN.
- POS pricing now uses integer minor units for line totals, discounts, taxes and order aggregation. Tax components retain fractional minor-unit precision until the line-tax total is rounded once. Independent expected-value cases pass **3 tests / 14 assertions**; the current money oracle does not yet cover routed multi-line POS orders, shipping, all discount combinations or beneficiary conservation. The decision and boundary are recorded in [Phase 3 working decisions](PHASE3_WORKING_DECISIONS_2026-12-03.md).

These fixes do not close Phase 3. The mixed-seller buyer payment and allocation flow is still not implemented; the wide route/source review remains incomplete; routed order/payment/refund behavior, production-like MySQL migration replay, full money/earning reconciliation, remaining stock writer/concurrency paths, project clean-clone/restore evidence, external provider evidence and named staff assignment are open or unverified. The 2 Dec baseline remains historic; this current recheck does not waive repository phase gates or claim production readiness.








Payfast route containment (3 Dec): all API Payfast controller actions are included in `BlockUnapprovedPaymentRoutes`; the isolated middleware test now covers initiate, notify, return and cancel, and `route:list --name=api.payfast.return -vv` confirms the blocking middleware is active. The route map now marks the return action fail-closed with a receipt. The actual authenticated 503 response and provider callback remain unverified.


The latest isolated-suite result after adding Payfast middleware cases is **510 tests / 2,400 assertions passed**. Earlier 510/2,396 output is superseded.
