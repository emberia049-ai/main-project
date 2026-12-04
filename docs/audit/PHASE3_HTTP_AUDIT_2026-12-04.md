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
| `POST api/v2/carts/add` | `BindApiCartIdentity` scopes cart per identity; guest cart allowed by design | HTTP NOT_RUN — identity-scoping harness needed |
| `DELETE api/v2/carts/{cart}` | identity-scoped; cross-identity 404/403 | HTTP NOT_RUN |
| `POST api/v2/carts/change-quantity` | identity-scoped | HTTP NOT_RUN |
| `POST api/v2/carts/process` | identity-scoped | HTTP NOT_RUN |
| `POST api/v2/guest-customer-info-check` | identity-scoped validation | HTTP NOT_RUN |
| `POST api/v2/products/variant/price` | read/validate only; no mutation | HTTP NOT_RUN (low risk) |
| `ANY api/v2/bkash/api/checkout/{token}/{amount}` | provider callback; no auth, must fail closed without valid provider state | HTTP NOT_RUN — needs provider fake |
| `ANY api/v2/payfast/return` | provider return; source `TRACED_FAIL_CLOSED` | HTTP NOT_RUN |
| `ANY payhere/checkout/cancel` | UX-only cancel; must not confirm | HTTP NOT_RUN — reads `$_POST` superglobal, needs integration harness |
| `ANY payhere/seller_package_payment/return` | browser return UX; confirmation only via signed `notify` | HTTP NOT_RUN — `$_POST` superglobal |
| `POST checkout/finalize_order_checkout` | legacy checkout contained (`commerce.contain_legacy_checkout`) | Covered by `LegacyCheckoutContainmentTest` |
| `POST checkout/payment` | legacy checkout contained | Covered by `LegacyCheckoutContainmentTest` |
| `POST checkout/apply-club-point` | legacy checkout contained | HTTP NOT_RUN |
| `POST checkout/checkout/update-checked-status` | legacy checkout contained | HTTP NOT_RUN |
| `POST checkout/get-pick-up-points` | read helper | HTTP NOT_RUN (low risk) |
| `POST orders/upload-receipts` | customer must own the order; unauthenticated rejected | HTTP NOT_RUN — ownership harness needed |
| `POST cart/add`, `POST cart/addtocart`, `POST cart/removeFromCart` | web cart, guest allowed; CSRF/session scoped | Covered by `CustomerCheckoutTest` cart CRUD |
| `POST users/login/cart` | merge cart on login; requires auth | HTTP NOT_RUN |

## The 171 source-level gated routes

Grouped by declared middleware gate (Authenticate / IsAdmin / IsSeller / IsCustomer /
IsDeliveryMan / `permission:*`). Source verdicts: 72 `GATED_AND_SCOPED`,
129 `GATED_MIDDLEWARE_ONLY`. Authenticated HTTP for the negative-authorization matrix
(wrong role, missing permission, foreign object) remains `NOT_RUN`; the highest-value
subset is the 20 above plus `GATED_MIDDLEWARE_ONLY` state-changes.

## Why most rows stay NOT_RUN

- Provider callback controllers read PHP superglobals (`$_POST`) directly and verify
  provider hashes, so they need a dedicated integration harness or a provider fake rather
  than the standard test client.
- The API cart routes are intentionally identity-scoped (guest carts allowed), so their
  control is scoping, not rejection; verifying it requires an API identity harness.

## What executed

- `LegacyCheckoutContainmentTest` — legacy checkout containment.
- `CustomerCheckoutTest` — cart add/update/remove ownership and gateway checkout.
- `CustomerCheckoutConcurrentTest` — concurrent last-unit checkout.
- Routed order/payment/cancellation/refund/ledger batch — 95 tests / 767 assertions.

No route in this document is marked HTTP-verified beyond those named tests.
