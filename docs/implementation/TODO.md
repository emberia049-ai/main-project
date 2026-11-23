# Bighouz implementation TODO

Updated: 23 November 2026 for the commerce milestone list only. Security increment history below is unchanged. Commerce status is qualitative and is not a production-readiness percentage. Evidence: `docs/audit/PHASE_1_EVIDENCE_PACK.md`.

Project: `G:\.web-projects\naveed-bhi\main-project`

This is the consolidated current work list. The numbered implementation reports preserve each increment's historical evidence; this file summarizes their latest combined status. Checked items mean the stated scoped change is implemented and covered by isolated tests, not that the entire module or production release is certified.

## Done

- [x] **Seller publish ownership:** sellers can publish/unpublish only their own products; denied requests do not mutate products.
- [x] **Seller feature ownership:** sellers can feature/unfeature only their own products; denied requests do not clear caches.
- [x] **Main seller product-update authorization:** owner authorization before validation and writes, with a direct-controller guard.
- [x] **Product identity protection:** update payloads cannot replace the product ID, owner or `added_by`, or redirect related writes to another product.
- [x] **Atomic main product updates:** product/category/stock/tax/related-product/translation writes share a transaction; injected stock-save failure rolls back the fixture state.
- [x] **Web/API/seller invoice and checkout-receipt download authorization:** scoped lookups precede private row hydration and rendering.
- [x] **Seller/source-partner document isolation:** only entitled individual orders and order lines reach seller documents; staff access uses `view_order_details`.
- [x] **Receipt rendering repair:** existing invoice template and installed Dompdf replace the missing receipt view/facade path.
- [x] **PDF response/resource controls:** private, no-store attachments; remote/PHP execution disabled; canonical local logos; SVG QR generation without Imagick.
- [x] **Purchase-history detail authorization:** active customer ownership before private reads and viewed-state writes.
- [x] **Purchase-history input handling:** malformed ciphertext/non-ID payloads fail before SQL; forged query IDs do not change the principal or target.
- [x] **Purchase-list detail links:** completed and pending lists use their selected individual order ID, preserving the current first-child detail behavior.
- [x] **Web/API address-book ownership:** edit/update/delete/location/default operations reject foreign addresses before private reads or mutations; lists and creation require an active principal.
- [x] **Self-service address creation:** owner is authenticated; another `customer_id` cannot be supplied to create addresses for another account.
- [x] **Transactional default selection:** validate target before resets, preserve other users' defaults, support repeated selection and roll back failed saves in the isolated fixture.
- [x] **Checkout/address-cart binding:** authenticated saved-address ownership, optional real Sanctum bearer handling, scoped API/web cart references and web address reads; guest shipping mutations require a server-session identity.
- [x] **Address deletion/cart consistency:** owned deletion clears own cart address references through the shared transaction boundary.
- [x] **Bounded InnoDB address proof:** four synchronized independent-process contention cases plus rollback/foreign-denial checks passed on a disposable MySQL instance; see report 06 for scope and client compatibility changes.
- [x] **Buyer refund intake ownership:** web/API submissions and buyer review pages scope the order line before private hydration, validation or writes; list/reason queries also require consistent buyer/order/line/seller references.
- [x] **Refund duplicate protection:** parent-order then line locks serialize intake; a retry returns the existing claim without overwriting its reason/status. Six synchronized InnoDB contention scenarios passed with and without a unique line key, plus four denial/rollback/replay cases.
- [x] **Saved-net monetary allowance boundary:** exact minor-unit reservations share one per-line ledger with chargebacks; pending/unknown/confirmed operations consume allowance, key replays cannot spend twice, and release requires the applicable decision/outcome evidence. Untracked historical claims block new spending until reconciled.
- [x] **Refund lifecycle safeguards:** approved-but-unfunded operations remain `funding_pending` with an owner reference; seller-specific amount/currency funding evidence, one durable original attempt and matching provider outcome evidence gate subsequent transitions. No HTTP evidence/snapshot writer or automatic payout was enabled.
- [x] **Refund policy and immutable allocation v1:** 14-day defect review baseline, protected exception/warranty review, exact PKR minor-unit merchandise/discount/tax/shipping components, deterministic largest-remainder allocation and immutable per-unit saved-net snapshots.
- [x] **Partial-quantity refund reservations:** web/API intake validates and stores reason code plus requested quantity; current-policy claims reserve only their persisted unit allocations without repricing retained units.
- [x] **Refund staff authority:** eligibility, funding, execution and appeal permissions are separate append-only decisions; funding/execution require earlier approvals and independent actors. Admin status is not a bypass.
- [x] **Safepay adapter boundary:** sandbox/production host allowlist, disabled-by-default production, merchant endpoint contract, idempotent submission and exact-operation reconciliation are implemented and mocked. No real credential/provider call or production activation occurred.
- [x] **Refund activation code wiring:** Raast-v1 raw-body webhook authentication, encrypted idempotent inbox, server-bound payment capture, trusted-source delivery evidence, out-of-band processing, independent-authority provider submission and exact-original-operation reconciliation are implemented. Both activation flags remain off.
- [x] **Privileged entry-point containment:** public remote activation/admin-login and GET demo/conversion mutation routes are removed; the legacy demo controller is 404 fail-closed against stale routes.
- [x] **API wallet payment authority:** authenticated subject binding, saved-order authoritative amount, exact debit, durable idempotency, transaction rollback and synchronized InnoDB overspend/replay proof are implemented.
- [x] **Payment method trust containment:** cash-counter/debit-card/credit-card labels no longer establish paid state without authenticated financial evidence.
- [x] **Delivery earning idempotency:** the authenticated fulfilment seller now drives one exact, atomic earning transition; seller/source/admin wallet credits are append-preserved and concurrent delivery replay credits once.
- [x] **Atomic checkout stock reservation:** web/API writers validate every physical line under deterministic locks before decrement, keep order/stock/cart writes in one transaction, preserve carts on failure and pass a synchronized last-unit InnoDB proof.
- [x] **Seller refund web/API review ownership:** own-claim list/reason/approval/rejection paths authorize before private hydration/validation/writes. Seller responses cannot set admin approval, close the buyer case or release monetary allowance. Missing seller web review pages/controllers are restored.
- [x] **Support ticket ownership:** customer/seller ticket reads, reply history and viewed-state updates require the active owner's scoped lookup; lists/creation use the same authenticated principal. Malformed encrypted targets fail without loading private tickets.
- [x] **Support reply authority/atomicity:** author comes from the authenticated request; reply/status/unread/private-file metadata changes commit together, with new private bytes removed on caught rollback. Existing staff view/reply permissions protect server paths; outgoing mail follows committed writes. Public media IDs are no longer accepted as new support attachments.
- [x] **Support rich-text safety:** new messages and historical customer/seller/staff/email rendering pass through a basic formatting allowlist; scripts, attributes, links and external resources are removed.
- [x] **New private support files:** direct multipart upload to a separate non-public local disk; ticket-authorized, no-store attachment downloads; MIME/count/size/path/integrity checks. Support forms and pages no longer generate public uploader/legacy attachment links.
- [x] **Support ownership and escalation:** first staff response assigns an owner; authorized staff can make audited handoffs and future UTC update commitments, or explicitly escalate with an owner, reason and next update. The staff queue highlights unassigned, overdue, escalated and missing/banned/wrong-role-owner cases; internal notes stay staff-only.
- [x] **Buyer refund web entry repair:** buyer routes now use a dedicated controller and three review templates; an additive migration creates the missing addon table only when absent. No production migration was run. Seller reviews are restored in report 08; admin addon routes remain pending.
- [x] **Isolated regression runner:** synthetic SQLite rows, guarded Composer loading and disabled network functions; real controller/service/routing, selected Blade and PDF checks.

Evidence reports:

1. [Seller visibility ownership](01_ACCESS_CONTROL_INCREMENT.md)
2. [Seller product updates](02_SELLER_PRODUCT_UPDATE_AUTHORIZATION.md)
3. [Invoice and receipt access](03_INVOICE_AND_RECEIPT_AUTHORIZATION.md)
4. [Purchase-history access and links](04_PURCHASE_HISTORY_AUTHORIZATION.md)
5. [Address-book ownership](05_ADDRESS_BOOK_OWNERSHIP.md)
6. [Checkout/cart binding and InnoDB proof](06_CHECKOUT_CART_ADDRESS_BINDING.md)
7. [Buyer refund intake ownership and duplicate proof](07_REFUND_INTAKE_OWNERSHIP.md)
8. [Saved-net allowance, refund lifecycle and seller reviews](08_REFUND_ALLOWANCE_AND_SELLER_REVIEW.md)
9. [Support ticket reads and replies](09_SUPPORT_TICKET_OWNERSHIP.md)
10. [Support content, private files and case progress](10_SUPPORT_CONTENT_FILES_AND_ESCALATION.md)
11. [Refund policy, immutable allocations and provider boundary](11_REFUND_POLICY_AND_TRUSTED_INTEGRATION.md)
12. [Refund provider activation wiring](12_REFUND_PROVIDER_ACTIVATION_WIRING.md)
13. [Privileged entry-point containment](13_PRIVILEGED_ENTRY_POINT_CONTAINMENT.md)
14. [API wallet authority and concurrency](14_API_WALLET_AUTHORITY.md)
15. [Payment-method trust containment](15_PAYMENT_METHOD_TRUST.md)
16. [Delivery earning idempotency](16_DELIVERY_EARNING_IDEMPOTENCY.md)
17. [Atomic checkout stock reservation](17_ATOMIC_CHECKOUT_STOCK.md)

## Partially done

| Phase | Status | What remains |
|---|---|---|
| M0: isolated baseline | PARTIAL | SQLite component/routing/template/PDF harness and disposable InnoDB address/refund/allowance/API-wallet/delivery-earning/checkout-stock proofs exist. Full application fixtures, activated provider ingestion, payment recovery, storage adapters and real browser journeys remain. |
| M1: access and privileged surfaces | PARTIAL | Selected seller/order/address/refund boundaries, privileged-entry containment and API-wallet authority plus support ownership, sanitized rendering, new private files and manual escalation are implemented. Refund admin surfaces, legacy public-file migration, independent appeals and remaining cart/order/product actions remain. |
| Commerce test coverage | PARTIAL | Selected defects have executable regressions, including concurrent refund/dispute allowance, API wallet debit/replay and delivery earning replay using synthetic verified inputs. Live funding/provider feeds, checkout stock contention and deployed middleware/provider behavior are not proven. |
| Invoice correctness | PARTIAL | Download access and selected rendering work. Monetary formulas, supplier history, accepted terms, visual parity and fiscal/business decisions remain. |
| Design system adoption | PARTIAL | Shared tokens/buttons/cards load in storefront, seller and admin shells. Equipment-family and identity Vue components use the shared layer; the patent-to-UI map is in `docs/design/PATENT_TO_PRODUCT_UI.md`. A Vite config and isolated Inertia client entry now exist. Adapter/root integration, dependency-lock resolution, route-backed pages and rendered parity remain. |

## Commerce & patent Phase-1 (parallel track)

Business rules and gap matrix: `docs/BIGHOUZ_LOCKED_BUSINESS_RULES.md`, `docs/BIGHOUZ_REQUIREMENTS_GAP_MATRIX.md`, `docs/COMMERCE_PATENT_ROADMAP.md`. EL5 visual QA: `docs/BIGHOUZ_MASTER_REQUIREMENTS_EL5.md`.

- [x] **M1 core:** `CommissionResolverService`, category additive + tree walk, approve gate in category mode, `OrderController` split, PHPUnit `CommissionResolverTest`. Implemented. Full PHPUnit suite passed on 2026-11-24: 42 tests, 189 assertions, exit code 0.
- [x] **M1 finish:** Seller product list preview math; auto-snapshot commission on product create; `CommissionController` fallback uses `CommissionResolverService`.
- [x] **M2 code:** Commercial fields, import, edit routes, and cart/checkout reads are on `master` (`0f9fa50e`). Tracked migration: `database/migrations/2026_11_11_140000_add_seller_map_commercial_prices.php`. Database application and the named test subset are still open. Do not re-implement.
- [x] **M3 split math:** Lineage and `PlatformLedger` settlement math are on `master` (`f037683a`). Live wallet settlement on paid-and-delivered orders is not certified.
- [x] **M4 SKIN flow:** Dual PDP, QR, and paste-SKIN code are on `master` (`523e5340`). The no-SKIN inquiry-versus-cart rule needs a human decision before any behavior change.
- [ ] **M5:** Deterministic SKIN v2 behind a feature flag. Not started.
- [ ] **M6:** Google hack runbook execution (`docs/BIGHOUZ_SECURITY_GOOGLE_HACK_RUNBOOK.md`). Not started.
- [x] **M7 UI structure:** Slim marketplace `Index.vue` (157 lines) is on `master` (`57a9a8a5`, `0a930e21`). Unused homepage payloads and browser QA remain. See `docs/homepage-spec-traceability.md`.

## Next implementation work

Keep each item bounded, reproduce the defect with synthetic fixtures, apply its fix, and run the relevant negative and legitimate-path tests.

- [x] **P0 — Refund policy and trusted integration code boundary:** report 11 implements policy v1, immutable deterministic allocation production, partial-quantity reservations, independent staff authorities and a fail-closed Safepay adapter. Synthetic SQLite and synchronized InnoDB proofs pass. No production activation/backfill was performed.
- [ ] **P0 — Refund production activation:** report 12 implements the fail-closed authenticated webhook/capture/delivery/submission/reconciliation code boundary. Remaining gates are Safepay merchant onboarding and exact rail contract, real sandbox certification with issued credentials and certified payload paths, deployment-specific checkout/carrier call-site integration, reviewed production migration/restore, monitoring ownership and jurisdiction-specific legal approval. Both adapters remain disabled.
- [ ] **P0/P1 — Refund admin surfaces:** seller web/API reviews are restored and scoped. The admin web addon controller/configuration/payout routes remain missing. Connect protected approval/appeal/funding/execution screens to report 11's authority service; never substitute an unrestricted admin/staff bypass.
- [ ] **P0 — Remaining cart/guest integration:** review other body-ID cart operations and checked-status mutations; integrate secure guest sessions/capabilities for stateless clients. Selected saved-address/checkout boundaries are implemented in report 06.
- [x] **P0 — Privileged entry points:** report 13 removes the implicit admin-login callback and public maintenance routes, with a controller-level stale-route denial.
- [x] **P0 — API wallet boundary:** report 14 binds the authenticated principal and saved order total, adds exact locked/idempotent debit, rollback tests and two synchronized InnoDB cases.
- [x] **P0 — Delivery earning transition:** report 16 consolidates the two credit paths behind authenticated seller scope, exact saved amounts, one atomic append-preserved ledger and synchronized InnoDB replay proof.
- [x] **P0 — Checkout stock atomicity:** report 17 adds all-group deterministic locking, one order/stock/cart transaction, failure cart preservation and synchronized last-unit contention proof.
- [ ] **P0/P1 — Remaining support release work:** inventory and safely migrate/revoke legacy public attachment copies after reviewing catalog/shared references, storage/CDN caches and general uploader/download endpoints. New support files are private in report 10; old public copies were not deleted or certified private. Independent appeal authority/workflow, staffed schedules, automated escalation notifications, permission-revocation ownership review, retention/malware/quota controls and full deployment/browser verification remain.
- [ ] **P0/P1 — Remaining account boundaries:** re-order and digital-download access; API purchase-history edge cases; seller/admin order details. Support ticket owner reads/replies and existing staff view/reply gates are implemented in report 09.
- [ ] **P0/P1 — Remaining product actions:** edit/delete/import/bulk routes and digital/API/auction/wholesale updates; field permissions and complete input allowlists.
- [ ] **P1 — Search query safety:** parameterize ranking inputs and test malformed/hostile values.
- [ ] **P0 prerequisite — Expand isolated runtime:** full application bootstrap, provider/mail/storage adapters and payment recovery suites. Disposable address, refund, API-wallet, delivery-earning and checkout-stock InnoDB suites now exist.
- [ ] **P0 — Financial contracts and arithmetic:** exact money/quantity/commission rules, deterministic discount allocation, approved roles and immutable accepted terms.
- [ ] **P0 — Checkout/payment/stock:** local all-group validation and atomic stock/order/cart commitment are implemented in report 17. Authoritative provider evidence, durable checkout/payment attempts, successful-request replay idempotency and late/unknown recovery remain.
- [ ] **P0 — Earnings/refunds/reconciliation:** delivery earning entitlement and refund allowance/funding code boundaries are implemented; cancellation reversals, actual payout/remittance boundaries and owned production reconciliation exceptions remain.
- [ ] **P1 — Catalog/frontend:** reviewed facts and launch categories, filters/compare, build pipeline, one usable page pilot, keyboard/accessibility and SEO.
- [ ] **P1/P2 — RFQ/partners/identity:** permissioned grants, accepted quote version/conversion and separately approved identity/financial expansion.
- [ ] **Release — Full verification:** real application/browser flows, deployed guards/roles, independent InnoDB contention, provider sandbox, dependency compatibility, monitoring and restore drills.

Business/provider/owner decisions from the planning register must be resolved for dependent work. No invented commercial rates, tax authority, service regions or provider guarantees. No historical balance rewrite is included.

## Complete audit finding tracker

Pending below means no completed remediation is recorded in the implementation increments. It is not a fresh runtime reproduction of every original finding.

| Audit ID | Priority | Area | Current tracked status / remaining action |
|---|---|---|---|
| AUD-01 | P0 | Invoice authorization | Scoped download fixes implemented; full application/middleware and browser validation pending. |
| AUD-02 | P0 | Cross-account object access | PARTIAL: seller visibility/update, customer history detail, address books and selected checkout/address-cart boundaries done; remaining cart/account/product/order boundaries pending. |
| AUD-03 | P0 | Payment trust | PARTIAL: report 15 removes method-label-to-paid behavior. Provider callback authentication, exact amount/account correlation and late-result recovery remain. |
| AUD-04 | P0 | Checkout atomicity/stock | DONE for local web/API checkout in report 17: all-group deterministic locks, atomic order/stock/cart writes, failure preservation and synchronized last-unit proof. Provider recovery/idempotency remains under AUD-03/payment work. |
| AUD-05 | P0 | Commission precision | Pending: quantity conventions and exact arithmetic with independent oracles. |
| AUD-06 | P0 | Delivery earnings/wallet API | DONE for seller-triggered paid delivery in report 16: one exact atomic/idempotent transition with authenticated actor and synchronized replay proof. Cancellation reversal and other status entry points remain separate scope. |
| AUD-07 | P1 | Coupon allocation | PARTIAL: policy-v1 merchandise weighting and deterministic largest-remainder rounding are implemented for refund snapshots; campaign sponsor accounting and broader checkout persistence remain. |
| AUD-08 | P0 | Merchant/source partition | Pending: consistent merchant/source mappings and saved accepted terms. |
| AUD-09 | P0 | Refund ownership/allowance | PARTIAL: buyer/seller scope, duplicate intake, exact saved-net/chargeback conservation, policy-v1 quantity allocation, immutable snapshot production, independent authority and fail-closed Safepay adapter are tested. Live provider/funding ingestion, admin/appeal screens and real execution remain disabled. |
| AUD-10 | P1 | Supplier invoice history | Pending: supplier-specific documents and immutable historical terms; download guards alone do not resolve it. |
| AUD-11 | P2 | SKIN lineage | Pending: approved identity/version/parent/revocation pilot; financial expansion separately gated. |
| AUD-12 | P1 | Managed RFQ | Pending: owned quote versions, acceptance and one-time order conversion. |
| AUD-13 | P1 | Catalog facts/compare | Pending: reviewed category evidence, attributes, filters and technical compare. |
| AUD-14 | P1 | Frontend build/migration | Pending: actual build entry, dependencies and incremental Blade/Vue parity. |
| AUD-15 | P1 | Support ownership/escalation | PARTIAL: owner reads/replies, staff gates, sanitized new/historical content, new private files, named case owners, UTC next updates and audited manual escalations implemented. Legacy public-file migration, independent appeals, operational notification/staffing and deployed verification remain. |
| AUD-16 | P1 | Operational/provider readiness | Unverified: enabled provider capabilities, owners, staffing/coverage and operations evidence. |
| AUD-17 | P0 | Commerce test evidence | PARTIAL: isolated regressions and bounded InnoDB address/refund/allowance/API-wallet/delivery-earning/checkout-stock contention proofs exist; full application and trusted financial/provider payment recovery remain. |
| AUD-18 | P0 | Activation/admin session | DONE in report 13: remote activation/admin-login surface removed; stale controller invocation fails 404. |
| AUD-19 | P0 | Public maintenance writes | DONE in report 13: identified public GET mutation routes removed and stale controller invocation fails closed. |
| AUD-20 | P0 | API wallet authority | DONE for API order wallet payment in report 14: principal/saved-total binding, exact locked debit, idempotency and synchronized contention proof. Other wallet admin/recharge surfaces remain separate review scope. |
| AUD-21 | P1 | Search SQL ranking | Pending: parameterized ranking and adversarial input fixtures. |
| AUD-22 | P1 | Drawer accessibility | Pending: focus placement/containment/restoration and keyboard/AT checks. |
| AUD-23 | P1 | SEO/assets | Pending: truthful public metadata/schema/sitemap, private-route policies and rendered validation. |
| AUD-24 | P1 | SVG sanitizer dependency | Pending: current compatibility/advisory review and bounded security update with regression fixtures. |
| AUD-25 | P1 | PDF dependency advisory | Pending: patched dependency compatibility and boundary/resource tests; renderer restrictions do not replace the dependency fix. |

## Remaining roadmap phases

These M2–M7 labels are the audit roadmap in `docs/audit/03_FINDINGS_AND_ROADMAP.md`. They are not the commerce patent milestones in the section above. Do not use this list to rebuild seller-map, lineage, SKIN, or the M7 homepage.

- [ ] **M2:** approved merchant, beneficiary, invoice, funding and exact allocation contracts.
- [ ] **M3:** checkout, stock and payment recovery; depends on M1/M2 and provider/source decisions.
- [ ] **M4:** refunds, earnings and reconciliation; depends on M3.
- [ ] **M5:** catalog and shared frontend pilot; depends on relevant access/data contracts.
- [ ] **M6:** RFQ, partner grants and bounded identity pilot; depends on approved decisions.
- [ ] **M7:** release review using current application, provider, browser, restore and operational evidence.

## Latest verification and limits

- Latest executed full isolated suite: **371 tests, 1,682 assertions passed**, with no reported deprecations. Reports 13-17 add privileged-entry containment, API wallet exact/idempotent payment, payment-method trust containment, delivery earning idempotency and atomic checkout stock. Real selected controllers/services/templates and local private files are exercised; permission/provider results are fixtures. Production middleware/provider/browser behavior is not certified.
- Wallet InnoDB receipt: **2 synchronized independent-process cases passed** for overspend denial and same-key replay; all four fixture tables were InnoDB and cleanup completed. See [14_innodb_wallet_receipt.json](proof/14_innodb_wallet_receipt.json).
- Delivery earning InnoDB receipt: **2 independent connections simultaneously waited on the same line and converged**, with exactly one seller/source/admin entitlement each, exact wallet balances, six InnoDB tables and complete cleanup. See [16_innodb_delivery_earning_receipt.json](proof/16_innodb_delivery_earning_receipt.json).
- Checkout stock InnoDB receipt: **2 independent connections simultaneously waited on the same last-unit row**; exactly one committed, the loser left no order marker, stock reached zero, all tables were InnoDB and cleanup completed. See [17_innodb_checkout_stock_receipt.json](proof/17_innodb_checkout_stock_receipt.json).
- Current support output/source receipt: [10_support_regression_receipt.json](proof/10_support_regression_receipt.json), with [captured command output](proof/10_support_regression_output.txt). Support migrations ran only in synthetic SQLite; no real concurrent InnoDB support proof or production migration/deployment ran.
- Saved-net allowance/allocation InnoDB receipt: **14 cases passed**, including **12 synchronized independent-process pairs** covering partial refunds, refund/dispute overlap, replay, seller/buyer partitions, intake overlap, unknown results, release, funding, confirmation and concurrent immutable snapshot issuance; event rollback and unreconciled-history denial also passed. Inputs/evidence are synthetic, not a verified production feed.
- Refund InnoDB receipt: **10 cases passed**, including 6 synchronized contention scenarios with two engine-confirmed waiting connections each; both fresh unique-key and preserved legacy no-unique-key tables were exercised.
- Address InnoDB receipt: **6 cases passed again**, including 4 synchronized contention scenarios, after extracting the shared lock-barrier helper. Both runs removed their fixture database/user, server and data directory.
- Report 08's receipt stores current hashes for its covered files; hashes and cleanup flags were checked after execution. Reports/receipts 06/07 preserve their historical evidence; later increments change some covered files.
- SQLite tests alone do not prove locking. The executed InnoDB proofs cover selected address, refund, API-wallet, delivery-earning and checkout-stock operations. Real funding/provider ingestion and payment recovery race safety remain unverified. Isolated routes do not prove deployed middleware; selected template tests do not prove every screen/layout.
- No production deployment, production DB read/migration, real charge or historical balance rewrite has been performed. The refund migrations ran only in synthetic SQLite and disposable MySQL fixtures. The internal entitlement producer and provider adapter are not wired or enabled against production; no automatic payout was enabled.
- M0/M1 remain partial. Test counts are not a project-completion percentage or a production-readiness certificate.

## Source documents and paths

- This checklist: `G:\.web-projects\naveed-bhi\main-project\docs\implementation\TODO.md`
- Implementation reports: `G:\.web-projects\naveed-bhi\main-project\docs\implementation`
- Audit findings/M0-M7 roadmap: `G:\.web-projects\naveed-bhi\main-project\docs\audit\03_FINDINGS_AND_ROADMAP.md`
- Requirements/evidence: `G:\.web-projects\naveed-bhi\main-project\docs\audit`
- Prioritized IMP backlog: `G:\.web-projects\naveed-bhi\Bighouz_Implementation_Comparison_v0.1\03_PRIORITIZED_IMPLEMENTATION_BACKLOG.md`
- Draft planning pack: `G:\.web-projects\naveed-bhi\Bighouz_Planning_Pack_v0.1`
- Current BRD baseline used by the audit: `G:\.web-projects\naveed-bhi\01_BRD_v0.20.md`

Maintain this checklist after each completed increment; keep historical reports intact and link new evidence. Mark an item done only for its implemented, verified scope.
