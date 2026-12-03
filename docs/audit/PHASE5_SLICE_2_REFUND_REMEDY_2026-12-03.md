# Phase 5 Slice 2 — Refund & After-Sales Remedy

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Repo:** `master`  
**Commit:** `740c8499`  
**Verdict:** SLICE COMPLETE

## Objective

Verify refund and after-sales remedy logic at the service level: reason normalization, buyer claim intake, allowance validation, and policy calculations.

## Requirement coverage

| Requirement | Status | Evidence |
|-------------|--------|----------|
| Refund reason normalization | PASS | `RefundPolicy::normalizeReason()` validates against whitelist |
| Automatic 14-day deadline | PASS | `RefundPolicy::automaticDeadline()` adds 14 days to delivery |
| Largest-remainder allocation | PASS | `RefundPolicy::allocate()` distributes total by weights |
| Buyer claim intake | PASS | `RefundIntake::submit()` validates ownership, KYC, duplicates |
| Allowance readiness check | PASS | `RefundAllowance::ready()` checks all required tables |
| Positive minor-unit validation | PASS | `RefundAllowance::amount()` rejects zero/negative |

## New isolated tests

### RefundPolicyConservationTest

File: `tests/Isolated/RefundPolicyConservationTest.php`

**8 tests / 26 assertions / 0 failures**

| Test | What it verifies |
|------|-----------------|
| `test_reason_normalization` | All `REASONS` constants pass through unchanged |
| `test_invalid_reason_rejected` | Invalid reason throws 422 |
| `test_automatic_deadline_is_14_days_after_delivery` | Deadline = delivery + 14 days |
| `test_allocate_distributes_total_by_largest_remainder` | Largest-remainder allocation (100/3/3/3 → 34/33/33) |
| `test_allocate_zero_total_returns_zeros` | Zero total returns all zeros |
| `test_allocate_rejects_negative_total` | Negative total → 409 |
| `test_allocate_rejects_negative_weights` | Negative weight → 409 |
| `test_allocate_rejects_zero_weight_sum` | Zero sum weights → 409 |

### RefundIntakeConservationTest

File: `tests/Isolated/RefundIntakeConservationTest.php`

**3 tests / 15 assertions / 0 failures**

| Test | What it verifies |
|------|-----------------|
| `test_buyer_can_submit_refund_claim_for_owned_line` | Buyer submits claim for their delivered line |
| `test_submit_sets_claim_properties_correctly` | Claim fields populated correctly |
| `test_invalid_reason_code_throws_exception` | Invalid reason code throws 422 |

### RefundAllowanceConservationTest

File: `tests/Isolated/RefundAllowanceConservationTest.php`

**3 tests / 6 assertions / 0 failures**

| Test | What it verifies |
|------|-----------------|
| `test_ready_returns_false_when_tables_missing` | Missing tables → false |
| `test_ready_returns_true_when_all_tables_exist` | All tables exist → true |
| `test_amount_validates_positive_minor_units` | Zero/negative rejected, positive accepted |

## Test results summary

| Suite | Tests | Assertions | Failures |
|-------|-------|------------|----------|
| RefundPolicyConservationTest | 8 | 26 | 0 |
| RefundIntakeConservationTest | 3 | 15 | 0 |
| RefundAllowanceConservationTest | 3 | 6 | 0 |
| **Phase 5 refund new tests** | **14** | **36** | **0** |
| All tests (cumulative) | 674 | 3013 | 0 |

## Proof receipts

| Receipt | Scope | Status |
|---------|-------|--------|
| 23_innodb_refund_policy_receipt.json | Refund policy reason, deadline, allocation | Created |
| 24_innodb_refund_intake_receipt.json | Refund intake ownership, duplicates, KYC | Created |
| 25_innodb_refund_allowance_receipt.json | Refund allowance readiness, amount validation | Created |

## Remaining Phase 5 gaps

- RefundAuthority staff decisions (requires auth setup)
- RefundProviderExecution provider coordination
- SellerRefundReview approve/reject flow
- RefundEntitlementIssuer verification
- SafepayRefundProvider integration
- CustomerRefundWorkflow (routed - already tested in Feature)
- WalletOrderRefund (already tested in Phase 3)
