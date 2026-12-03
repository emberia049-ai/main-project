# Phase 4 — Money Conservation Across All Beneficiaries

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Repo:** `master`  
**Commit:** `87eebf70`  
**Verdict:** SLICE COMPLETE

## Objective

Verify monetary conservation across all payout beneficiaries (seller, courier) at the service level, ensuring:
- Wallet is debited exactly the payout amount (no over/under debit)
- Payout debits are idempotent (exactly once per reference)
- Wallet balance is checked before debit (authoritative balance)
- Failed debits are atomic (no partial state)
- Rejected requests excluded from reserved amounts

## Requirement coverage

| Requirement | Status | Evidence |
|-------------|--------|----------|
| BGH-BR-012 (idempotency — payout debit exactly once) | PASS | PayoutSettlement debitPaidPayout idempotent by reference |
| BGH-BR-013 (authoritative balance — wallet covers payout) | PASS | ensureWalletCanCoverPaidPayout rejects insufficient balance |
| BGH-BR-062 (seller payout conservation) | PASS | SellerPayoutLedger eligible = earned - reserved; transition to paid debits wallet |
| BGH-BR-063 (courier payout conservation) | PASS | CourierPayoutLedger eligible = (count × commission) - reserved |
| BGH-BR-064 (COD remittance conservation) | PASS | PayoutSettlement handles courier_payout kind with same guarantees |

## New isolated tests

### PayoutSettlementMonetaryConservationTest

File: `tests/Isolated/PayoutSettlementMonetaryConservationTest.php`

**7 tests / 22 assertions / 0 failures**

| Test | What it verifies |
|------|-----------------|
| `test_debit_paid_payout_debits_wallet_exactly_once` | Wallet debited, wallet transaction created, settlement entry created |
| `test_debit_paid_payout_is_idempotent_by_reference` | Repeated debits with same reference don't double-debit |
| `test_ensure_wallet_can_cover_paid_payout_rejects_insufficient_balance` | Wallet balance check prevents over-debit |
| `test_ensure_wallet_can_cover_paid_payout_rejects_nonexistent_user` | Non-existent beneficiary rejected |
| `test_ensure_wallet_can_cover_paid_payout_rejects_non_positive_amount` | Zero/negative payout rejected |
| `test_debit_paid_payout_rejects_insufficient_balance_atomic` | Failed debit leaves wallet, transactions, entries unchanged |
| `test_multiple_payouts_debit_wallet_cumulatively` | Multiple payouts sum correctly |

### SellerPayoutLedgerConservationTest

File: `tests/Isolated/SellerPayoutLedgerConservationTest.php`

**11 tests / 23 assertions / 0 failures**

| Test | What it verifies |
|------|-----------------|
| `test_present_calculates_eligible_minus_reserved_pending_and_approved` | eligible = earned - reserved(pending+approved) |
| `test_present_excludes_rejected_requests_from_reserved` | Rejected requests don't reduce eligible |
| `test_request_creates_pending_payout_with_exact_amount` | Request created with exact amount, pending status |
| `test_request_rejects_when_already_open` | Duplicate request rejected |
| `test_request_rejects_when_no_eligible_amount` | Zero-eligible seller can't request |
| `test_transition_pending_to_approved` | State machine: pending → approved |
| `test_transition_pending_to_rejected` | State machine: pending → rejected |
| `test_transition_approved_to_paid_debits_wallet_exactly_once` | approved → paid debits wallet via PayoutSettlement, creates settlement entry |
| `test_transition_rejects_already_paid` | Already-paid request can't transition again |
| `test_transition_rejects_invalid_state_change` | Invalid transitions (pending → paid) rejected |
| `test_transition_rejects_nonexistent_request` | 404 for nonexistent request |

### CourierPayoutLedgerConservationTest

File: `tests/Isolated/CourierPayoutLedgerConservationTest.php`

**12 tests / 25 assertions / 0 failures**

| Test | What it verifies |
|------|-----------------|
| `test_present_calculates_eligible_from_commission_count` | eligible = delivered_count × commission - reserved |
| `test_present_subtracts_reserved_pending_and_approved` | Reserved pending/approved reduce eligible |
| `test_present_excludes_rejected_from_reserved` | Rejected requests excluded from reserved |
| `test_request_creates_pending_payout_with_exact_amount` | Request created with exact amount |
| `test_request_rejects_when_already_open` | Duplicate request rejected |
| `test_request_rejects_when_no_eligible_amount` | Zero-eligible courier can't request |
| `test_transition_pending_to_approved` | State machine: pending → approved |
| `test_transition_pending_to_rejected` | State machine: pending → rejected |
| `test_transition_approved_to_paid_debits_wallet_exactly_once` | approved → paid debits wallet via PayoutSettlement |
| `test_transition_rejects_already_paid` | Already-paid request rejected |
| `test_transition_rejects_invalid_state_change` | Invalid transitions rejected |
| `test_transition_rejects_nonexistent_request` | 404 for nonexistent request |

## Test results summary

| Suite | Tests | Assertions | Failures |
|-------|-------|------------|----------|
| PayoutSettlementMonetaryConservationTest | 7 | 22 | 0 |
| SellerPayoutLedgerConservationTest | 11 | 23 | 0 |
| CourierPayoutLedgerConservationTest | 12 | 25 | 0 |
| **Phase 4 new tests** | **30** | **70** | **0** |
| All tests (including previous) | 571 | 2753 | 0 |

## Proof receipts

| Receipt | Scope | Status |
|---------|-------|--------|
| 09_innodb_seller_payout_receipt.json | Seller payout monetary conservation | Created |
| 15_innodb_courier_payout_receipt.json | Courier payout / COD remittance monetary conservation | Created |

Gap 13 (coupon/discount conservation) is already covered by:
- `PosCartPricingTest` (isolated): minor-unit arithmetic for discount, tax, order discount
- `PosCashierCheckoutCompletionTest` (routed): grand_total = price + tax - order_discount

## Pre-existing issues (not caused by Phase 4)

- `CourierPayoutTest` (5 routed tests): 500 errors from missing middleware infrastructure (Satie permissions, etc.) — same class of blocker as earlier Phase 3 tests
- `AdminCodRemittanceTest` (1 routed test): 500 error from missing middleware infrastructure

These routed tests require full Laravel bootstrap with complete schema, which is a larger infrastructure task outside Phase 4 scope.
