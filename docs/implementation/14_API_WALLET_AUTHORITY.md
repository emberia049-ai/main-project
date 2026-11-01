# API wallet authority and concurrency

Date: 27 October 2026.

## Implemented

- The authenticated Sanctum principal is the wallet subject. A conflicting body `user_id` is rejected before order creation.
- `payment_type` is server-forced to `wallet`.
- A durable 16-120 character `Idempotency-Key` is required.
- The client amount is only a compatibility assertion. The persisted `combined_orders.grand_total` is authoritative.
- Exact two-decimal values are converted to integer minor units for comparison and subtraction; negative, zero, exponent, over-precision and non-numeric inputs are rejected.
- The latest wallet row is locked before order creation. Order/cart/stock writes from the existing API order writer, authoritative total validation, wallet debit, wallet transaction, commission finalization and idempotency receipt share one transaction.
- Insufficient funds or amount mismatch rolls back the newly created order and all local transaction work.
- Replays return the saved response without creating/finalizing another order or debit. Reusing a key with a changed amount is rejected.
- `wallet_payment_attempts` stores the committed subject, wallet, combined order, exact minor amount and canonical response. Automatic destructive rollback is disabled.

## Verification

- Focused SQLite component proof: **3 tests, 27 assertions, PASS**.
- Complete isolated suite: **364 tests, 1,649 assertions, PASS**.
- Disposable MySQL 9.1 InnoDB proof: **2 synchronized independent-process cases, PASS**.

The MySQL coordinator held the wallet row and observed both independent connections waiting in InnoDB before release:

1. Two different 7,000-minor-unit attempts against a 10,000 balance admitted exactly one. The loser returned 409; balance ended at 3,000; exactly one order, debit and attempt existed.
2. Two simultaneous identical keys converged on one combined order and one debit. Both returned success; one response was an idempotent replay; balance ended at 4,000.

All four fixture tables were InnoDB. The fixture database/user, server and checked data directory were removed. Receipt: [proof/14_innodb_wallet_receipt.json](proof/14_innodb_wallet_receipt.json).

## Limits

This proves the API wallet checkout boundary against synthetic data. It does not certify production schema compatibility, web wallet recharge/approval flows, broader checkout stock correctness, external payment providers, or historical wallet reconciliation. No production migration was run.
