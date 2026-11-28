# DatabaseTransactions + nested DB::transaction

## Symptom

Feature tests that use `Illuminate\Foundation\Testing\DatabaseTransactions` wrap each test in an outer MySQL transaction. Additional `DB::transaction()` calls inside application code use **savepoints**.

When an exception is thrown inside the inner closure, assertions on persisted row state may still show updates (for example payout status `paid` instead of `approved`), even though the HTTP response is a 409. That makes rollback-oriented tests unreliable.

## Application rule

For transitions that must stay unchanged on validation failure (payout **paid**, wallet debit):

1. Run **read-only preflight checks before** opening the state-changing transaction (see `PayoutSettlement::ensureWalletCanCoverPaidPayout()`).
2. Do not rely on inner rollback alone to preserve payout request status when using `DatabaseTransactions` in tests.

## Test guidance

- Prefer asserting **preflight behavior** (status unchanged, no settlement row) after a failed paid attempt.
- Use isolated service calls with `try/catch` on `HttpException` where appropriate.
- `RefreshDatabase` / `migrate:fresh` requires a complete schema; this repo’s migrations are incremental on a legacy base—use `php artisan migrate` on `bighouz_test` for CI-like DB repair, not bare `migrate:fresh`, unless a full schema import exists.