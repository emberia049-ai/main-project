# Phase 3 order and stock transition inventory (initial)

**Date:** 2 Dec 2026 (Asia/Karachi)  
**Status:** Initial inventory (2 Dec); 3 Dec addendum records partial local implementation and SQLite route tests. Phase 3 remains open.  
**Evidence command:** `php artisan route:list --json` filtered by order/checkout/cart/POS/stock terms on the current dirty worktree.

## Entry-point groups found

| Flow | Registered route families | Next source chain to trace |
|---|---|---|
| Storefront cart and checkout | `/cart*`, `/checkout*`, `/customer/checkout`, `/order/re-payment`, `/re-order/{id}` | `CartController`, `CheckoutController`, `CustomerCheckoutController`, `CustomerCheckout`, payment-intent and order services |
| API cart and checkout | `/api/v2/carts*`, cart summary/count, coupon apply/remove, address/shipping cart selectors | API `CartController`, `CheckoutController`, identity middleware, order-placement services |
| Seller order and POS | `/seller/orders*`, `/seller/pos*`, `/api/v2/seller/orders*`, `/api/v2/seller/pos*` | seller order controllers, POS controllers/services, seller-owned line queries, stock mutation calls |
| Admin fulfillment and POS | `/admin/all_orders`, order status/assignment routes, `/admin/fulfillment/orders*`, `/admin/pos-manager*` | admin order/fulfillment controllers, POS controller/service, payment and stock transitions |
| Customer order state | purchase history, details, cancellation, order returns, receipt/invoice, API purchase history and cancel routes | purchase-history authorization, refund/cancel workflow, order status and wallet/stock compensation |
| Inventory surfaces | `/admin/stock_report`, product and seller product mutations (not fully enumerated in this first pass) | Product stock writers, imports, POS/order decrement and cancellation/return restock paths |

Route names establish entry points only. This first pass has not established all indirect writers, their transaction boundaries, state machines, or database constraints. The output is generated from the live route registry; route action/controller names and middleware should be attached to the next manifest revision before implementation.

## Phase 3 acceptance matrix to write before behavior edits

- Every customer, guest, seller, admin, API, POS, import, cancellation, refund and retry entry point is linked to one canonical transition service or a documented exception.
- Order and line identity, seller/merchant, selected offer, amount, currency, quantity, discounts, tax, shipping and lineage are snapshotted once and remain stable.
- Duplicate submission, two concurrent buyers of last unit, multi-seller partial failure, gateway unknown-result, cancellation, return and retry produce one explainable outcome without duplicate stock or money changes.
- Authorization and seller scoping reject substituted IDs before revealing another actor's order/product data.
- Inventory reservations/decrements and order creation commit atomically under the target production database; rollback and retry evidence covers failure injection.
- Existing historical rows and legacy clients are tested against migration/backfill compatibility.

## Prerequisites / blockers

- Phase 0 clean clone, build and empty/legacy-shaped migration setup remains open; current standard migration path failed on MySQL-only InnoDB syntax and skipped path lacked the legacy `carts` table.
- Phase 2 full actor×verb matrix, KYC/refund route database checks, public receipt inventory, wallet reconciliation and MySQL migration/restore remain deferred and must not be hidden by this phase.
- New payment-method activation remains blocked; legacy provider and offline submission routes fail closed.

**Next step:** trace each listed route to controller/service write calls and database operations, then record a complete route-to-writer manifest and the before-state test commands. Do not edit business behavior until that map and acceptance cases exist.

## 3 Dec closeout status

Phase 3 remains **in progress and not closed**. Since this 3 Dec source map, seller API POS guard/error-response, admin/customer/seller cancellation transitions and customer checkout reservation/mixed-seller corrections have implementation and local SQLite receipts. Admin POS checkout, customer idempotency, generic admin/courier route tests, payment/refund/earning reconciliation, MySQL/InnoDB concurrency, and the remaining source-untraced routes remain open. Phase 0 still lacks a clean tracked artifact, browser E2E and migration/restore reproduction; Phase 2 release verification is also open.

One adjacent sensitive writer surfaced while mapping shared checkout routes: legacy `CheckoutController@uploadReceipts` accepted a client-selected combined order ID and stored receipts on the public disk. Since manual payment is disabled, it now returns 503 and the upload control is removed. See the [Phase 2 continuation](PHASE2_AUTHORIZATION_AND_SENSITIVE_ROUTES_2026-12-02.md) and [private upload inventory](PRIVATE_UPLOAD_PATH_INVENTORY_2026-12-03.md). This local mitigation does not verify or migrate historical receipt objects.

**Gate:** continue Phase 3 with route-to-writer inventory and acceptance-case preparation only. Keep transition code changes gated until an isolated, reproducible DB/test artifact is available and the relevant high-risk authorization slice has source/test evidence. No production, provider, storage or staff action is authorized by this inventory.

## 3 Dec route-to-writer mapping continuation

The source-level candidate map is [PHASE3_ROUTE_WRITER_MANIFEST_2026-12-03.csv](PHASE3_ROUTE_WRITER_MANIFEST_2026-12-03.csv) (280 current order/stock/catalog candidate routes). Current source statuses: 140 `READ_ROUTE`, 108 `ROUTE_ACTION_REVIEW_PENDING`, 30 `TRACED_PARTIAL`, and 2 `TRACED_FAIL_CLOSED`. Eighteen rows have receipts (six SQLite behavior receipts and twelve route-list/middleware receipts); 262 remain `NOT_RUN`. Selected route registry and middleware are runtime-verified; most action behavior remains unverified. Middleware and source inspection are not routed acceptance proof. Treat this as a scoped candidate inventory, not a complete indirect-writer audit. Duplicate method/URI/name/action keys: zero.

Source review confirmed the following high-priority gaps for acceptance-first remediation:

- Customer checkout now locks the customer's cart in the transaction and validates aggregate demand against exact variants and seller commercial pools before decrement. Because the current gateway flow charges one child order only, mixed-seller carts now fail closed before writes; one-seller checkout persists a correctly scoped order. SQLite isolated service tests cover that block, exact variants, aggregate catalog and offer-pool shortages/rollback, and variant-specific availability (5 tests / 33 assertions). The HTTP checkout route, MySQL last-unit race, idempotency, combined mixed-seller payment, payment completion and formal inventory-authority decision remain open.
- Admin POS checkout now locks its owner-scoped cart inside the order transaction and uses `CheckoutStock::reserve` to aggregate exact variants and lock/revalidate all stock before writing orders; checkout failure preserves cart and reservation rollback is covered by shared isolated `CheckoutStockTest`. The route and `pos_manager` middleware resolve on the disposable MySQL route-list receipt. The new stale-cart routed test still has setup errors because the temporary database lacks `addons` and the baseline commerce schema. InnoDB concurrent POS checkout remains unverified. Seller API POS order placement has an existing `seller` middleware guard and truthful HTTP 422 failure; routed SQLite tests pass for non-seller denial, invalid seller session, foreign seller temp-cart token rejection and no order/stock mutation (3 tests / 12 assertions). Seller POS sibling endpoints remain unverified.
- Admin fulfillment, customer web/API, seller web/API and generic admin/courier cancellation writers now route through transactional stock restoration services. Seller cancellation is line-scoped and only closes the parent when all order lines are cancelled. Routed SQLite receipts exist for customer/admin-fulfillment/seller flows; generic admin/courier routed proof, refund/earning reconciliation failures and rollback, plus MySQL concurrency remain open. The customer API still mutates state through GET.
- Seller order resource registration is now limited to implemented `index` and `show`; the five absent controller actions have been removed from the current manifest and route registry, with receipt in [seller order route registry](PHASE3_SELLER_ORDER_ROUTE_RECEIPT_2026-12-03.md). The API V2 `OrderController::store` uses the locked `CheckoutStock` service but has no registered route; do not count it as an active protected flow.
- Legacy checkout routes call a fail-closed containment service, but routed HTTP results have not been exercised in this continuation.

### Admin fulfillment cancellation slice

`Admin\OrderFulfillmentController::cancel` now delegates to `OrderCancellationService`. The service locks the order and its lines, validates a terminal-state-safe transition, locks exact catalog variant stock and any explicitly recorded seller commercial pool, then updates stock and cancellation state in the same transaction. A repeated request sees the already-cancelled order and does not restore stock twice. A delivered line or missing recorded pool causes the transaction to roll back. Routed SQLite in-memory tests cover exact-variant restoration, replay, map-pool restoration only when the new consumption marker is true, failure rollback and delivered-order denial (3 tests / 34 assertions; receipt: `php vendor/bin/phpunit tests/Feature/AdminFulfillmentCancellationRestockTest.php --display-phpunit-deprecations`).

An additive migration introduces `order_details.commercial_stock_consumed` with a false default. New `CustomerCheckout` rows set it only when the linked seller map had a non-null commercial stock pool that this flow decrements. Legacy map snapshots are left false, since source review shows other checkout writers snapshot seller maps without proving that they decrement that pool. The migration was tested for additivity/idempotence against SQLite with an existing row; the MySQL migration was not run. The marker rollback would discard its recorded evidence and is not a production rollback plan.

Customer web/API cancellation preserves customer ownership and pending/unpaid checks; status and exact stock restoration commit together, replay cannot restock twice, and email remains after success. Seller web/API cancellation uses a separate seller-scoped transition and only cancels that seller's order lines; it leaves other sellers untouched and closes parent state only when every line is cancelled. Their latest routed SQLite receipts and tests are linked in the route manifest and acceptance cases. Generic admin/courier cancellation route and middleware registration now pass on the disposable MySQL route-list harness, but HTTP cancellation behavior remains untested. Customer/admin-fulfillment/seller cancellation route tests reran on SQLite and passed 11 tests / 95 assertions. The API still uses its legacy state-changing GET route. Refund/earning coordination and order deletion remain open.

The 16 source-derived contracts are recorded in [PHASE3_ACCEPTANCE_CASES_2026-12-03.md](PHASE3_ACCEPTANCE_CASES_2026-12-03.md). They cover concurrency, exact variants, retries, mixed sellers, POS actors, cancellation/restock, refunds, imports, money, payment callbacks, legacy routes, cart ownership and historical migration. These are proposed execution contracts; their requirement adoption remains governed by the traceability register and no tests were run in this source-mapping step.

**Next implementation sequence:** add current route tests for generic admin/courier and prove wallet refund rollback/idempotency with a disposable MySQL harness; trace the remaining 108 route actions and read/query scoping; then handle admin POS stale-stock and customer checkout idempotency, payment conservation, and release verification under MySQL/InnoDB. Phase 0 clean-clone and reproducible DB/build/browser gates and Phase 2 release verification remain open prerequisites; these partial slices do not close Phase 3 or authorize production changes.


### 3 Dec implementation continuation

- `routes/seller.php` now limits the seller order resource to `index` and `show`; registered resource mutation/display actions without controller methods are removed at source. Fulfillment remains on dedicated status routes. PHP lint passed; runtime route registration and HTTP checks are still unverified because the Laravel bootstrap cannot connect to MySQL `bighouz_test`.
- `CheckoutStock::reserve` now rejects duplicate rows for the same product and variant rather than consuming an arbitrary first row. `php vendor/bin/phpunit tests/Isolated/CheckoutStockTest.php --display-errors`: 5 tests / 17 assertions passed on SQLite in memory, including duplicate-line aggregation, exact stock, and ambiguous-row no-mutation.
- The 3 Dec seller resource correction reconciles five absent actions out of the source snapshot. The source snapshot was reconciled to 273 routes at that point; the later 3 Dec catalog-route expansion brings the current manifest to 280 rows: 140 read, 108 pending, 30 partial and 2 fail-closed. Eighteen rows have receipts (six SQLite behavior and twelve route-list/middleware checks); 262 remain `NOT_RUN`. Selected route registration/middleware is verified in the DB route receipt; broad registry/middleware verification is still incomplete.

- Seller web and API product updates now acquire the parent product lock before replacing variant rows; the API uses `SellerProductUpdateRequest` to enforce seller ownership, and `CheckoutStock` acquires product then variant rows in deterministic order. PHP lint and isolated stock-service coverage pass, but route tests are blocked and no InnoDB update-vs-checkout race was run. Admin/digital-product/bulk-upload stock writers remain open; seller catalog import and offer-stock paths are source-traced and transactionally locked. Route registration/middleware passes, but routed business behavior and InnoDB race proof are still absent. This does not satisfy full P3-ORD-11.

- Seller catalog import, legacy seller-market import, and imported commercial-stock update routes were added to the manifest after live route-collection inspection. Their source writers now lock products and offer rows and commit in transactions. `CatalogImportCommercialStockTest` exercises existing and new imported-offer commercial values on SQLite; seller marketplace/import route requests are still NOT_RUN.

- 3 Dec routed registry/middleware checks now pass through `php artisan route:list -vv` against an isolated disposable MySQL instance for admin/courier cancellation, customer checkout, admin POS checkout, seller import and commercial-stock routes. Full exact filters and limits are in [route receipts](PHASE3_DB_ROUTE_RECEIPTS_2026-12-03.md). Cancellation feature cases reran on SQLite and passed 11 tests / 95 assertions. The admin POS feature file still reports three setup errors because the disposable database lacks baseline `addons`/commerce schema.
- Empty-database migration replay on that disposable MySQL server failed at `2025_01_23_182204_create_seller_category_preferences_table` because no tracked migration creates the referenced `categories` baseline table. This leaves the required Phase 0 harness gate open.
