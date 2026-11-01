# Bighouz Source-to-Planning Audit

Date: 24 October 2026. Evidence snapshot: 4b9c69340a051d9e6160b40731e8f9c32b0c3067b3bf776d5fdb789c78e5b540. On 31 October 2026, project-only tooling references were removed; the source manifest now retains 3,529 application and dependency records.

## Outcome and claim boundary

Bighouz has a substantial reusable Laravel/Blade commerce foundation. Its adopted hybrid merchant direction and proposed downstream behavior contracts are not acceptance-proven. Prioritize access, privileged entry points, payment trust, source stock, exact allocation and refund/earning transitions before expanding frontend migration or graph settlement. A backend rewrite is not justified by this review.

All 68 baseline requirements and 22 functional contracts are mapped. Classification: **28 PARTIAL, 20 UNVERIFIED, 15 CONFLICTING, 5 MISSING** within stated inspection boundaries. These are evidence classes, not project-completion percentages. No requirement is claimed fully runtime verified.

**Application release verdict: INCOMPLETE.** Static material risks remain; this audit has no complete HTTP/DB/provider/browser/concurrency evidence. It neither certifies production nor establishes that a live exploit occurred. Documentation delivery and application release are separate decisions. No application fix, schema update, package upgrade, deployment or historical balance rewrite was performed.

## Deliverables

- [01_REQUIREMENTS_MATRIX.csv](G:/.web-projects/naveed-bhi/main-project/docs/audit/01_REQUIREMENTS_MATRIX.csv): 68 requirement rows, original approval status, observed behavior, anchors, FRS/planned test links, runtime status, next action.
- [02_SOURCE_MANIFEST.csv](G:/.web-projects/naveed-bhi/main-project/docs/audit/02_SOURCE_MANIFEST.csv): 3,529 retained records, SHA-256, classification, subsystem, explicit review depth and direct requirement links.
- [03_FINDINGS_AND_ROADMAP.md](G:/.web-projects/naveed-bhi/main-project/docs/audit/03_FINDINGS_AND_ROADMAP.md): 25 findings, repro prerequisites/acceptance criteria, historical reclassification and M0-M7 sequence.
- [04_EVIDENCE.json](G:/.web-projects/naveed-bhi/main-project/docs/audit/04_EVIDENCE.json): identities, document hashes, source symbols/control-family triage, schema inventory, findings, execution receipts, unexecuted checks and bounded gate verdict.

## Baseline authority and documentation drift

BRD v0.20 and matching requirements/decision registers govern existing adoption states. The Planning Pack explicitly remains DRAFT FOR REVIEW; its architecture, parameters and behavior detail are proposed where not adopted. DEC records preserve their individual status. Historical BRD versions are superseded context, not competing current baselines.

The kernel's source-unavailable statement is historical and now stale. The prior comparison is a hypothesis/source-anchor register; its old HEAD, dirty-worktree description, 29/20/19 counts and PHP probe results are not reused as current proof. Source root currently has no Git metadata, so identity uses a path+SHA-256 manifest instead of the historical commit. Planning document hashes were rechecked unchanged. Generated tooling files are classified separately from application changes.

Patent concepts and design handoff are intended/domain and visual references, respectively. They do not establish patent grant, cryptographic authenticity, production functionality, legal funds custody or financial correctness. Binary patent/handoff contents were not independently re-inspected in this run; their provenance comes from the planning register. No invented provider, rates, service coverage, tax position, staffing commitment or approval is supplied.

## Source coverage and current architecture

The broad inventory excludes vendor/tool/runtime trees and known data dumps from semantic review. Media are hash-only. One email-like asset filename is redacted to a path hash by the privacy gate; its content hash and inventory row remain. First-party candidate texts underwent lexical/symbol triage; **46 files have targeted source-window review**, while **1,276 files have lexical triage only**. This is not a claim that every line or every addon workflow received a manual security review. The manifest makes remaining depth visible.

Observed file counts: 139 model PHP files, 222 controller PHP files, 24 service PHP files, 21 route files, six create-table migrations and a 118-table schema snapshot. File/class counts and the FrequentlyBought/FrequentlyBrought candidates need reconciliation, not a missing-service assumption. The snapshot does not establish the live DB schema or engine.

Lockfile: Laravel v10.48.29, Stripe PHP v10.21.0, Dompdf v3.1.0 and svg-sanitize 0.15.4. These are locked versions, not deployment attestation. PHP ^8.2/Laravel ^10 declarations coexist with Vue/Inertia client/Vite dependencies and legacy Mix scripts. No installed build or Inertia page/backend parity is proven.

| Boundary / actors | Current source path and responsibility | Principal gap |
|---|---|---|
| Identity/access: buyer, seller, staff | routes -> Kernel/role middleware -> requests/controllers; Sanctum and Spatie permission scaffolding | Object/action scope inconsistent despite some correctly scoped lists/cancellation paths |
| Catalog/discovery: buyer, catalog reviewer | SearchController -> Product/Category/Brand/Stock -> product listing/PDP/compare | Reviewed category evidence, normalized facts/filters and technical compare incomplete |
| Partner/import: seller/store/brand | Shop registration -> seller_type; SellerMarket -> ProductSellerMap -> product/source references | Role label is not contract/capability; controlled lineage/version/revocation not established |
| Checkout: buyer | Checkout.finalize -> Order.store -> CombinedOrder/Order/OrderDetail -> ProductStock | All-group validation, atomicity, explicit failure handling and accepted snapshots |
| Payments: buyer/provider/Finance | Method branch and provider controllers -> checkout/payment helpers -> order status | Method-to-paid trust, correlation, replay/unknown outcome and beneficiary evidence |
| Fulfillment/earnings: merchant/Finance | Seller Order -> TransactionService -> Wallet; separate handler credit paths | Authoritative actor, API signature, transition idempotency, exact money |
| Returns/support: buyer/merchant/Support | RefundRequest intake; Ticket/TicketReply history and mail | Owner/allowance/funding/appeal/next-update state and preserved obligations |
| Documents: buyer/supplier/Finance | InvoiceController -> CombinedOrder -> combined invoice view -> Dompdf | Authorization before rendering, supplier-specific authority and immutable fiscal terms |
| RFQ: buyer/coordinator/merchant | ProductQuery and wholesale/enquiry foundations | Versioned quote/acceptance/one-time conversion not located in reviewed boundary |
| Operations/release | Config, empty app scheduler, reports and example tests | Deployed queues, alerts, backups, restore, providers and reconciliation unverified |

## Critical call chains

1. Public invoice route [routes/web.php:615](G:/.web-projects/naveed-bhi/main-project/routes/web.php:615) -> [app/Http/Controllers/InvoiceController.php:114](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/InvoiceController.php:114) -> PDF return at 127 -> unreachable authorization at 130.
2. Checkout [app/Http/Controllers/CheckoutController.php:408](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/CheckoutController.php:408) -> store incremental writes/stock at [app/Http/Controllers/OrderController.php:239](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/OrderController.php:239) -> caller clears cart and reports success without inspecting result.
3. Buyer method label -> [app/Http/Controllers/OrderController.php:460](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/OrderController.php:460) -> combined order paid without authoritative payment evidence in that branch.
4. Seller delivery -> [app/Services/TransactionService.php:30](G:/.web-projects/naveed-bhi/main-project/app/Services/TransactionService.php:30) scalar credit call -> [app/Models/Wallet.php:31](G:/.web-projects/naveed-bhi/main-project/app/Models/Wallet.php:31) array-shaped API; a second seller credit path exists.
5. Public activation route [routes/web.php:498](G:/.web-projects/naveed-bhi/main-project/routes/web.php:498) -> [app/Http/Controllers/Payment/StripeController.php:107](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/Payment/StripeController.php:107) remote response can create admin session. No request executed.
6. Authenticated API wallet route -> [app/Http/Controllers/Api/V2/WalletController.php:28](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/Api/V2/WalletController.php:28) caller-supplied principal/amount and unprotected balance update.

## Skill review

| Skill | Assessment and applicability |
|---|---|
| Product Lifecycle | Original requirement/decision states retained; all 68 mapped to code/FRS/tests/questions. Architecture drift is explicit. Drafting does not approve contracts. |
| Backend Pro | B4 financial/security/tenant surfaces dominate. No PostgreSQL RLS prescription is imposed on this MySQL-style snapshot. Authorization, exact amounts, transactions, idempotency and provider evidence need focused proof. |
| ERP | Stock/money/invoice/refund/earning traceability applies. Wallet row locks are reusable but do not establish transport/business idempotency. COA absence alone is not a defect; approved reconciliation can determine journal/COA needs. |
| Frontend Pro | Blade is the working source foundation; Vue client scaffolding is partial. Inline styles/tokens/build paths and duplicated drawer handlers need controlled consolidation. Keep one real screen/workflow as pilot acceptance. |
| A11y | Forms, dialogs, navigation, tables, status, authentication and reflow apply. Drawer focus lifecycle and phone-label mismatch are static concerns; native controls and existing focus-visible rules are positive foundations. No axe/AT/contrast compliance claim. |
| SEO | Canonical/WebSite JSON-LD and metadata exist. Applicable product/entity markup, actual sitemap and route-specific indexing need rendered validation. Private pages must stay protected; robots is not authorization. |
| RedTeam | Access, payment replay/mismatch, wallet/stock/refund races, uploads, raw search SQL and maintenance/privileged routes define hypotheses. No exploit, fuzzing, fault injection or external probe executed. |
| KillCritic | Smells trigger review, not blanket deletion. Consolidate duplicate earning/drawer behavior only while preserving auth, transactions, a11y and recovery. Retain useful order grouping, catalog relations and wallet lock primitive. |
| Quality Gate | Current source evidence and five source-test receipts exist; full release obligations do not. Verdict INCOMPLETE; no waiver or self-authorized closure. |

## Execution evidence and safety

python -m pytest -q: exit 0, **5 passed in 9.24s**. Tests check dependency names, JS symbols and Blade/CSS strings. They do not execute the buyer/seller workflow, PHP calculation, browser, database or provider. Receipt timestamp: 2026-10-24T08:11:06.442678+00:00; source hash is recorded in evidence.

PHP/Laravel proof was not executed. phpunit.xml points examples at application bootstrap without a pinned disposable DB or externally isolated provider environment. Therefore artisan/PHPUnit, HTTP/API, independent InnoDB races, browser/axe/AT, provider sandbox, reconciliation and restore checks remain NOT_RUN. Production credentials/data and external payment endpoints were not used.

A claim of full WCAG AA, safe payments, race-free stock or production readiness is unsupported. Business/provider questions Q-004/005/008/012/013/014/015/016 and owner/release questions remain dependencies, not engineering guesses.

## Current external references and dependency review

Object authorization follows [OWASP API1](https://api-security.owasp.org/editions/2023/en/0xa1-broken-object-level-authorization/) and [Laravel policies](https://laravel.com/framework/docs/10.x/authorization). Focus/target checks use [W3C focus order](https://www.w3.org/WAI/WCAG22/Understanding/focus-order.html) and [target-size exceptions](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html). The AA 24px criterion includes exceptions.

SEO recommendations use [Google sitemap guidance](https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap) and [Product structured data](https://developers.google.com/search/docs/appearance/structured-data/product). Google ignores priority/changefreq; absence is not treated as a Google defect. Applicable schemas must reflect real visible facts; no fabricated reviews, authority or LocalBusiness details.

Lock versions match current maintainer advisory ranges for [svg-sanitize GHSA-9rjx-3jch-6vjf](https://github.com/darylldoyle/svg-sanitizer/security/advisories/GHSA-9rjx-3jch-6vjf) and [Dompdf GHSA-wvh6-f5jh-8gw4](https://github.com/dompdf/dompdf/security/advisories/GHSA-wvh6-f5jh-8gw4). Compatibility and exploitability require separate isolated verification. The [older SVG bypass advisory](https://github.com/darylldoyle/svg-sanitizer/security/advisories/GHSA-xrqq-wqh4-5hg2) was marked false positive by its maintainer and is not counted as an active vulnerability. This is targeted advisory checking, not an exhaustive SCA result.

## Existing features outside the explicit launch focus

Auction/bidding, digital products, affiliate/club points, customer/seller packages, POS and many regional gateways exist in the source inventory. They are not automatically obsolete or approved launch scope. Record owner, enabled state, routes, dependencies and decision linkage before removing or expanding them. Wholesale pricing does not substitute for managed RFQ; wallet rows do not substitute for provider settlement; a SKIN label does not prove physical authenticity.

## Recommended next increment

Execute M0 isolated proof setup, then narrowly scoped access/privileged containment (M1). Resolve merchant/financial contracts (M2), prove checkout/payment/stock recovery (M3), then refunds/earnings/reconciliation (M4). Catalog/frontend pilot (M5) can proceed independently once its access/content prerequisites hold. Partner/RFQ/lineage (M6) remains bounded; final release review (M7) requires current domain proofs. Detailed acceptance and rollback boundaries are in the roadmap.
