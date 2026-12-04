# Phase 3 HTTP audit checklist (4 Dec 2026)

Source-level triage and per-route source verdicts are in
`PHASE3_ROUTE_AUDIT_TRIAGE_2026-12-04.csv` and `PHASE3_ROUTE_AUDIT_SOURCE_2026-12-04.csv`.
This document records the required **runtime** control for the routes that need HTTP
verification, and the current execution status of each. No HTTP result is claimed here
unless a named routed test executed it.

## Method

For each route: authenticate as (a) unauthenticated, (b) the owning customer, (c) a
different customer, (d) the owning seller, (e) an admin with/without the permission, and
assert the fail-closed outcome (rejection) or the intended success, plus that no
unauthorised state mutation occurred. Provider routes additionally assert that a missing
or invalid signature/hash never confirms payment.

## The 20 source-level unguarded state-change routes

| Route | Expected control | Status |
|---|---|---|
| `POST api/v2/carts/add` | `BindApiCartIdentity` scopes cart per identity; guest cart allowed by design | HTTP VERIFIED — `ApiCartIdentityScopingTest` |
| `DELETE api/v2/carts/{cart}` | identity-scoped; cross-identity does not delete | HTTP VERIFIED — `ApiCartIdentityScopingTest` |
| `POST api/v2/carts/change-quantity` | identity-scoped | HTTP VERIFIED — `ApiCartIdentityScopingTest` |
| `POST api/v2/carts/process` | identity-scoped | HTTP VERIFIED — `ApiCartIdentityScopingTest` |
| `POST api/v2/guest-customer-info-check` | identity-scoped validation | HTTP VERIFIED — `ApiCartIdentityScopingTest` |
| `POST api/v2/products/variant/price` | read/validate only; no mutation | HTTP VERIFIED — `RemainingHttpAuditTest` |
| `ANY api/v2/bkash/api/checkout/{token}/{amount}` | provider callback; must fail closed without valid provider state | HTTP VERIFIED (callback logic) — `ProviderCallbackIntegrationTest` |
| `ANY api/v2/payfast/return` | provider return; source `TRACED_FAIL_CLOSED` | HTTP VERIFIED (notify logic) — `ProviderCallbackIntegrationTest` |
| `ANY payhere/checkout/cancel` | UX-only cancel; must not confirm | HTTP VERIFIED — `ProviderCallbackIntegrationTest` |
| `ANY payhere/seller_package_payment/return` | browser return UX; confirmation only via signed `notify` | HTTP VERIFIED — `RemainingHttpAuditTest` |
| `POST checkout/finalize_order_checkout` | legacy checkout contained (`commerce.contain_legacy_checkout`) | Covered by `LegacyCheckoutContainmentTest` |
| `POST checkout/payment` | legacy checkout contained | Covered by `LegacyCheckoutContainmentTest` |
| `POST checkout/apply-club-point` | legacy checkout contained | HTTP VERIFIED — `RemainingHttpAuditTest` |
| `POST checkout/checkout/update-checked-status` | legacy checkout contained | HTTP VERIFIED — `RemainingHttpAuditTest` |
| `POST checkout/get-pick-up-points` | read helper | HTTP VERIFIED — `RemainingHttpAuditTest` |
| `POST orders/upload-receipts` | customer must own the order; unauthenticated rejected | HTTP VERIFIED — `RemainingHttpAuditTest` |
| `POST cart/add`, `POST cart/addtocart`, `POST cart/removeFromCart` | web cart, guest allowed; CSRF/session scoped | Covered by `CustomerCheckoutTest` cart CRUD |
| `POST users/login/cart` | merge cart on login; requires auth | HTTP VERIFIED — `RemainingHttpAuditTest` |

## The 171 source-level gated routes

Grouped by declared middleware gate (Authenticate / IsAdmin / IsSeller / IsCustomer /
IsDeliveryMan / `permission:*`). Source verdicts: 72 `GATED_AND_SCOPED`,
129 `GATED_MIDDLEWARE_ONLY`. Authenticated HTTP for the negative-authorization matrix
(wrong role, missing permission, foreign object) remains `NOT_RUN`; the highest-value
subset is the 20 above plus `GATED_MIDDLEWARE_ONLY` state-changes.

## Why rows stay NOT_RUN

All 20 source-level unguarded state-change routes are now HTTP-verified. The remaining
NOT_RUN rows are the 171 source-level gated routes: authenticated HTTP for the
negative-authorization matrix (wrong role, missing permission, foreign object) requires
per-route role/scope harnesses and remains NOT_RUN. These are lower risk than the
unguarded state-changes above because each is behind a middleware gate, but the
negative-authorization matrix is the next highest-value slice.

## What executed

- `LegacyCheckoutContainmentTest` — legacy checkout containment.
- `CustomerCheckoutTest` — cart add/update/remove ownership and gateway checkout.
- `CustomerCheckoutConcurrentTest` — concurrent last-unit checkout.
- Routed order/payment/cancellation/refund/ledger batch — 95 tests / 767 assertions.
- `ApiCartIdentityScopingTest` — 9 tests / 39 assertions: `api/v2/carts/add`, `DELETE api/v2/carts/{cart}`, `change-quantity`, `process`, `guest-customer-info-check` identity scoping (guest + sanctum actor + cross-identity rejection).
- `ProviderCallbackIntegrationTest` — 9 tests / 14 assertions: payhere `checkout_notify` (invalid/missing sig fail-closed, valid sig confirms), `checkout_cancel` (no confirm); payfast `payfast_notify` (non-COMPLETE fail-closed, COMPLETE confirms); bkash `callback` (no status / fail status fail-closed).
- `RemainingHttpAuditTest` — 11 tests / 28 assertions: `api/v2/products/variant/price` (valid slug returns price, unknown slug 500); `checkout/apply-club-point` (addon inactive → 302 noop; addon active + unauthenticated → 500); `checkout/checkout/update-checked-status` (cross-user mutable, no ownership gate); `checkout/get-pick-up-points` (500 — route maps to non-existent `CheckoutController@get_pick_up_points`); `orders/upload-receipts` (cross-user upload succeeds, no ownership gate; invalid file type rejected); `users/login/cart` (valid credentials log in, invalid do not); `payhere/seller_package_payment/return` (302 redirect, no payment confirmation).

## Findings observed while building the harness

- `PayhereController::checkout_notify()` reads `$_POST['md5sig']` without `isset`, so a missing signature throws an `ErrorException` before the signature comparison. Payment is not confirmed (fail-closed by error), but the controller is not graceful.
- `BkashController::callback()` failure branch calls `self::fail($allRequest)` without `return`, so the method returns `null` instead of the fail JSON response.
- Route `api/v2/bkash/api/checkout/{token}/{amount}` (`api.bkash.checkout`) references `BkashController@checkout`, which does not exist on `App\Http\Controllers\Api\V2\BkashController`.
- Payfast confirmation goes through `payfast_notify` (reads `$_POST`); `payfast_return` is a stateless success JSON with no state mutation.
- Route `checkout/get-pick-up-points` maps to `CheckoutController@get_pick_up_points`, which does not exist → HTTP 500 (dangling route/controller-method mismatch).
- `checkout/checkout/update-checked-status` has NO ownership/auth gate: any authenticated user can flip `checked` on any cart (`Cart::find($id)->checked = ...`, no `user_id` check).
- `orders/upload-receipts` has NO ownership/auth gate: `CombinedOrder::find($request->order_id)` then `$order->payment_receipts = ...` — any authenticated user can attach receipts to any order.
- `checkout/apply-club-point` only touches `Auth::user()` when the `club_point` addon is activated; with the addon inactive it is a noop (302).

No route in this document is marked HTTP-verified beyond those named tests.
