# Next 60-minute execution plan for the nine project phases

**Prepared:** 3 Dec 2026 (Asia/Karachi)  
**Purpose:** maximize verified progress in one focused hour without converting unverified work into a false phase closeout. This is a time-box plan, not a promise that all nine phases or production readiness can be completed in one hour.

## Starting facts

- Phase 1 is closed as a bounded working-decision and engineering-contract phase; factual/provider/owner evidence remains conditional.
- Phase 2 code remediation is closed by the user's direction, but its release verification gates remain open.
- Phase 3 has a current 280-row order/stock/catalog route manifest and 16 acceptance contracts; 108 route actions remain under source review. Seller POS and customer/admin fulfillment cancellation have local routed SQLite receipts. Seller cancellation is line-scoped, and the seller order resource is restricted to implemented list/detail plus explicit status actions. Customer checkout validates aggregate exact variant and seller pool availability; mixed-seller carts fail closed because gateway payment covers only one child order. Other gaps include admin POS route/concurrency proof, combined payment, idempotency and MySQL concurrency.
- Phase 0 is not closed for reproducible clean-checkout, DB migration/restore and browser/build proof. The checkout is heavily dirty; preserve all user-owned files and generated artifacts.
- Phases 4–9 depend on unresolved upstream order/stock/payment, owner, provider, operational and release evidence. A source file or historical test result cannot close those gates.

## 60-minute execution sequence

| Time | Work | Concurrent lane | Required output / stop condition |
|---|---|---|---|
| 00–05 | Freeze a read-only before-state: branch/HEAD, dirty paths, existing current-state docs and exact candidate slice. Do not stage or clean. | Root | Dated scope note; preserve shared working tree. |
| 00–15 | Three independent read-only audits: Phases 3–4, 5–6, and 7–9. Each returns only source/doc-backed status, blockers, and the smallest safe next action. | Parallel reviewers | Separate findings, no overlapping edits or DB/test activity. |
| 05–15 | Select one Phase 3 critical slice using source evidence, existing requirement IDs, route callers and present harness. Prefer the seller API POS authorization/truth contract or cancellation/restock only if the existing harness can prove it. | Root | Chosen slice, exact paths, acceptance cases, before-state. If missing test infrastructure or policy makes the slice unsafe, stop implementation and record why. |
| 15–35 | Implement one narrow, reversible slice and its required tests, without changing unrelated product or money policy. | Root | Small diff; all old callers inspected; negative, replay/failure and ownership behavior covered where applicable. |
| 35–50 | Run focused isolated verification, then relevant broader suite/build only if environment is confirmed disposable and its side effects are bounded. | Root | Exact command, DB engine, result counts and known limits. Never use shared/production/customer data. |
| 50–60 | Review diff and update the Phase 3 inventory, acceptance evidence, current state and nine-phase plan. | Root | Evidence-linked status; explicit `PASS` / `FAIL` / `NOT RUN` / `BLOCKED`; no phase closed from partial evidence. |

## Nine-phase critical path and close gates

| Phase | Current state | One-hour objective | Full close requires |
|---|---|---|---|
| 0. Reproducible baseline | Open | Preserve state and identify exact isolated harness/clean-artifact path | Tracked clean clone boot/build; empty and representative DB migration; browser suite; restore drill; immutable receipts |
| 1. Policy and requirements | Closed as working contract | Carry dependencies forward without reopening settled working defaults | Named owner approvals/evidence for factual legal, provider, catalog, geography, capacity and release inputs before activation |
| 2. Authorization/sensitive routes | Code remediation closed; release proof open | Keep focused code changes from regressing established routes | Complete in-scope actor×verb review, routed MySQL proof for remaining slices, staff role assignment by business owner, legacy upload/object remediation evidence |
| 3. Order/stock transitions | Partial: source map, contracts, and a narrow seller API POS role/error correction; route behavior not tested | Add routed denial/no-mutation cases for seller POS; then cancellation/restock | All active entry points mapped; exact offer/merchant snapshots; transactional stock reservation, idempotency, mixed seller behavior; InnoDB concurrency/fault/replay tests |
| 4. Payment/settlement | Fail-closed config and callback abstractions exist; end-to-end amount/currency reconciliation not proven | Keep methods disabled; review confirmation amount/currency binding with routed provider fakes | Approved provider contract/sandbox, authenticated correlated callbacks, duplicate/out-of-order handling, independent money oracle and reconciliation |
| 5. Refunds/after-sales | Internal refund request/review state exists; item-level allowance, external funding/execution and routed proof open | Map all refund/cancel/return writers; keep `processed` distinct from provider-paid | Eligibility/remaining balance concurrency, funding responsibility, provider recovery, stock disposition, customer completion and reconciliation evidence |
| 6. Catalog/identity pilot | Contract exists; detailed category evidence/provenance enforcement and real pilot rights/SKUs not established | Map one synthetic category against required fields without publishing or activating offers | Rights/evidence, seller offer lineage, review/correction, multi-hop/cycle/revocation, legacy token compatibility and storefront checks |
| 7. Buyer/partner operations | Partial support/query/QR surfaces; versioned quote, runtime/privacy and deployed operations not proven | Resolve QR privacy allowlist and sitemap/rendered SEO source in local files; no publish action | Approved contracts, route/UI parity, realistic actor workflow and support/exception ownership proof |
| 8. Security/external recovery | Local controls partly implemented; historical search incident runbook exists, external checks not executed | Preserve local evidence and enumerate owner-runbook actions; no external account changes | Authorized server/data evidence, GSC/Merchant Center checks, containment/removal verification, key rotation and recovery proof |
| 9. Release readiness | Blocked/not ready: required Laravel skeleton files untracked and clean clone, E2E, DB restore, staging/accessibility/ops proof absent | Maintain artifact ownership boundary; no deployment | Clean artifact, DB migration/rollback, staging smoke/accessibility, provider reconciliation, restore drill, queues/alerts, support owner and release approval |

## Parallelism rules

- Parallelize read-only audits and independent document/source inventories only.
- Do not run concurrent agents against the same database, mutable build output, or shared application files.
- Use a single owner for any shared checkout, stock, money, migration or route change; parallelize its review after the change is stable.
- External actions (production DB/storage/accounts, staff assignment, provider activation, deployment) remain outside the hour unless their named owner and reviewed runbook are already authorized.

## Parallel review results (3 Dec)

- **Phases 3–4:** Seller POS correction is only route authorization and truthful service failure. Customer/admin checkout concurrency, merchant partitioning, cancellation/restock, payment amount/currency binding and settlement reconciliation remain open. Payment config is fail-closed unless enablement and credentials are explicitly configured; do not activate it here. See [Phase 3 acceptance cases](PHASE3_ACCEPTANCE_CASES_2026-12-03.md) and source anchors in the [inventory](PHASE3_ORDER_STOCK_INVENTORY_2026-12-02.md).
- **Phases 5–6:** Customer refund request/review states exist, but the workflow does not yet prove line-level eligibility/allowance, merchant funding, external payment, provider recovery or final customer completion. `processed` is not provider-paid evidence. Catalog contract covers canonical facts and offers, while category provenance/evidence gates and real pilot SKUs/rights/reviewers remain unverified. See [requirements matrix](01_REQUIREMENTS_MATRIX.csv), [Phase 1 catalog contract](PHASE1_CATALOG_CONTRACT_2026-12-02.md), and [working decisions](PHASE1_WORKING_DECISIONS_2026-12-02.md).
- **Phases 7–9:** Quote version/expiry/one-time conversion is not established; QR disclosure and SEO need rendered/runtime validation. The live sitemap source is ambiguous in this checkout: root `sitemap.xml` is zero bytes while `routes/web.php` references `base_path('sitemap.xml')`; `public/sitemap.xml` is absent. Phase 8’s historical search incident actions remain in a runbook and have not been executed against owner accounts. Phase 9 is not ready: required Laravel skeleton files are untracked, and clean-clone, E2E, migration/restore, staging, accessibility, operations and release-signoff evidence is missing. See [deploy artifact decision](../deployment/DEPLOY_ARTIFACT_DECISION.md), [security runbook](../BIGHOUZ_SECURITY_GOOGLE_HACK_RUNBOOK.md), and [remaining closeout plan](REMAINING_CLOSEOUT_PLAN_2026-12-02.md).

## Execution receipts (3 Dec)

- Changed seller API POS order placement and the admin fulfillment cancellation slice. POS route authorization and truthful failure behavior are covered by the prior receipt. Added `OrderCancellationService`, an additive `commercial_stock_consumed` migration, and marker assignment for new customer checkout lines whose seller commercial pool is decremented. Other cancellation entry points and wallet/refund/earning effects were not changed.
- `php -l app/Http/Controllers/Api/V2/Seller/PosController.php` and `php -l routes/api_seller.php`: passed. `php artisan route:list --path=api/v2/seller/pos/order-place -vv`: route registered with `App\Http\Middleware\IsSeller`.
- `php vendor/bin/phpunit tests/Feature/SellerPosApiOrderPlacementTest.php --display-phpunit-deprecations`: **3 tests / 12 assertions passed** on SQLite `:memory:` through the Laravel HTTP kernel. It covers non-seller denial (404), seller invalid-session failure (422), foreign seller temp-cart token rejection (422), and unchanged order/stock fixture rows. It does not prove successful checkout or InnoDB behavior.
- `php vendor/bin/phpunit tests/Feature/SellerPosApiOrderPlacementTest.php tests/Feature/AdminFulfillmentCancellationRestockTest.php --display-phpunit-deprecations`: **7 tests / 46 assertions passed** on SQLite `:memory:` through the Laravel HTTP kernel. The admin test skips `HandleInertiaRequests` for the minimal schema. Together they cover non-seller denial, invalid seller session, foreign cart token, no mutation, exact variant/map restoration, replay, missing-map rollback, delivered denial and legacy unmarked map snapshots.
- `php vendor/bin/phpunit tests/Feature/CustomerApiOrderCancellationTest.php tests/Feature/AdminFulfillmentCancellationRestockTest.php tests/Feature/SellerPosApiOrderPlacementTest.php --display-phpunit-deprecations`: **10 tests / 73 assertions passed** on SQLite `:memory:` through the Laravel HTTP kernel. Customer tests cover API and web cancellation, exact variant/marked map restoration, replay, foreign ownership denial and paid-order denial. No MySQL/InnoDB concurrency or refund/funding reconciliation is implied.
- `php vendor/bin/phpunit tests/Isolated/CommercialStockConsumptionMigrationTest.php --display-phpunit-deprecations`: **1 test / 4 assertions passed** on SQLite `:memory:` with a pre-existing row. Migration additivity and repeatability passed; MySQL migration and InnoDB concurrency remain unrun.
- `php vendor/bin/phpunit tests/Isolated --display-phpunit-deprecations`: **474 tests / 2,237 assertions / 0 failures / 0 errors; 3 test deprecations and 1 PHPUnit XML deprecation**. SQLite isolated regression evidence only; no MySQL concurrency is implied.
- `git diff --check` on the changed tracked code paths and edited documentation: passed. The worktree remains dirty and no staging, commit, production DB, provider or external account action occurred.

These are bounded Phase 3 slices, not a phase closeout. P3-ORD-07 still lacks successful checkout and InnoDB proof. P3-ORD-09 now includes admin fulfillment, customer web/API and seller web/API cancellation; generic admin/courier route verification, refund/commission coordination and MySQL concurrency remain open. The customer API still mutates state through a legacy GET route and needs a compatibility-safe route-method decision.

### Continued implementation update (3 Dec)

- Seller web/API cancellation now calls the seller-scoped `OrderCancellationService` method. It updates only that seller's lines, restores exact catalog/map pools once, leaves other seller lines active, and sets parent order cancelled only when all lines are cancelled. The routed SQLite seller suite last passed 4 tests / 34 assertions.
- Generic admin/courier status cancellation now uses full-order cancellation; paid wallet refund runs inside the DB transaction and a failed refund raises to roll back the cancellation. Its generic admin/courier route and middleware registration now passes on the disposable MySQL route-list harness; HTTP behavior and side effects remain untested. Commission/affiliate reversals and courier history still need coordinated routed tests.
- Customer checkout locks its cart rows inside the transaction, validates aggregate demand for exact variants and seller pools before writes, saves variant snapshots and preserves seller identity. Because the current payment intent is attached to one order and charges that order's total, mixed-seller checkout now fails closed before order/stock/cart mutation. Isolated SQLite suite: `php vendor/bin/phpunit tests/Isolated/CustomerCheckoutReservationTest.php` — 5 tests / 33 assertions. Mixed-seller payment is therefore a documented unmet requirement, not a completed flow.
- Historical full isolated run before the latest stock-route changes: `php vendor/bin/phpunit tests/Isolated --display-phpunit-deprecations` — 479 tests / 2,270 assertions, zero failures/errors; 3 test deprecations and 1 PHPUnit XML schema deprecation. The latest full run is recorded under “Phase 3 continuation” below.
- Route manifest now has 280 current order/stock/catalog route rows: 140 read, 108 pending source review, 30 partial traces, and 2 fail-closed. Eighteen have receipts (six SQLite behavior and twelve route-list/middleware receipts); 262 remain `NOT_RUN`. Seller order registration is verified by the separate route collection receipt; broad route/middleware verification remains incomplete.

## Hour-end reporting contract

Report: paths changed; requirement/decision IDs; exact verification commands and receipts; what actually passed; failures/unrun cases; phase status per the repository's independent adoption/implementation/verification/operations/external-dependency vocabulary; next smallest action. Do not describe the project as nine-phase complete unless every applicable gate has current evidence or an accountable owner-approved deferral.


### Phase 3 continuation (3 Dec)

- Seller resource routes were narrowed to implemented `index` and `show`; the current Laravel route collection confirms those and the two dedicated fulfillment actions only. Receipt: [seller order route registry](PHASE3_SELLER_ORDER_ROUTE_RECEIPT_2026-12-03.md). The disposable DB-backed `route:list -vv` now confirms middleware. HTTP business behavior remains unverified.
- Shared `CheckoutStock` now locks product rows before variant rows and fails closed on duplicate product/variant stock records. Seller web/API stock replacement uses the same parent-first order; API update now uses owner-authorizing `SellerProductUpdateRequest`. Focused SQLite receipt: 5 tests / 17 assertions. Seller catalog import and offer-stock paths now use product-first transactional locks, with an isolated SQLite value test; their routed requests remain unrun. Admin/digital/bulk-upload stock writers and MySQL race proof remain open.
- Full isolated regression was rerun after this continuation: 480 tests / 2,272 assertions, with 3 test deprecations and 1 PHPUnit XML schema deprecation. See the exact command/result in the current state and acceptance docs; no MySQL or concurrency evidence is implied.
