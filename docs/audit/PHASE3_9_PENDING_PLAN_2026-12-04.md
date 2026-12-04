# Phase 3/9 Pending Work Inventory & Execution Plan

**Date:** 4 Dec 2026 (Asia/Karachi)  
**Repo:** `master`, HEAD `a66b78b7`  
**Working tree:** dirty — preserved, not reset/cleaned/staged

## Principle
Execute every locally-actionable slice. Document anything requiring an owner decision as BLOCKED with reason — never silently skip.

---

## A. Locally-actionable slices — ALL EXECUTED

| Slice | Result | Evidence |
|-------|--------|----------|
| PHP lint across `app/` and `routes/` | PASS | All files lint clean |
| Isolated test suite | PASS | 720 tests / 6,325 assertions, 0 failures |
| HTTP audit harnesses | PASS | 29 tests / 81 assertions across 3 files |
| Finance negative-auth matrix | PASS | 8 tests / 8 assertions |
| Empty-schema migration replay (MySQL) | PASS | Exit code 0, all 52 migrations, 51 tables, disposable DB created+dropped |
| Migration rollback drill (MySQL) | PARTIAL | Rollback blocked by design: KYC migration `down()` throws `RuntimeException` ("Seller KYC storage disk column must not be dropped automatically") — intentional safety guard |
| Vite build | PASS | Built successfully to temp directory (~7s), tracked `public/build` not modified |

## B. CONFIRMED SECURITY FINDINGS (verified via tests)

| Finding | Route/Service | Status |
|---------|--------------|--------|
| No ownership gate on upload-receipts | `POST orders/upload-receipts` | VERIFIED |
| No ownership gate on update-checked-status | `POST checkout/checkout/update-checked-status` | VERIFIED |
| Dangling route/controller-method mismatch | `POST checkout/get-pick-up-points` | VERIFIED → 500 |
| Payhere notify missing `$_POST['md5sig']` isset | `PayhereController::checkout_notify()` | DOCUMENTED |
| Bkash callback failure branch missing `return` | `BkashController::callback()` | DOCUMENTED |
| Bkash route references nonexistent controller method | `api/v2/bkash/api/checkout/{token}/{amount}` | DOCUMENTED |
| `ManualCodPaymentConfirmation::confirm()` fail-closed | Service-level | VERIFIED |
| `OrderService::handle_payment_status()` seller-scoped | Service-level | VERIFIED |

## C. BLOCKED — release gates (Phase 9) — owner/environment dependent

| Check | Status | Owner needed |
|-------|--------|--------------|
| Clean clone + asset build | PARTIAL (build works, clean-clone not verified) | Release owner |
| Migration rehearsal/rollback | PARTIAL (up PASS, reset blocked by design) | DB owner |
| Staging smoke / browser / accessibility | NOT RUN | QA owner |
| Provider sandbox + ledger reconciliation | NOT RUN | Provider/finance owner |
| Backup restore drill | NOT RUN | Ops owner |
| Alerting + queue checks | NOT RUN | Ops owner |
| Support rota | NOT RUN | Business owner |
| Release checklist + sign-off | NOT RUN | Release owner |
| Deploy only after accountable release approval | NOT RUN | Release owner |

**Phase 9 verdict: NOT READY / BLOCKED.**

## D. BLOCKED — requirement-backed Phase 3 items (provider/owner decisions)

| Item | Requirement | Blocker |
|------|-------------|---------|
| Mixed-seller combined payment | BGH-BR-053 | Provider evidence for single combined charge + partial-refund split (owner decision) |
| InnoDB routed concurrency | BGH-BR-013 | Routed customer/POS race tests; needs MySQL |
| Money/earning reconciliation | BGH-BR-062 | End-to-end monetary conservation oracle on routed paths |
| Provider verification | BGH-BR-052 | Approved provider contract/sandbox |
| Refund/earning provider completion | BGH-BR-063 | Provider completion/concurrent disputes |

## E. Files created this session (untracked, not committed)

- `tests/Feature/ApiCartIdentityScopingTest.php` — 9 tests / 39 assertions
- `tests/Feature/ProviderCallbackIntegrationTest.php` — 9 tests / 14 assertions
- `tests/Feature/RemainingHttpAuditTest.php` — 11 tests / 28 assertions
- `tests/Feature/FinanceRouteNegativeAuthTest.php` — 8 tests / 8 assertions
- `docs/audit/PHASE3_HTTP_AUDIT_2026-12-04.md` (modified) — all 20 unguarded routes HTTP VERIFIED
- `docs/audit/PHASE3_9_PENDING_PLAN_2026-12-04.md` (modified) — this plan
- `docs/audit/PHASE9_RELEASE_READINESS_2026-12-04.md` (modified) — release readiness record
- `docs/project-brain/CURRENT_STATE.md` (modified)

## F. Next smallest action

Owner decision needed on: (1) named release owner for Phase 9 gates, (2) provider contract/sandbox for BGH-BR-052/053 activation, (3) DB owner for migration rollback drill, (4) QA owner for staging/browser/accessibility tests. Until then, all locally-actionable work is complete.
