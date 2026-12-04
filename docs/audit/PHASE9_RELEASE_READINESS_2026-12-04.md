# Phase 9 Release Readiness Record

**Date:** 4 Dec 2026 (Asia/Karachi)  
**Repo:** `master`, HEAD `a66b78b7`  
**Working tree:** dirty (5 modified, 10 untracked) — preserved, not reset/cleaned/staged  
**Scope:** Release readiness per completion plan phase 9 gate table. No production changes, no deploy, no production DB access, no `.env` reads, no provider activation. All checks are local/read-only unless noted.

## Before-state (captured before Phase 9 work)

| Item | Value |
|------|-------|
| Branch / HEAD | `master` / `a66b78b7` |
| Modified tracked files | `AGENTS.md`, `docs/audit/BIGHOUZ_COMPLETION_PLAN_2026-12-02.md`, `docs/audit/BIGHOUZ_SOURCE_MANIFEST_2026-12-02.csv`, `docs/audit/PHASE3_HTTP_AUDIT_2026-12-04.md`, `docs/project-brain/CURRENT_STATE.md` |
| Untracked paths | `.spine/`, `.spine_data/`, `docs/audit/PHASE0_MYSQL_MIGRATION_RECEIPT_2026-12-04.md`, `docs/audit/PHASE3_9_PENDING_PLAN_2026-12-04.md`, `docs/audit/PHASE9_RELEASE_READINESS_2026-12-04.md`, `spine.json`, `tests/Feature/ApiCartIdentityScopingTest.php`, `tests/Feature/FinanceRouteNegativeAuthTest.php`, `tests/Feature/ProviderCallbackIntegrationTest.php`, `tests/Feature/RemainingHttpAuditTest.php` |
| Skeleton files | `artisan`, `bootstrap/app.php`, `config/app.php`, `public/index.php` — tracked and clean |
| Migration files | 52 files in `database/migrations/` — all pass `php -l` syntax |
| Test suite (isolated SQLite) | 720 tests / 6,325 assertions, 0 failures, 0 errors |
| PHP lint | Passes on all `app/` and `routes/` PHP files |
| Build tooling | Node v24.20.0, npm 12.0.2; `vite.config.mjs` + `webpack.mix.js` present; `npm run build` = `vite build` |
| public/build | TRACKED with existing assets. Build executed to temp dir only (not tracked). |
| `.env` | EXISTS — NOT read (per security policy). `.env.example` EXISTS — NOT read. |
| Deployment dir | None present (`deployment/` absent) |
| Security runbook | `docs/BIGHOUZ_SECURITY_GOOGLE_HACK_RUNBOOK.md` exists (Phase 8 artifact) |

## Phase 9 release-readiness checks

| # | Check | Status | Evidence / reason |
|---|-------|--------|-------------------|
| 1 | Clean clone and asset build | PARTIAL | `vite build` executes successfully (7.2s, output to temp dir — tracked `public/build` not modified). Clean-clone boot not verified. |
| 2 | Migration rehearsal and rollback | PARTIAL | MySQL empty-schema migrate up: PASS (51 tables, exit code 0). Rollback: BLOCKED by design — `2026_11_28_140000_add_storage_disk_to_seller_kyc_documents.down()` throws `RuntimeException` ("Seller KYC storage disk column must not be dropped automatically"). Intentional safety guard. |
| 3 | Staging smoke and browser/accessibility checks | NOT RUN | No E2E/browser suite executed. No accessibility (axe/AT) results. |
| 4 | Provider sandbox and ledger reconciliation | NOT RUN | Providers remain fail-closed (no approved provider contract/sandbox evidence). No ledger reconciliation run. |
| 5 | Backup restore drill | NOT RUN | No backup taken or restored. No restore procedure evidenced. |
| 6 | Alerting and queue checks | NOT RUN | No queue/alert configuration reviewed. No failure/webhook alert evidence. |
| 7 | Support rota | NOT RUN | No named support owner or rota assigned. |
| 8 | Reviewed release checklist and sign-off | NOT RUN | No release checklist compiled. No accountable release owner identified. |
| 9 | Deploy only after accountable release approval | NOT RUN | No deploy attempted or authorized. Production readiness not established. |

## Locally-executed verification (this session)

### PHP lint — PASS
All PHP files in `app/` and `routes/` pass `php -l` syntax check.

### Isolated test suite — PASS
720 tests / 6,325 assertions, 0 failures, 0 errors.

### Feature test harnesses — PASS (37 tests / 89 assertions, 0 failures)
- `ApiCartIdentityScopingTest.php` (9 tests) — API cart identity scoping: guest `temp_user_id`, sanctum actor binding, cross-identity rejection (403/401), cross-identity destroy/change-quantity/process blocked.
- `ProviderCallbackIntegrationTest.php` (9 tests) — provider fail-closed: payhere `checkout_notify` (invalid/missing/wrong-status sig → no confirm; valid sig → confirms), `checkout_cancel` (no confirm); payfast `payfast_notify` (non-COMPLETE → fail; COMPLETE → confirms); bkash `callback` (no status / fail → fail-closed).
- `RemainingHttpAuditTest.php` (11 tests) — remaining unguarded routes: `api/v2/products/variant/price`, `checkout/apply-club-point`, `checkout/checkout/update-checked-status`, `checkout/get-pick-up-points`, `orders/upload-receipts`, `users/login/cart`, `payhere/seller_package_payment/return`.
- `FinanceRouteNegativeAuthTest.php` (8 tests) — negative-authorization matrix: unauthenticated web → 302 redirect, unauthenticated API → 401, customer → admin route → rejected (403/404/500), `ManualCodPaymentConfirmation::confirm()` → fail-closed (ValidationException, no state change), `OrderService::handle_payment_status()` → seller-scoped (ModelNotFoundException for foreign seller), unauthenticated withdraw → 401.

### MySQL migration replay — PASS
Empty-database migration replay on MySQL: exit code 0, all 52 migrations applied, 51 tables created. Disposable database created and dropped.

### MySQL migration rollback — PARTIAL (blocked by design)
`migrate:reset` blocked by `2026_11_28_140000_add_storage_disk_to_seller_kyc_documents.down()` which throws `RuntimeException` to prevent automatic KYC column drop. Intentional safety guard.

### Vite build — PASS
`npm run build` (`vite build`) executes successfully (~7s) outputting to a temp directory. Tracked `public/build` not modified.

## Release gate verdict

**Phase 9: NOT READY / BLOCKED.**

Checks 1 and 2 are PARTIAL (locally verifiable aspects pass; full verification requires environment access). Checks 3-9 are NOT RUN. None of checks 3-9 can be completed without:
- An accountable release owner (named staff assignment requires business-owner decision),
- Production/staging environment access (not authorized),
- Provider contract/sandbox evidence (capability-activation gate, deferred per Phase 1),
- A clean-clone / reproducible build verification (blocked by tracked `public/build`),
- Backup/restore and migration rollback drills on a disposable DB (partially done; rollback blocked by design on KYC migration).

## Confirmed security findings (from this session's tests)

| Finding | Route/Service | Status |
|---------|--------------|--------|
| No ownership gate on upload-receipts | `POST orders/upload-receipts` | VERIFIED — any authenticated user can attach receipts to any order |
| No ownership gate on update-checked-status | `POST checkout/checkout/update-checked-status` | VERIFIED — any authenticated user can flip any cart's `checked` |
| Dangling route/controller-method mismatch | `POST checkout/get-pick-up-points` | VERIFIED — maps to non-existent `CheckoutController@get_pick_up_points` → 500 |
| Payhere notify missing `$_POST['md5sig']` isset | `PayhereController::checkout_notify()` | DOCUMENTED — fail-closed by error, not graceful |
| Bkash callback failure branch missing `return` | `BkashController::callback()` | DOCUMENTED — returns null instead of fail JSON |
| Bkash route references nonexistent controller method | `api/v2/bkash/api/checkout/{token}/{amount}` | DOCUMENTED — references `BkashController@checkout` which doesn't exist |
| `ManualCodPaymentConfirmation::confirm()` fail-closed | Service-level | VERIFIED — throws ValidationException without collection evidence, no state change |
| `OrderService::handle_payment_status()` seller-scoped | Service-level | VERIFIED — ModelNotFoundException when foreign seller targets another seller's order |

No route in this document is marked PASS beyond those named tests.

## Next smallest action (owner decision required)

Reassess Phase 0 clean-clone / empty-schema migration reproducibility and Phase 2 release verification before Phase 9 can be meaningfully gated. Phase 9 itself cannot be closed until an accountable release owner approves a deployment path and the external evidence gates (provider, staging, backup restore, accessibility) are evidenced.
