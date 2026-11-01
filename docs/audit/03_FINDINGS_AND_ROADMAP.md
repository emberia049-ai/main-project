# Bighouz Findings and Dependency-Ordered Roadmap

Date: 24 October 2026. All findings below are source-supported within stated boundaries; runtime NOT_RUN unless explicitly stated. P0/P1 are remediation priorities, not CVSS scores or WCAG conformance levels. No application fix is included.

## AUD-01 [P0] Invoice is rendered before object authorization

Owner: backend-pro/redteam. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [routes/web.php:615](G:/.web-projects/naveed-bhi/main-project/routes/web.php:615); [app/Http/Controllers/InvoiceController.php:114](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/InvoiceController.php:114); [app/Http/Controllers/InvoiceController.php:127](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/InvoiceController.php:127).

Observed: CombinedOrder loads and PDF streams before the ownership branch at line 130. Web middleware does not impose authentication globally.

Impact/limit: Private invoice exposure is source-supported; successful HTTP disclosure not executed.

Remediation: Authorize subject/object/action before reads, render and stream; cover API/receipt routes.

Acceptance: Guest and Buyer B cannot render Buyer A invoice; authorized buyer/staff/supplier cases pass.

Requirements: BGH-BR-038, BGH-BR-046, BGH-BR-050, BGH-BR-067.

## AUD-02 [P0] Inconsistent product, address, history and support object scope

Owner: backend-pro/redteam. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [routes/seller.php:40](G:/.web-projects/naveed-bhi/main-project/routes/seller.php:40); [app/Http/Requests/ProductRequest.php:18](G:/.web-projects/naveed-bhi/main-project/app/Http/Requests/ProductRequest.php:18); [app/Http/Controllers/Seller/ProductController.php:268](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/Seller/ProductController.php:268); [app/Http/Controllers/AddressController.php:97](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/AddressController.php:97); [app/Http/Controllers/PurchaseHistoryController.php:51](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/PurchaseHistoryController.php:51); [app/Http/Controllers/SupportTicketController.php:153](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/SupportTicketController.php:153).

Observed: Global object lookup/mutation remains after role checks; some list/edit/destroy methods correctly scope ownership, demonstrating inconsistency.

Impact/limit: Cross-account read/write hypotheses require route-level tests.

Remediation: Central policies/scoped lookups on every concrete action; preserve legitimate privileged paths.

Acceptance: Two buyers and two sellers exercise allowed/denied read/update/publish/default-address/detail/support paths.

Requirements: BGH-BR-017, BGH-BR-023, BGH-BR-025, BGH-BR-038, BGH-BR-067.

## AUD-03 [P0] Payment method text establishes paid state

Owner: backend-pro/redteam. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [app/Http/Controllers/CheckoutController.php:408](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/CheckoutController.php:408); [app/Http/Controllers/OrderController.php:460](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/OrderController.php:460).

Observed: cash_on_counter/debit_card/credit_card set combined payment_status paid without provider/cashier evidence in this branch.

Impact/limit: False-paid state and parent/child divergence; no unauthorized order actually created.

Remediation: Verified correlated evidence owns payment transitions; do not infer receipt from method label.

Acceptance: Forged method cannot mark paid; amount/account/reference mismatch and delayed verified success handled.

Requirements: BGH-BR-014, BGH-BR-047, BGH-BR-052, BGH-BR-058, BGH-BR-060, BGH-BR-068.

## AUD-04 [P0] Checkout stock writes and failure response are not atomic

Owner: backend-pro/erp/redteam. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [app/Http/Controllers/OrderController.php:188](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/OrderController.php:188); [app/Http/Controllers/OrderController.php:239](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/OrderController.php:239); [app/Http/Controllers/CheckoutController.php:408](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/CheckoutController.php:408); [app/Http/Controllers/Api/V2/OrderController.php:114](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/Api/V2/OrderController.php:114).

Observed: Order rows save before all stock validation; read/decrement/save lacks encompassing transaction/row locking; web caller ignores result and deletes cart.

Impact/limit: Partial writes/last-unit races are hypotheses from unprotected control flow, not measured DB outcomes.

Remediation: Source reservation/commit/release, explicit outcomes, all-group validation and durable recovery.

Acceptance: Synchronized independent InnoDB last-unit contenders permit at most one commitment; second-group shortage rolls back local effects and preserves cart.

Requirements: BGH-BR-011, BGH-BR-013, BGH-BR-016, BGH-BR-053, BGH-BR-061.

## AUD-05 [P0] Commission quantity and percentage precision diverge

Owner: erp/backend-pro. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [app/Http/Controllers/OrderController.php:232](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/OrderController.php:232); [app/Http/Controllers/OrderController.php:329](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/OrderController.php:329); [app/Http/Controllers/OrderController.php:351](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/OrderController.php:351); [app/Models/Wallet.php:32](G:/.web-projects/naveed-bhi/main-project/app/Models/Wallet.php:32); [bighouz_db_schema.sql:1284](G:/.web-projects/naveed-bhi/main-project/bighouz_db_schema.sql:1284).

Observed: item_price already includes quantity but admin percentage multiplies quantity again; seller rate/100 casts to int; wallet casts floats and snapshot money uses double/text.

Impact/limit: Incorrect arithmetic is source-supported; historical balances not audited and old PHP probe is not current proof.

Remediation: Approve fee/subsidy/rounding bases then exact minor units or decimals; reconcile history before any backfill.

Acceptance: Quantity 1/3, sub-unit amounts, fractional rates, coupons, partial refunds and conservation fixtures use independent expected amounts.

Requirements: BGH-BR-012, BGH-BR-028, BGH-BR-044, BGH-BR-062.

## AUD-06 [P0] Delivery earning paths disagree with Wallet credit API

Owner: backend-pro/erp/killcritic. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [app/Services/TransactionService.php:30](G:/.web-projects/naveed-bhi/main-project/app/Services/TransactionService.php:30); [app/Models/Wallet.php:31](G:/.web-projects/naveed-bhi/main-project/app/Models/Wallet.php:31); [app/Http/Controllers/Seller/OrderController.php:112](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/Seller/OrderController.php:112); [app/Http/Controllers/Seller/OrderController.php:143](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/Seller/OrderController.php:143).

Observed: Service passes positional scalars to array-shaped Wallet::credit and ignores return; seller handler also contains separate credit logic.

Impact/limit: Failed/multiple earning transitions are possible; no specific double payout claimed.

Remediation: Consolidate a single idempotent approved entitlement transition and handle credit failures explicitly.

Acceptance: Repeat/concurrent delivery events create exactly one entitlement; failure preserves retryable owned state.

Requirements: BGH-BR-028, BGH-BR-034, BGH-BR-044, BGH-BR-052, BGH-BR-055, BGH-BR-066.

## AUD-07 [P1] Coupon shares conflict with adopted funded merchandise allocation

Owner: erp/product-lifecycle. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [app/Http/Controllers/CheckoutController.php:652](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/CheckoutController.php:652); [app/Http/Controllers/CheckoutController.php:682](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/CheckoutController.php:682).

Observed: Percent base includes subtotal+tax+shipping; discount is equally divided by cart row count.

Impact/limit: Does not implement DEC-014 proportional eligible-merchandise rule; current campaign data unknown.

Remediation: Version approved campaign scope/funder and exact proportional saved allocation.

Acceptance: 10000/20000 eligible values and 3000 fixed discount allocate 1000/2000, including exact rounding and retained prices.

Requirements: BGH-BR-012, BGH-BR-053, BGH-BR-062.

## AUD-08 [P0] Order merchant partition can differ from imported line seller

Owner: erp/backend-pro. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [app/Http/Controllers/OrderController.php:205](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/OrderController.php:205); [app/Http/Controllers/OrderController.php:269](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/OrderController.php:269); [app/Http/Controllers/OrderController.php:319](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/OrderController.php:319).

Observed: Grouping uses product.user_id; original_skin map can replace line seller/source without accepted merchant-offer snapshot.

Impact/limit: Invoice/refund/settlement attribution ambiguity; legal merchant interpretation remains owner decision.

Remediation: Resolve selected offer merchant once; separate source/referrer and save effective agreement/beneficiary.

Acceptance: First-party plus imported offer fixtures have consistent contractual merchant, document and refund partitions.

Requirements: BGH-BR-004, BGH-BR-026, BGH-BR-045, BGH-BR-053, BGH-BR-059, BGH-BR-062.

## AUD-09 [P0] Refund intake lacks buyer line ownership and allowance reservation

Owner: backend-pro/erp/redteam. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [routes/api.php:183](G:/.web-projects/naveed-bhi/main-project/routes/api.php:183); [app/Http/Controllers/Api/V2/RefundRequestController.php:25](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/Api/V2/RefundRequestController.php:25).

Observed: Authenticated sender selects arbitrary line id; refund amount is price+tax; a new row is saved without pending/net allowance check in this method.

Impact/limit: Cross-buyer intake/duplicate over-entitlement hypotheses; actual refund execution untested.

Remediation: Buyer-scoped lookup, saved net allocation, atomic pending allowance, seller funding and original-route correlation.

Acceptance: Other buyer denied; simultaneous refund/dispute overlap cannot exceed allowance; unknown remote result remains pending.

Requirements: BGH-BR-015, BGH-BR-048, BGH-BR-052, BGH-BR-063, BGH-BR-064.

## AUD-10 [P1] Combined live-data invoice conflicts with supplier-specific history

Owner: erp/product-lifecycle. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [resources/views/backend/invoices/invoice.blade.php:6](G:/.web-projects/naveed-bhi/main-project/resources/views/backend/invoices/invoice.blade.php:6); [resources/views/backend/invoices/invoice.blade.php:232](G:/.web-projects/naveed-bhi/main-project/resources/views/backend/invoices/invoice.blade.php:232); [resources/views/backend/invoices/invoice.blade.php:336](G:/.web-projects/naveed-bhi/main-project/resources/views/backend/invoices/invoice.blade.php:336).

Observed: Combined PDF is named invoice; buyer/product/currency fields are live and grand total expression sums price+tax while shipping is separately displayed.

Impact/limit: Supplier authorization, immutable terms and full charge/discount reconciliation not established; no tax-law conclusion.

Remediation: Separate overview/receipt/supplier invoice/correction and snapshot approved fiscal/commercial data.

Acceptance: Mixed supplier documents reconcile all charges; profile/product edits do not alter historical issue.

Requirements: BGH-BR-046, BGH-BR-050, BGH-BR-051, BGH-BR-062.

## AUD-11 [P2] Legacy SKIN links are not full governed lineage

Owner: erp/backend-pro. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [app/Http/Controllers/Seller/SellerMarketController.php:64](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/Seller/SellerMarketController.php:64); [app/Http/Controllers/Seller/SellerMarketController.php:76](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/Seller/SellerMarketController.php:76); [app/Models/ProductSellerMap.php:13](G:/.web-projects/naveed-bhi/main-project/app/Models/ProductSellerMap.php:13).

Observed: Import creates seller/source/SKIN plus shortened encrypted hash; inspected path lacks permissioned parent/cycle/revocation checks.

Impact/limit: Legacy identity exists and must be preserved; a complete graph or cryptographic authenticity guarantee is unproven.

Remediation: Map legacy identity, approve bounded parent/field/version pilot, then separately gate financial expansion.

Acceptance: Unauthorized/revoked parent and concurrent cycle creation rejected; historical references remain resolvable.

Requirements: BGH-BR-029, BGH-BR-030, BGH-BR-031, BGH-BR-032, BGH-BR-033, BGH-BR-034, BGH-BR-035, BGH-BR-036.

## AUD-12 [P1] Enquiry foundation is not managed quote conversion

Owner: product-lifecycle/backend-pro. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [app/Http/Controllers/ProductQueryController.php:43](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/ProductQueryController.php:43).

Observed: Question/reply intake exists; inventory/schema/route triage did not locate versioned RFQ acceptance/conversion lifecycle.

Impact/limit: Missing within inspected boundary, not proof no private external system exists.

Remediation: Reuse enquiry records; add coordinator, authorized versioned terms/expiry and one-time validated conversion after Q-018.

Acceptance: Expired/superseded quote cannot convert; duplicate conversion creates one order.

Requirements: BGH-BR-019, BGH-BR-020, BGH-BR-021, BGH-BR-022.

## AUD-13 [P1] Technical category evidence and compare semantics are incomplete

Owner: frontend-pro/product-lifecycle. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [app/Http/Requests/ProductRequest.php:28](G:/.web-projects/naveed-bhi/main-project/app/Http/Requests/ProductRequest.php:28); [app/Http/Controllers/SearchController.php:133](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/SearchController.php:133); [resources/views/frontend/view_compare.blade.php:23](G:/.web-projects/naveed-bhi/main-project/resources/views/frontend/view_compare.blade.php:23).

Observed: Generic fields validate; selected attribute values use OR string matches; compare shows image/price/category/brand.

Impact/limit: Exact-model, unit consistency and reviewed manufacturer evidence not acceptance-proven.

Remediation: Pilot category templates/reviewed facts; explicit filter semantics; technical comparison and document provenance.

Acceptance: Reviewed panel/inverter/battery fixtures find exact variant, reject wrong-model documents and show unknowns truthfully.

Requirements: BGH-BR-001, BGH-BR-002, BGH-BR-003, BGH-BR-006, BGH-BR-007, BGH-BR-008, BGH-BR-009, BGH-BR-010, BGH-BR-027.

## AUD-14 [P1] Inertia scaffolding and mixed build declarations lack migration proof

Owner: frontend-pro/killcritic. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [resources/js/app.js:69](G:/.web-projects/naveed-bhi/main-project/resources/js/app.js:69); [webpack.mix.js:14](G:/.web-projects/naveed-bhi/main-project/webpack.mix.js:14); [package.json:5](G:/.web-projects/naveed-bhi/main-project/package.json:5).

Observed: Dynamic resolver points to Pages absent from candidate inventory; Vue example exists; Vite scripts coexist with Mix configuration; lock lacks inertia-laravel.

Impact/limit: Dependencies/string tests do not demonstrate running migration or asset parity.

Remediation: Select compatible build entry; retain Blade, migrate one low-side-effect page with explicit props and rollback.

Acceptance: Build plus deep-link/auth/locale/filter/SEO parity on actual page; confidential props absent.

Requirements: BGH-BR-040, BGH-BR-041.

## AUD-15 [P1] Support references do not establish owned escalation/appeal

Owner: backend-pro/product-lifecycle. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [app/Http/Controllers/SupportTicketController.php:60](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/SupportTicketController.php:60); [app/Http/Controllers/SupportTicketController.php:128](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/SupportTicketController.php:128); [app/Http/Controllers/SupportTicketController.php:153](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/SupportTicketController.php:153).

Observed: Tickets have codes/replies/status; show uses decrypted id without local owner guard; reply accepts user_id; assigned owner/next-update/appeal not shown.

Impact/limit: Case closure cannot prove buyer remedy or refund completion.

Remediation: Scope objects and actor, add owner/next action/independent appeal and linked remedy states.

Acceptance: Unauthorized read/reply denied; handoff retains owner; unfunded refund remains visible after administrative closure.

Requirements: BGH-BR-017, BGH-BR-038, BGH-BR-049, BGH-BR-056.

## AUD-16 [P1] Operational/provider prerequisites remain unverified

Owner: quality-gate/product-lifecycle. Classification: INFO. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [config/queue.php:16](G:/.web-projects/naveed-bhi/main-project/config/queue.php:16); [app/Console/Kernel.php:26](G:/.web-projects/naveed-bhi/main-project/app/Console/Kernel.php:26); [../Bighouz_Planning_Pack_v0.1/13_OPEN_QUESTIONS_AND_DECISIONS_v0.1.md:1](G:/.web-projects/naveed-bhi/main-project/../Bighouz_Planning_Pack_v0.1/13_OPEN_QUESTIONS_AND_DECISIONS_v0.1.md:1).

Observed: Default queue sync and empty application schedule are static observations; deployed workers, contracts, coverage, staffing, restore and reconciliation unknown.

Impact/limit: No nationwide/24-7/provider capability or RPO/RTO claim justified.

Remediation: Resolve named owner/provider/coverage evidence; instrument failures and execute authorized restore/reconciliation drills.

Acceptance: Q-004/005/008/012/013/014/015/016/027 gates have owned evidence before affected activation.

Requirements: BGH-BR-018, BGH-BR-037, BGH-BR-039, BGH-BR-042, BGH-BR-043, BGH-BR-047, BGH-BR-054, BGH-BR-058, BGH-BR-065, BGH-BR-066, BGH-BR-068.

## AUD-17 [P0] Existing tests do not prove commerce safety

Owner: testing-pro/quality-gate. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [tests/test_cart_drawer.py:4](G:/.web-projects/naveed-bhi/main-project/tests/test_cart_drawer.py:4); [tests/Feature/ExampleTest.php:15](G:/.web-projects/naveed-bhi/main-project/tests/Feature/ExampleTest.php:15); [tests/Unit/ExampleTest.php:15](G:/.web-projects/naveed-bhi/main-project/tests/Unit/ExampleTest.php:15); [phpunit.xml:1](G:/.web-projects/naveed-bhi/main-project/phpunit.xml:1).

Observed: Five Python source assertions pass; PHP examples assert HTTP 200/true; testing config does not pin disposable database or block external integrations.

Impact/limit: No commerce HTTP/DB/provider/browser/concurrency evidence from this suite.

Remediation: Create disposable InnoDB and synthetic identities/providers with network isolation before meaningful workflows.

Acceptance: Collected defect-sensitive role/stock/payment/refund/browser tests bind to source hashes; no production fallback.

Requirements: BGH-BR-011, BGH-BR-013, BGH-BR-016, BGH-BR-038, BGH-BR-040, BGH-BR-041, BGH-BR-043, BGH-BR-052, BGH-BR-060, BGH-BR-061, BGH-BR-063, BGH-BR-067, BGH-BR-068.

## AUD-18 [P0] Activation callback can create an admin session

Owner: redteam/backend-pro. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [routes/web.php:498](G:/.web-projects/naveed-bhi/main-project/routes/web.php:498); [app/Http/Controllers/Payment/StripeController.php:84](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/Payment/StripeController.php:84).

Observed: Public checkout-payment-detail handler sends remote activation request, and response bad with DEMO_MODE not On calls auth()->login(admin).

Impact/limit: Privileged session creation depends on remote response/config; exploit not executed and intent not inferred.

Remediation: Contain/remove this implicit admin-login route in separately authorized security change; preserve licensing by nonprivileged mechanism if required.

Acceptance: Guest/ordinary user/remote response cannot create admin session; legitimate admin authentication unaffected.

Requirements: BGH-BR-038, BGH-BR-043, BGH-BR-067.

## AUD-19 [P0] Public GET maintenance routes mutate application data

Owner: redteam/backend-pro. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [routes/web.php:98](G:/.web-projects/naveed-bhi/main-project/routes/web.php:98); [app/Http/Controllers/DemoController.php:94](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/DemoController.php:94); [app/Http/Controllers/DemoController.php:118](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/DemoController.php:118).

Observed: Public demo/conversion route group lacks local authentication middleware; conversion methods write products/taxes/assets; cron_1 drops tables only when DEMO_MODE On.

Impact/limit: Unauthenticated mutation/source-supported deployment risk; no maintenance request executed.

Remediation: Remove public maintenance exposure or require explicit privileged offline tooling and backups; never exercise on live data.

Acceptance: Route inventory has no unauthenticated mutating GET; safe staging negative access tests have zero writes.

Requirements: BGH-BR-038, BGH-BR-043.

## AUD-20 [P0] API wallet trusts requested user and amount

Owner: redteam/backend-pro. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [routes/api.php:187](G:/.web-projects/naveed-bhi/main-project/routes/api.php:187); [app/Http/Controllers/Api/V2/WalletController.php:28](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/Api/V2/WalletController.php:28).

Observed: Sanctum route calls processPayment; request user_id selects balance and request amount controls check/debit using read-modify-save without wallet lock.

Impact/limit: Potential cross-user debit and amount/race mismatch; no money moved in audit.

Remediation: Bind subject to authenticated principal and authoritative accepted total; one locked/idempotent wallet operation.

Acceptance: Other user_id rejected; altered/negative amount ignored/rejected; synchronized debits cannot overspend.

Requirements: BGH-BR-012, BGH-BR-016, BGH-BR-038, BGH-BR-052, BGH-BR-067.

## AUD-21 [P1] Search ranking interpolates untrusted SQL text

Owner: redteam/backend-pro. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [app/Http/Controllers/SearchController.php:102](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/SearchController.php:102); [app/Http/Controllers/SearchController.php:214](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/SearchController.php:214).

Observed: orderByRaw CASE embeds query-derived strings directly; ordinary filter predicates elsewhere use bindings.

Impact/limit: SQL query-shape/injection risk depends on DB parsing and runtime; no payload executed.

Remediation: Bind CASE parameters while preserving existing ranking semantics and bound query lengths.

Acceptance: Quotes/wildcards/unicode remain data; exact-model rank preserved under bounded query fixtures.

Requirements: BGH-BR-002, BGH-BR-038.

## AUD-22 [P1] Drawer modal lacks focus lifecycle in inspected code

Owner: a11y/frontend-pro. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [resources/views/frontend/layouts/app.blade.php:1476](G:/.web-projects/naveed-bhi/main-project/resources/views/frontend/layouts/app.blade.php:1476); [resources/views/frontend/layouts/app.blade.php:1663](G:/.web-projects/naveed-bhi/main-project/resources/views/frontend/layouts/app.blade.php:1663); [resources/js/app.js:39](G:/.web-projects/naveed-bhi/main-project/resources/js/app.js:39).

Observed: aria-modal dialog exists; handlers toggle classes/body overflow and Escape without focus placement, containment, background inertness or restoration.

Impact/limit: Keyboard/screen-reader barrier hypothesis; full rendered WCAG assessment not executed.

Remediation: Use native/dialog or correct modal focus lifecycle; hide closed content from navigation and restore trigger focus.

Acceptance: Keyboard-only open/tab/reverse-tab/Escape/close and AT name/role/state checks; 320px/zoom reflow and axe.

Requirements: BGH-BR-041.

## AUD-23 [P1] SEO shell is partial and public asset pipeline needs validation

Owner: seo/frontend-pro. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [resources/views/frontend/layouts/app.blade.php:27](G:/.web-projects/naveed-bhi/main-project/resources/views/frontend/layouts/app.blade.php:27); [resources/views/frontend/layouts/app.blade.php:42](G:/.web-projects/naveed-bhi/main-project/resources/views/frontend/layouts/app.blade.php:42); [public/robots.txt:1](G:/.web-projects/naveed-bhi/main-project/public/robots.txt:1); [sitemap.xml:1](G:/.web-projects/naveed-bhi/main-project/sitemap.xml:1).

Observed: Canonical and WebSite JSON-LD exist; robots allows all; root sitemap is empty; scoped frontend scan found no Product/Organization/Breadcrumb JSON-LD.

Impact/limit: No rich-result/crawl/conformance guarantee; private routes need route-specific policy, not indiscriminate indexing.

Remediation: Generate canonical public-route sitemap and applicable truthful schema using safe JSON encoding; define private noindex/access rules.

Acceptance: Rendered JSON-LD parses and agrees with visible authorized offers; sitemap public canonical URLs resolve; no private URL exposure.

Requirements: BGH-BR-040, BGH-BR-041.

## AUD-24 [P1] Upload sanitization dependency requires security update review

Owner: backend-pro/redteam. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [composer.lock:1](G:/.web-projects/naveed-bhi/main-project/composer.lock:1); [app/Http/Controllers/AizUploadController.php:134](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/AizUploadController.php:134).

Observed: Lock pins enshrined/svg-sanitize 0.15.4 used by the SVG upload sanitizer. Current maintainer GHSA-9rjx-3jch-6vjf affects <=0.22.0 and lists 1.0.0 as patched. Earlier GHSA-xrqq-wqh4-5hg2 is explicitly marked false positive by its maintainer and is not counted as an active vulnerability.

Impact/limit: Lockfile affected-range match; installed/deployed reachability and actual exploit not verified.

Remediation: Evaluate compatibility and maintained patch at or beyond the currently applicable fixed release in a separate dependency scope; test actual output/serving context. Do not rely on the withdrawn older advisory.

Acceptance: Upgrade lock only in separate scope; sanitized output/browser serving tests reject advisory vectors.

Requirements: BGH-BR-038, BGH-BR-043.

## AUD-25 [P1] PDF renderer lock matches current chroot advisory range

Owner: backend-pro/redteam. Classification: DESIGN_DEFECT. Claim: SUPPORTED / STATIC_SOURCE.

Evidence: [composer.lock:1](G:/.web-projects/naveed-bhi/main-project/composer.lock:1); [app/Http/Controllers/InvoiceController.php:117](G:/.web-projects/naveed-bhi/main-project/app/Http/Controllers/InvoiceController.php:117).

Observed: dompdf/dompdf v3.1.0 matches maintainer GHSA-wvh6-f5jh-8gw4 affected <=3.1.5; patched 3.1.6. Invoice uses Dompdf and enables remote resources.

Impact/limit: Affected lock version is confirmed; installed/deployed path and attacker-controlled resource exploit are not executed.

Remediation: Review compatible patched renderer and restrictive resource policies in a separate dependency fix.

Acceptance: Synthetic local boundary/resource fixtures and authorized invoice rendering pass after compatible update.

Requirements: BGH-BR-038, BGH-BR-043.

## Historical finding reconciliation

- CMP-01 -> AUD-01: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-02 -> AUD-02: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-03 -> AUD-03: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-04 -> AUD-04: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-05 -> AUD-05: STATIC_RECONFIRMED_OLD_DYNAMIC_PROBE_NOT_REUSED.
- CMP-06 -> AUD-06: STATIC_RECONFIRMED_OLD_DYNAMIC_PROBE_NOT_REUSED.
- CMP-07 -> AUD-07: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-08 -> AUD-08: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-09 -> AUD-09: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-10 -> AUD-10: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-11 -> AUD-11: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-12 -> AUD-12: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-13 -> AUD-13: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-14 -> AUD-14: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-15 -> AUD-15: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.
- CMP-16 -> AUD-16: OPERATIONAL_UNKNOWN_RETAINED.
- CMP-17 -> AUD-17: STATIC_RECONFIRMED_WITH_CURRENT_HASHES.

CMP-05/06 old PHP probe receipts are historical, not current execution. CMP-14 current source-test PASS does not prove build or page parity. CMP-16 remains unknown operational evidence. Earlier graph six-table limitation is resolved in resumed intake (118 snapshot tables), without proving live schema.

## RedTeam execution contract for follow-up

Targets: synthetic local buyer/seller/admin identities, fixture DB, mocked provider/carrier, disposable upload storage. Attacker profiles: guest, Buyer B vs Buyer A, Seller B vs Seller A, replaying provider sender. Preconditions: demonstrated isolation and egress denial. No production, real keys, real charges, public maintenance execution or external attacks. Use hard duration/memory limits for parsing/upload probes; synchronized barriers and independent InnoDB connections for stock/refund/wallet races. Capture before/after DB state, HTTP status/body and provider event telemetry; exit 0 alone is insufficient. Cleanup must be evidenced. These experiments are planned, NOT_RUN.

## Complexity decisions

KEEP order grouping, catalog relations, scoped history/cancellation examples and wallet row-lock mechanism where verified. INVESTIGATE global Helpers concentration, duplicate FrequentlyBought/FrequentlyBrought service candidates, overlapping earning paths and both JS/inline cart handlers. Simpler alternative: one tested domain transition per earning event and one focus-aware drawer controller. Do not delete licensing, financial recovery or authorization boundaries merely for line reduction. No deletion is authorized by this report.

## Implementation increments

### M0: Reproducible isolated baseline

Dependencies: none.

Work: Identify source revision/hash snapshot; disposable InnoDB, synthetic buyers/sellers/admin, provider/mail/storage fakes, deny external network; separate source-assertion tests from integration coverage.

Exit evidence: Safe bootstrap cannot reach production; count collected tests; bind receipts to manifest; negative access and financial fixtures reproduce target defects.

Rollback/containment: Disposable environment only; destroy synthetic artifacts after evidence capture.

### M1: Access and privileged-surface containment

Dependencies: M0.

Work: Address AUD-01/02/09/18/19/20/21: pre-read object policies, no remote admin login, no public maintenance writes, subject-bound wallet and parameterized ranking.

Exit evidence: Guest/buyer/seller/admin access matrix; other-user IDs and malformed queries rejected without writes; legitimate routes retained.

Rollback/containment: Small per-boundary patches; keep access containment until verified replacement; no blanket rollback reopening exposure.

### M2: Approved merchant and exact allocation contracts

Dependencies: M0; business Q-008/011/012/015/016/017/020/037.

Work: Resolve contractual merchant/source/referrer; approved beneficiary and invoice authority; exact quantity/rounding/coupon/funding rules and immutable line terms. No bulk historical balance rewrite.

Exit evidence: Independent numerical oracles conserve buyer totals, merchant proceeds, funded discounts and partial refunds; supplier document terms survive profile edits.

Rollback/containment: Additive schema/snapshot rollout; read-compatible legacy handling; reconcile canonical monetary values before backfill.

### M3: Checkout, stock and payment recovery

Dependencies: M1; M2; provider Q-004/005/006/007; BGH-BR-058 capability evidence.

Work: All-group validation; atomic stock reservation; durable accepted checkout/payment references; authenticated correlated provider events; idempotency and unknown/late outcome recovery.

Exit evidence: Synchronized independent InnoDB last-unit/replay tests; second-seller failure produces no partial local commitment; amount/account mismatch cannot pay; late success leads to one fulfillment or controlled refund.

Rollback/containment: Restrict new affected payment attempts, preserve pending obligations/events; code rollback never reverses a remote charge.

### M4: Refund, earnings and reconciliation correctness

Dependencies: M3.

Work: Atomic refund allowance and seller funding-pending states; one approved entitlement transition; separate payment, earning, payout and remittance facts; owned reconciliation exceptions.

Exit evidence: Concurrent refund/dispute overlap stays within saved net allowance; repeated delivery credits once; post-payout funding shortfall stays visible; provider/bank/internal values reconcile.

Rollback/containment: Suspend new releases, retain append-preserved corrections and buyer claims; no destructive historical recalculation.

### M5: Usable catalog and shared frontend pilot

Dependencies: M1; M2.

Work: Review category evidence/templates; explicit technical filters/compare; select actual build entry; fix modal focus and form labels; scoped public metadata/schema/sitemap; preserve Blade contracts.

Exit evidence: Representative exact-model task; one rendered improved screen and repeatable buyer/seller workflow; keyboard/axe/AT, 320px/zoom, same-state views, deep links and metadata parity.

Rollback/containment: Page-level Blade fallback with preserved URLs/cart/session; avoid payment/schema changes inside visual patch.

### M6: Partner/RFQ and bounded identity expansion

Dependencies: M1; M2; relevant Q-018/019/022/023/024 decisions.

Work: Scoped capability grants and owned support/appeal; versioned quote conversion; legacy SKIN mapping and controlled import pilot. Financial graph automation requires separate approval.

Exit evidence: Expired/revised quote converts zero times; one accepted quote once; revoked parent/cycle tests reject; suspended partner obligations survive; public passport excludes confidential data.

Rollback/containment: Pilot allowlist/feature gate; preserve legacy references and accepted obligations.

### M7: Evidence-based release review

Dependencies: M3; M4; M5; applicable M6.

Work: Recheck exact source/artifact identities, application regressions, provider sandbox, advisory compatibility, accessibility, observability and restore drills; collect owners and bounded waivers.

Exit evidence: Every mandatory evidence obligation has current receipt; unresolved blocker => NO-SHIP; missing proof => INCOMPLETE; release authorization is tracked separately.

Rollback/containment: Approved containment and restore runbooks with measurable trigger and named owner.

## Human-owned decisions

Use the existing consolidated question register instead of reopening adopted principles: owners/delegations Q-001/002/036; provider capability Q-004/005 and BGH-BR-058; fiscal authority Q-008; pilot category/evidence Q-009/010; stock Q-012; coverage/staffing Q-013/014; refunds/funding Q-015/016; discounts/rounding Q-017/037; RFQ/partner grants Q-018/019; earnings Q-020/021; identity/pilot/disclosure Q-022/023/024; privacy/access Q-025/026; environment/migration/AT Q-027/028/029/030; operations/research/claims Q-031/032/033/034. No invented values or blanket approval.
