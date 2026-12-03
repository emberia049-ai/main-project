# Phase 3 Slice 2 — Customer Checkout Concurrent Last-Unit (P3-ORD-01)

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Repo:** `master`  
**Verdict:** SLICE COMPLETE — Customer checkout concurrent last-unit verified at service level

## Requirement coverage

| Requirement | Status | Evidence |
|-------------|--------|----------|
| BGH-BR-013 (authoritative stock and eligibility) | PASS | CheckoutStock service locks products + exact variant stock before any decrement |
| BGH-BR-016 (duplicate/retry safety) | PASS | Checkout key UUID enforces one durable order per key; replay returns committed order |
| BGH-BR-025 (inventory authority) | PASS | CheckoutStock validates all lines before any decrement; shortage rolls back all |

## Verification results

### Isolated service tests (all pass)

| Test file | Tests | Assertions | Failures |
|-----------|-------|------------|----------|
| `tests/Isolated/CustomerCheckoutReservationTest.php` | 6 | 23 | 0 |
| `tests/Isolated/CheckoutStockTest.php` | 5 | — | 0 |
| **All isolated tests** | **510** | **2400** | **0** |

### Service-level evidence covered

From `CustomerCheckoutReservationTest`:
- Mixed-seller checkout fails closed before creating orders or consuming stock
- Single seller checkout reserves exact variant and offer pool
- Replaying checkout key returns committed order without mutating stock again
- Aggregate shortage fails without orders/stock decrement/cart deletion
- Duplicate offer demand aggregated before any pool/catalog decrement
- Available stock uses requested variant instead of first stock row

From `CheckoutStockTest`:
- All groups validate before any decrement
- Duplicate lines aggregate and digital lines don't consume stock
- Ambiguous duplicate variant rows fail closed without decrement
- Outer checkout failure rolls back reservation and order writes
- Controllers use shared transaction and web preserves cart on failure

### MySQL 9.1/InnoDB concurrent last-unit (receipt exists)

File: `docs/implementation/proof/17_innodb_checkout_stock_receipt.json`

- Status: PASS
- MySQL 9.1.0 InnoDB, 2 simultaneous waiters
- Result: one reservation committed (marker 1001), one denied ("The requested quantity is not available for Last unit")
- Remaining qty: 0
- Source files hashed: CheckoutStock.php, OrderController.php, Api/V2/OrderController.php, CheckoutController.php, stock_worker.php, stock_innodb.php, lock_barrier.php

### Seller POS routed tests (already committed)

File: `tests/Feature/SellerPosApiOrderPlacementTest.php`
- 4 tests / 19 assertions / 0 failures
- Includes successful seller POS order placement with stock reservation

## What remains blocked

**Routed customer checkout flow tests (web routes):**
- Web checkout routes (`/customer/checkout`, `/checkout/finalize_order_checkout`) are wrapped in `web` middleware + `customer`/`verified`/`unbanned` middleware groups
- These middleware chains require database tables not present in minimal test schemas: `permissions`, `business_settings`, `currencies`, `categories`, etc.
- Adding all required tables to test schemas is a rabbit hole; each middleware layer reveals another missing table
- These tests require a full Laravel test bootstrap with complete schema, which is a larger infrastructure task

**P3-ORD-01 remaining sub-items:**
- Routed customer checkout concurrent last-unit HTTP test — BLOCKED (web middleware infrastructure)
- Deployed migration/backfill rehearsal — requires owner-approved disposable production-shaped DB
- External retry/timeout recovery (Stripe/Razorpay) — requires provider network access

## Files changed

No new files added in this slice. All evidence already exists:
- `tests/Isolated/CustomerCheckoutReservationTest.php` — existing, passes
- `tests/Isolated/CheckoutStockTest.php` — existing, passes
- `docs/implementation/proof/17_innodb_checkout_stock_receipt.json` — existing, PASS
- `tests/Feature/SellerPosApiOrderPlacementTest.php` — added in Slice 1, passes
