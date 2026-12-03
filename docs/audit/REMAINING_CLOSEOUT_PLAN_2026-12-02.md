# Remaining Phase 0 and Phase 2 closeout plan

**Date:** 2–3 Dec 2026 (Asia/Karachi)  
**Scope:** close local verification and audit gaps recorded in the Phase 0 and Phase 2 reports. This plan does not authorize production changes, staff assignment, provider activation, deployment, or a release artifact decision.

## Current evidence and objective

- The latest isolated suite passes: 473 tests / 2,233 assertions.
- The six reduced-schema MySQL commerce test files pass individually; KYC and refund HTTP feature suites pass on disposable MySQL.
- A temporary Vite build passed for the dirty workspace. It does not prove a clean tracked checkout can build.
- The route candidate file has 1,268 rows. Its rows are still `NOT_REVIEWED` outside focused slices.
- The checkout has required untracked Laravel files and extensive user-owned/generated changes. Preserve it; do not reset, clean, stage, or replace artifacts.

## 3 Dec execution update

- The route export retains middleware reported by Laravel and now records action-specific controller middleware separately, exposing each `only`/`except` action gate. Static signals classify 717 read candidates and 551 state-changing candidates; 69 write rows show an explicit permission/ability middleware string, 341 show only a role/auth signal and 141 show no visible auth signal. This is prioritization data, not a security verdict: policies, scopes, service checks and safe public mutations still require source review. 1,256 rows remain `NOT_REVIEWED`; 11 coupon routes and the blocked legacy receipt writer have focused source/route-list review states.
- Coupon actions now apply the existing `add_coupon` / `edit_coupon` permissions to writes and form loaders, and current-admin ownership is applied to edit, update, delete, custom edit forms and status changes. Status validation and its same-admin welcome-coupon updates are transactional. `route:list -vv` confirms the create/edit permission middleware on resource writes.
- A source review found the public legacy checkout receipt writer accepted a client-supplied order ID and persisted uploads to the public disk. Since manual payment is disabled, the endpoint is now fail-closed and both receipt-upload UIs are removed. The middleware test passes; a temporary production frontend build passes. Historical objects/references were not accessed and require the storage owner runbook in the new [upload inventory](PRIVATE_UPLOAD_PATH_INVENTORY_2026-12-03.md).
- The focused middleware test passes (3 tests / 15 assertions); PHP syntax checks pass; the final Vite temporary outDir build passes (445 modules); the final full isolated suite passes (473 / 2,233, no failures/errors, three test deprecations and one XML deprecation). No E2E, disposable MySQL migration replay, or backup/restore was run in this pass.

## Parallel work tracks and exit checks

| Track | Work | Required evidence to close | Dependencies / boundary |
|---|---|---|---|
| A. Authorization routes | **Partial.** Controller middleware is included in the matrix. Coupon write/form permissions and admin ownership were corrected and `route:list -vv` verified. Remaining candidate rows need requirement-linked route/controller/policy/service review and negative/replay tests by domain. Prioritize finance, uploads, KYC, refunds, payouts, catalog and order transitions, then lower-risk admin configuration. | No unexplained `NOT_REVIEWED` rows in scope; route row links to source and executed test, or names the gap, requirement, owner and safe behavior | 1,256 candidates remain not reviewed. Static middleware signals: 69 explicit permission/ability, 341 role/auth only, 141 with no visible auth string. Review by behavior before assigning risk. Do not assign production staff. |
| B. Historic private uploads | **Source inventory completed; object work open.** See [private upload inventory](PRIVATE_UPLOAD_PATH_INVENTORY_2026-12-03.md). Legacy checkout receipt writer now returns 503 and UI is removed. | Owner-approved metadata counts; approved copy/cutover/rollback plan; access denial and cache/origin verification; reconciled object counts | No actual customer files or storage prefixes were accessed. Do not read files, enumerate buckets, copy, or revoke public access without the accountable storage owner. |
| C. MySQL migration and ledger | On a new restricted disposable schema, apply the wallet migration twice; seed synthetic legacy rows; verify `pending/approved/needs_review`, no double credit, indexes and row counts; take and restore a disposable backup; run deterministic wallet conservation/reconciliation cases | Commands, schema identity/grants, before/after counts, expected balances, backup checksum, restore verification and failure/recovery notes | Never use `bighouz_test`, production data, or credentials. Production ledger reconciliation remains blocked until owner-approved representative data exists. |
| D. Clean artifact and E2E | **Temporary source build only.** A fresh Vite build passed to `%TEMP%`; no tracked `public/build` files were written in this pass. Still isolate the dirty checkout, establish required artifact ownership, boot a clean copy and run browser tests against an approved disposable DB. | Clean artifact boots; full E2E results and exact skip reasons; source-to-build manifest comparison | E2E config removes `public/hot` and seeds users/products. Run only in a disposable copy with an isolated DB. Current untracked required Laravel files and deleted/changed generated assets keep clean-clone/release proof open. |

## Sequencing

1. Freeze the starting identity and preserve the dirty tree; keep existing Phase 0/2 evidence as history.
2. Run Tracks A and B independently from registered routes and source references; record uncertainties instead of guessing.
3. Run Track C on an isolated schema. Only adopt migration/test changes that are needed for reproducibility and do not change business policy.
4. Prepare Track D as a disposable copy so its route/build side effects cannot reach the shared checkout or shared test DB.
5. Reconcile all evidence into the route matrix, Phase 0 report, Phase 2 report and project brain. Re-run the focused checks and full isolated suite after code/test edits.
6. Reassess Phase 3 readiness. Start only requirement-backed implementation slices; release readiness additionally requires owner decisions and external evidence.

### Parallel execution map

Run A1 finance/wallet/payout and A2 KYC/refund/upload route chains as independent source/test tracks; A3 catalog/order/fulfillment; A4 lower-risk administration after the high-risk slices. Run B source inventory and D disposable-artifact preparation independently. Run C only after its schema/grant/backup identity preflight is evidenced. Merge findings into one route matrix/report before calling a gate complete. Do not run concurrent workers against the same DB or mutate the shared `public/build` tree.

## Non-local gates that remain explicit

- Named staff/role assignments require the responsible business owner to identify people, duties and separation-of-duties limits. Current role recommendations are working guidance only.
- Production wallet reconciliation requires authorized, representative ledger snapshots and finance ownership.
- Public storage revocation, provider verification, deployed-client compatibility, backup/restore operations, production migration and release approval require their respective accountable owners and runbooks.
- Clean-clone/release claims cannot be made while required app files are untracked and artifact ownership has not been resolved.

## Completion vocabulary

For every check, track adoption, implementation, verification, operations and external dependency independently. Use `PASS` only with a current receipt. A local recommendation is not an owner approval; a synthetic fixture is not production evidence. The plan is complete only when each applicable row has passed evidence or an explicitly owner-approved deferral.
