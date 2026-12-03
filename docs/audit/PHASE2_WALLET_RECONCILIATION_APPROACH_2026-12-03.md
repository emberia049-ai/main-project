# Phase 2 Wallet Reconciliation Approach

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Method:** Source-level documentation only. No production database access, no customer data, no representative ledger snapshots obtained.

## Canonical wallet model

| Component | File | Status |
|-----------|------|--------|
| Wallet account | `app/Models/Wallet.php` | Tracked |
| Wallet transaction ledger | `app/Models/WalletTransaction.php` | Tracked |
| Wallets table migration | `database/migrations/2026_11_25_100000_create_wallets_table.php` | Tracked |
| Wallet transactions table migration | `database/migrations/2026_11_25_100001_create_wallet_transactions_table.php` | Tracked |
| Offline wallet request fields migration | `database/migrations/2026_12_02_100000_add_offline_wallet_request_fields.php` | Tracked |

## Legacy balance locations (to be reconciled against)

| Location | Type | Migration |
|----------|------|-----------|
| `users.balance` | Legacy user balance column | `2014_10_12_000000_create_users_table.php` (baseline) |
| Non-offline wallet rows | Wallet rows created outside offline recharge flow | `2026_11_25_100000_create_wallets_table.php` |
| Legacy deposit receipts | `wallets.reciept` column (misspelled) | Copied to `customer_wallet_deposit_requests.payment_receipt` by `2026_12_02_100000_add_offline_wallet_request_fields.php` |

## Wallet write paths (canonical)

| Path | File | Behavior |
|------|------|----------|
| Offline recharge submission | `WalletController::submitDepositRequest` | Creates deposit-request record, no immediate credit |
| Deposit approval | Staff approval with `approve_offline_wallet_recharges` | Credits canonical wallet ledger once, idempotent |
| Deposit rejection | Explicit `status=rejected` transition | No credit |
| Wallet-funded order cancellation | Idempotent refund source reference | Credits wallet, no double-credit |
| Legacy wallet payment endpoints | Redirect to canonical checkout flow | No direct `users.balance` writes |

## Source search results

- Search for `balance +=` / `balance -=` in controllers/services: **no remaining matches**
- This is a source search, not proof that every indirect writer or external callback is correct

## Reconciliation approach (source-level plan)

### Phase 1: Metadata inventory (no data access)

1. Identify all users with `users.balance != 0`
2. Identify all wallet rows with non-zero balance
3. Identify all wallet transaction rows with non-zero amounts
4. Count rows per category (no balance values exposed)

### Phase 2: Representative snapshot reconciliation (owner-approved data only)

**Owner action required:** Provide representative (non-production, anonymized) ledger snapshots.

For each user in the sample:
1. Compare `users.balance` against sum of `WalletTransaction` amounts for that user
2. Compare against sum of approved `customer_wallet_deposit_requests` amounts
3. Identify discrepancies: missing ledger rows, double credits, unmatched legacy balance
4. Classify discrepancies: migration gap, double credit, unrecorded refund, system error

### Phase 3: Exception handling (source-level design)

| Exception type | Safe handling |
|---------------|---------------|
| Double credit | Idempotent refund source reference prevents re-application; investigate source |
| Missing ledger row | Reconstruct from deposit request + order records; flag for manual review |
| Unmatched legacy balance | Map to `needs_review` state; do not auto-credit |
| No-double-credit recovery | Wallet transaction uses unique refund source reference; replay returns existing transaction |

## Constraints honored

- No production database accessed or modified
- No customer data or balance values viewed
- No representative ledger snapshots obtained
- No actual reconciliation executed
- No double-credit recovery performed (design documented only)
- Production execution requires owner-approved representative data and finance ownership

## What remains blocked

| Item | Blocker | Owner |
|------|---------|-------|
| Representative snapshot reconciliation | Owner must provide anonymized production-shaped data | Finance/business owner |
| Production ledger reconciliation | Requires authorized representative ledger snapshots | Finance owner |
| Wallet balance migration backfill | Requires verified reconciliation approach first | Finance/business owner |