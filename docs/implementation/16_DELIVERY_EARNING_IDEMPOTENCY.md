# Delivery earning idempotency

Date: 27 October 2026.

## Implemented

- Replaced the two disagreeing delivery-credit paths with one `DeliveryEarning` transaction.
- The authenticated fulfilment seller is scoped before an order can be read or changed; only that seller's order lines participate.
- A paid delivery locks the order and its lines, validates the saved seller/source/admin earning amounts as exact non-negative values with at most two decimal places, and credits wallets using integer minor-unit arithmetic.
- Beneficiary users and wallets are locked in deterministic order. Wallet balance, wallet transaction, append-preserved earning operation and delivery state commit together.
- A unique per-line/beneficiary/kind reference makes repeat and concurrent delivery events idempotent. A failure leaves delivery and money state retryable.
- Admin identity comes from `EARNING_ADMIN_USER_ID`; without it, exactly one admin account must exist or an admin earning fails closed.
- The old `TransactionService` entry point delegates to the same transition and now requires the authenticated actor.
- The migration rollback is deliberately disabled because financial earning history is append-preserved.

This transition consumes the profit amounts already saved on each order line; it does not recalculate or rewrite historical commission policy.

## Verification

- Focused isolated proof: **3 tests, 18 assertions, PASS**.
- Full isolated suite: **367 tests, 1,667 assertions, PASS**, with no reported deprecations.
- Disposable MySQL 9.1 / InnoDB proof: two independent PHP/DB connections were simultaneously waiting on the same order-line lock. Both delivery requests converged while exactly three earning operations and three wallet transactions were produced. Exact final balances were admin `103`, seller `1001`, and source seller `202` minor units.
- All six fixture tables were InnoDB. The synthetic fixture database/user, server and data directory were removed.
- Receipt: [16_innodb_delivery_earning_receipt.json](proof/16_innodb_delivery_earning_receipt.json).

## Limits

- No production migration, deployment, historical earning backfill, payout, provider call or real account was used.
- Commission production precision remains a separate checkout snapshot issue. Invalid legacy saved amounts now fail closed instead of being silently rounded.
- Cancellation compensation/reversal and broader admin/delivery-boy status entry points remain separate review work.
