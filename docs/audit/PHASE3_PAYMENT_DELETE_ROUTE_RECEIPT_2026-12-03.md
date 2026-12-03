# Phase 3 payment and order-retention receipt

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Environment:** Local Laravel CLI, PHP 8.2.26; route inspection runs without the project test database after deferring SSLCommerz configuration from controller construction.  
**Scope:** Route registration, middleware, isolated local state checks and a temporary frontend build. These checks do not prove production operation or named staff assignment.

## Commands and observed results

- `php artisan route:list --name=admin.order.destroy -v` — exit 0. `POST admin/orders/{id}/delete` routes to `OrderController@destroy`, with `Authenticate`, `IsAdmin` and `PermissionMiddleware:delete_order`. Handler returns 409 without mutation; UI single/bulk delete controls are removed.
- `php artisan route:list --name=orders.update_payment_status -v` — exit 0. Admin status route includes `PermissionMiddleware:update_order_payment_status`. Seller route retains seller authentication and seller ownership checks.
- `php artisan route:list --name=admin.fulfillment.orders.paid -v` — exit 0. Fulfillment payment action includes `PermissionMiddleware:update_order_payment_status`.
- `php artisan route:list --name=orders.delivery-boy-assign -v` — exit 0. Admin courier assignment includes `PermissionMiddleware:assign_delivery_boy_for_orders`.
- `php artisan route:list --name=orders.update_delivery_status -v` — exit 0. Admin, courier and seller routes resolve. The shared controller applies the operations permission only to admin/staff actors and retains assigned-courier scope; seller actions resolve to the seller controller.
- `php vendor/bin/phpunit tests/Isolated/ManualCodPaymentConfirmationTest.php tests/Isolated/CustomerWalletTest.php tests/Isolated/AdminOrderDeleteVerbTest.php` — **15 tests / 106 assertions passed**. COD tests cover exact collection amount/courier match, combined-order paid aggregation, payment-intent history, failed amount/online confirmation and replay. The role-seed case verifies idempotent `finance_manager` permission assignment. Delete regression verifies single/bulk history deletion is fail-closed and UI controls are absent.
- `php vendor/bin/phpunit tests/Isolated/CourierAssignmentServiceTest.php tests/Isolated/CustomerWalletTest.php` — **13 tests / 94 assertions passed**. Courier tests cover active courier role, banned/non-courier denial, terminal-order denial, append-only reassignment history and idempotent same-courier replay. Role tests verify idempotent payment and operations permission grants to finance/operations roles.
- `php vendor/bin/phpunit tests/Isolated/ManualCodPaymentConfirmationTest.php tests/Isolated/CourierAssignmentServiceTest.php tests/Isolated/AdminDeliveryStatusPolicyTest.php tests/Isolated/CustomerWalletTest.php` — latest focused combined run **18 tests / 115 assertions passed**. This includes zero-total COD rejection and source policy checks for the shared delivery-status route.
- `php vendor/bin/phpunit tests/Isolated --display-phpunit-deprecations` — **494 tests / 2,333 assertions passed**, 3 test deprecations and 1 PHPUnit XML deprecation.
- `npm run build -- --outDir .runtime/phase3-ui-build --emptyOutDir` — Vite 5.4.21 build passed; 445 modules transformed. Output is isolated under ignored `.runtime`.
- `php -l` passed for the new service, touched controllers and order-permission seeder.

## Implemented working policy

- Admin legacy payment status now accepts only `paid`, requires the `update_order_payment_status` permission, and delegates combined-order children to `ManualCodPaymentConfirmation`. A matching recorded collection for the assigned courier and exact amount is required. Parent combined state moves to paid only after all children are paid.
- Seller web/API payment status accepts COD only, requires the same collection evidence and preserves seller ownership. Manual transfer and online payments cannot be confirmed through these staff routes; online status remains gateway-callback driven.
- `OrderFulfillmentController::markPaid` is permission-gated and requires COD collection evidence; gateway payments cannot be manually forced to paid. Read, payment and delivery actions have the existing permission classes applied.
- The `update_order_payment_status` permission is seeded and assigned to a `finance_manager` role. Repository seed code does not assign named staff accounts. See [bounded Phase 3 working decisions](PHASE3_WORKING_DECISIONS_2026-12-03.md).
- `assign_delivery_boy_for_orders` and `update_order_delivery_status` are seeded and granted to `order_operations_manager`. Assignment validates the active courier and order state under row locks, and appends history rather than replacing the previous courier record. Admin/staff status mutation checks the operations grant and all callers must use a valid delivery-state transition.
- Single/bulk hard deletion now returns 409 without mutation, sales UI controls were removed, and the registered but unimplemented bulk-order-status route was removed. Historical order and financial rows remain preserved.

## Remaining evidence limits

- No authenticated routed HTTP test exercised these controllers because the configured `bighouz_test` MySQL is unavailable and the repository has no reproducible empty-schema baseline.
- InnoDB concurrency, real role assignment to named staff, external gateway/provider behavior, cash remittance, production retention and operations remain separate gates.
- SSLCommerz was not contacted; lazy configuration only removes database access from controller construction and enables route inspection.

## Latest route and cancellation follow-up (3 Dec)

- `php artisan route:list --path=order/cancel -v` — exit 0; only `POST api/v2/order/cancel/{id}` is registered, protected by `Authenticate:sanctum` and app-user middleware.
- `php artisan route:list --name=purchase_history.destroy -v` — exit 0; only `POST purchase_history/destroy/{id}` is registered, with customer, verified-email and unbanned middleware.
- `php artisan route:list --name=collection-from-delivery-boy -vv` — exit 0; confirms `PermissionMiddleware:update_order_payment_status`.
- `php artisan route:list --name=delivery-boy.order-collection -v` — exit 0; placeholder remains registered and now returns 501 instead of reporting fake success.
- `php artisan route:list --name=orders.details -v` — exit 0; confirms order-view permission middleware on the read-only handler.
- `php vendor/bin/phpunit tests/Isolated --display-phpunit-deprecations` — **501 tests / 2,359 assertions passed**, with 3 test deprecations and 1 PHPUnit XML deprecation. Focused COD/courier/route policy: **10 tests / 39 assertions passed**.
- `npm run build -- --outDir .runtime/phase3-final-ui-build --emptyOutDir` — exit 0; Vite 5.4.21 transformed 445 modules. Output remains under ignored `.runtime`.
- `git diff --check` — exit 0; Git printed line-ending conversion warnings for existing dirty files.
- The revised `tests/Feature/CustomerApiOrderCancellationTest.php` did not execute its cases: Laravel test setup attempted to inspect `bighouz_test` via MySQL `information_schema` before the test's SQLite setup and the configured MySQL server refused the connection. Thus route HTTP status and state effects after the verb change remain **NOT_RUN**. Do not cite the earlier GET-based feature receipt as verification of the new POST contract.

The API route change may require an application-client update for clients that previously called the unsafe GET endpoint. No client/server deployment or external action was performed.

## POS minor-unit arithmetic update (3 Dec)

`PosCartPricing`, `PosUtility::orderStore` and `PosCashierPresenter` now use integer minor units for line gross, stored discount, tax, subtotal, order discount and grand total. Tax components accumulate as integer sub-minor units and round once for the line. `php vendor/bin/phpunit tests/Isolated/PosCartPricingTest.php` passes **3 tests / 14 assertions** against independently stated expected cents, including mixed tax types, rounding and conservation. The latest full isolated suite is **504 tests / 2,373 assertions**. This does not yet prove routed POS order persistence or whole-order multi-line/shipping/merchant allocation conservation.

## Cancellation inventory lock-order update (3 Dec)

`OrderCancellationService` now locks parent products before exact physical variant stock rows ordered by stock ID, then seller maps ordered by ID. Missing referenced products, missing/duplicate physical stock and missing consumed seller pools abort the transaction. Digital items skip physical stock restoration; already-cancelled seller lines are excluded when the parent is later cancelled. `php vendor/bin/phpunit tests/Isolated/OrderCancellationInventoryTest.php` passes **6 tests / 23 assertions** for exact pool restoration, replay, missing/duplicate row rollback, digital behavior, prior seller cancellation and source lock order. Full isolated suite: **510 tests / 2,396 assertions**. SQLite does not prove actual InnoDB lock acquisition or route-level effects.

## Payfast fail-closed route review (3 Dec)

`BlockUnapprovedPaymentRoutesTest` now includes `PayfastController@pay`, `payfast_notify`, `payfast_return` and `payfast_cancel`; the focused middleware suite passes **3 tests / 19 assertions**. `php artisan route:list --name=api.payfast.return -vv` confirms `BlockUnapprovedPaymentRoutes` is in the active route middleware chain. The route still declares ANY methods, but the blocker returns 503 before those handlers can run while the provider is unapproved. Authenticated HTTP and external notification evidence remain NOT_RUN.

Full-suite refresh after Payfast cases: `php vendor/bin/phpunit tests/Isolated --display-phpunit-deprecations` — **510 tests / 2,400 assertions passed**, 3 test deprecations and 1 PHPUnit XML schema deprecation.
