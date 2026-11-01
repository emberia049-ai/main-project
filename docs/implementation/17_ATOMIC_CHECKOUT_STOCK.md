# Atomic checkout stock reservation

Date: 27 October 2026.

## Implemented

- Web and API order writers now execute their local order, stock, coupon, sale-counter and cart changes in one database transaction with bounded deadlock retry.
- A shared `CheckoutStock` boundary aggregates duplicate cart lines, resolves every physical variant, locks all stock rows in deterministic ID order, validates the complete cart, and only then decrements stock.
- Missing products/variants, invalid quantities and any group shortage fail closed before an order or stock mutation can commit.
- The legacy per-line read/decrement/save blocks were removed.
- API shortage returns a structured HTTP 409 response.
- Web wallet debit failure throws out of the transaction instead of returning after partial order writes.
- Web checkout now consumes the writer result. A failed checkout preserves the cart, while successful cart deletion commits in the same transaction as its orders and stock.

## Verification

- Focused isolated proof: **4 tests, 15 assertions, PASS**. It covers all-group validation before decrement, duplicate-line aggregation, digital items, rollback after a later order failure, shared controller wiring and web cart preservation/atomic cleanup.
- Disposable MySQL 9.1 / InnoDB proof: two independent PHP/DB connections were simultaneously waiting on the same last-unit stock row. Exactly one reservation/order marker committed, the other was denied, and remaining quantity was exactly zero.
- All three fixture tables were InnoDB. The synthetic fixture database/user, server and data directory were removed.
- Receipt: [17_innodb_checkout_stock_receipt.json](proof/17_innodb_checkout_stock_receipt.json).

## Limits

- No production migration, deployment, live cart, charge or provider call was used.
- This closes the local stock/order atomicity defect. It does not supply provider payment authentication, checkout-request idempotency across separate successful HTTP replays, late/unknown provider recovery, or approved commission arithmetic.
- Notifications are still legacy call sites; a durable transactional outbox remains release work.
