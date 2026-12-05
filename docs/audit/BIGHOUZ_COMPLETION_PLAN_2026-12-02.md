# Bighouz completion plan

**Planning baseline:** BRD v0.20, planning pack v0.1, technical requirements PDF, and current checkout at `a0eaa74d`. This plan sequences evidence and decisions. It does not mark open proposals as approved or authorize production changes.

**Progress update, 2 Dec 2026:** Phase 0 inventory and database-free checks are closed. Full clean-clone/database/browser/build reproducibility remains deferred. Phase 1 is closed as a decision and engineering-contract phase; see the [closeout](PHASE1_CLOSEOUT_2026-12-02.md), [37-question working decision register](PHASE1_WORKING_DECISIONS_2026-12-02.md), and [catalog contract](PHASE1_CATALOG_CONTRACT_2026-12-02.md). Provider, legal/tax, partner, service-capacity and release evidence remain capability-activation gates; this is not production readiness. See [Phase 0 report](PHASE0_BASELINE_2026-12-02.md) and the [Phase 1 evidence packet](PHASE1_LAUNCH_DECISIONS_2026-12-02.md).

**Phase 2 closeout, 2 Dec 2026:** The isolated suite passes **473 tests / 2,232 assertions / 0 failures / 0 errors**. Implemented: permission-gated deposit/package/refund/KYC decisions, scoped upload/cart/order/courier paths, explicit rejection states and seller payout amount/state checks. Legacy provider initiation/callback controllers, API offline order submissions and offline package submissions now fail closed; manual transfer and COD are omitted from API choices and the modern storefront checkout; that checkout now requires a configured enabled gateway on both controller and service boundaries. Phase 2 is **CLOSED for code remediation by the user's explicit direction to complete and proceed**, with release verification deferred. This does not assert production readiness. The actor×verb matrix, unrun KYC/refund feature routes, live staff role assignment, historical public receipts, wallet reconciliation, MySQL migration/restore, deployed API compatibility and Phase 0 clean artifact/browser/build checks remain blockers. See [Phase 2 audit and test evidence](PHASE2_AUTHORIZATION_AND_SENSITIVE_ROUTES_2026-12-02.md).

**Phase 3 initial status (2 Dec):** order and stock transition inventory only. Initial registered route families are captured in [Phase 3 inventory](PHASE3_ORDER_STOCK_INVENTORY_2026-12-02.md). First increment: enumerate customer/API/POS/seller/legacy order-create and stock mutation entry points; map shared services and invariants; write acceptance cases before behavior changes. Implementation remains gated on Phase 0 reproducible test infrastructure and the unresolved Phase 2 authorization matrix. No order or stock behavior changed in that initial transition.

**3 Dec nine-phase sprint update:** The [60-minute execution plan](../archive/sprints/NEXT_60_MIN_EXECUTION_PLAN_2026-12-03.md) records exact phase gates and three parallel read-only reviews. Phase 3 has 278 candidate routes and 16 acceptance cases; 109 actions remain untraced. Two bounded slices now have local routed SQLite evidence: seller API POS authorization/truthful failures, and admin fulfillment cancellation with transactional exact-variant restock/replay protection. An additive `commercial_stock_consumed` marker records only new checkout flows that actually decrement a seller-map pool. `tests/Feature/CustomerCheckoutTest.php` now asserts that marker and decrement, but that full checkout feature remains unrun here. Focused route files pass 7 tests / 46 assertions; the isolated suite passes 474 / 2,237. MySQL/InnoDB migration/concurrency and all other cancellation routes remain open. Review confirms Phases 4–8 retain provider, refund, catalog, operational and external incident evidence gaps. Phase 9 remains not ready due to the untracked skeleton/dirty artifact and missing clean-clone, DB restore, E2E, staging and sign-off evidence. No phase beyond the existing Phase 1 working contract and Phase 2 code-remediation closeout is newly closed.

**4 Dec Phase 0 execution update:** The [acceptance cases](PHASE0_MYSQL_MIGRATION_ACCEPTANCE_2026-12-04.md) now have a dated [execution receipt](PHASE0_MYSQL_MIGRATION_RECEIPT_2026-12-04.md). The current migration chain replays on disposable InnoDB (56 migrations), preserves a synthetic existing category row, and restores a synthetic backup. The isolated suite passes 720/6,325 with three PHP and one PHPUnit deprecation; clean archived `npm ci`/Vite build and route registration against the 118-table local schema reference pass. The migration-created schema is still incomplete (51 tables; 97 names from that local snapshot absent), and route listing fails there at missing `business_settings`. Phase 0 stays OPEN; empty-schema runtime, browser/E2E and authoritative schema baseline remain next gates. The ignored schema snapshot is not approved as a migration source.

## Phase gates

| Phase | Objective | Work and exit evidence | Dependencies |
|---|---|---|---|
| 0. Establish trusted baseline | Know what source and tests actually run | Reconcile current `git status`, tracked versus untracked files, clean-clone boot/build, migrations and the 268/1,878 baseline. Use a disposable isolated DB. Publish immutable command/commit receipts. No generated-asset cleanup until ownership is known. | Repo owner decides which untracked Laravel skeleton files belong in release source. |
| 1. Establish launch policy and evidence | Convert requirements into a bounded, safe Phase 1 implementation contract | **CLOSED as a policy/engineering contract.** The [closeout](PHASE1_CLOSEOUT_2026-12-02.md) freezes the working contract, records Q-001–037 dispositions, assigns each factual dependency an owner-role and activation evidence, and defines category-specific catalog schemas. Production readiness is not claimed; affected capabilities stay disabled until evidence gates pass. | Sponsor/Product plus the relevant Finance, Operations, Legal/provider, Security and Release owners at capability activation. |
| 2. Close authorization and sensitive reads | Ensure each actor can act only on owned/assigned objects | **CLOSED for code remediation by user direction, with release verification deferred. See the dated audit for exact blockers; legacy providers fail closed and Phase 3 begins with order/stock inventory only. No release readiness is implied. | Phase 0 clean DB/build/browser evidence remains a release gate. Business role policy from phase 1. |
| 3. Make order and stock transitions reliable | One accepted order outcome across all entry points | Map customer, legacy, API and POS writers. Align offer/merchant partition, order-line commercial and lineage snapshot, idempotency key, stock locking/reservation, multi-seller all-or-nothing behavior, cart preservation on failure and honest success response. Run independent InnoDB last-unit concurrency and fault/retry cases. | Phases 0–2. Approved stock owner and checkout rules. |
| 4. Prove payment and settlement | Prevent false-paid state and reconcile every rupee | Enable only an approved provider/method after current contract and sandbox evidence. Bind callbacks to gateway/reference/order/currency/amount, handle duplicate and out-of-order events, preserve unknown as pending, reconcile ledger and provider totals. Test commission tree, additive percentage/flat logic, reseller/store share, source amount, discount/shipping allocation and rounding with independent minor-unit oracle. | Approved provider, beneficiary and money decisions. Phase 3 order snapshot. |
| 5. Complete refunds and after-sales remedy | An accepted claim reaches a funded, reconciled outcome | Scope eligible line and remaining amount, reserve allowance atomically across refund/dispute cases, define seller/platform funding and recovery, execute approved provider action, reconcile unknown result, preserve shipping/warranty responsibility and expose customer-visible completion and appeal. | Phase 1 decisions and phase 4 provider/ledger contract. |
| 6. Finish catalog and identity pilot | Publish accurate offers with controlled lineage | Approve exact pilot facts/evidence checklists and reviewers. Validate source rights, canonical lock and correction, offer ownership, direct and marketplace imports, multi-hop lineage, cycle/revocation rules, legacy token compatibility, commercial snapshot and storefront truth. Implement deterministic patent-token extensions only to the approved subset. | Phase 1 rights/catalog decisions. Phases 2–4 money boundary for settlement-related lineage. |
| 7. Finish buyer and partner operations | Close QR, inquiry/quote, delivery and support scope | Verify dual storefront and B2B inquiry. Decide versioned quote and exactly-once conversion requirements. Verify store/product QR downloads if launch-required. Validate delivery zones/commitments, exception/loss workflows, support ownership and operational dashboards with realistic actors. | Approved PRD and operational owners. Phases 2–6. |
| 8. Security and external recovery | Resolve the historical search compromise report with accountable operators | Preserve current server/database evidence, scan deployed files and data with authorized operators, check GSC ownership/sitemaps, Merchant Center feeds and unexpected product URLs, rotate affected secrets, publish clean approved-catalog feed, verify removals/410 behavior. Keep incident facts and actions dated. | Owner access to hosting and Google accounts. Backup and incident authority. |
| 9. Release readiness | Establish a reproducible, reversible production release | Clean clone and asset build; migration rehearsal and rollback; staging smoke and browser/accessibility checks; provider sandbox and ledger reconciliation; backup restore drill; alerting/queue checks; support rota; reviewed release checklist and sign-off. Deploy only after accountable release approval. | All affected phase gates and named release owner. |

## Verification standard

For each requirement, keep five independent fields: adoption decision, code status, executed test evidence, operational evidence, and external approval. Use `NOT_RUN`, `BLOCKED`, or `OPEN` when proof is missing. A test name, source file, migration, ledger row, screenshot, or historical pass claim is not itself a current acceptance result.

Every money test should assert both expected beneficiary values and conservation. Every transition test should include unauthorized actor, invalid state, duplicate/replay and retry behavior. Every checkout test should include a second seller or second order group where applicable, stock shortage, and failure recovery. Financial values should use integer minor units or an explicitly approved decimal policy.

## Suggested first increments

1. Reconcile code artifacts and the contradictory PHPUnit baseline without touching the app database.
2. Phase 1 policy baseline is recorded. Carry its owner-dependent evidence gates into each affected capability; record approved amendments.
3. Begin Phase 2 authorization and sensitive-read proof only after the isolated Phase 0 harness prerequisites are safely satisfied.
4. Address proven authorization and checkout defects before expanding provider settlement.
5. Validate the exact split formula and refund boundary before payout/escrow activation.
6. Close the approved catalog, quote, QR and security recovery requirements in separately owned slices.
7. Run the complete release gate against a clean release artifact and staging evidence.

## Work that remains explicitly outside Phase 1

The PDF transcript summary names Shopify/WordPress integrations, AI assistants and Store ERP/CRM as future vision. Keep these deferred until separately approved. Full patent claims implementation is not a substitute for scoped product requirements or legal review.

## Cross-cutting workstream checklists

Run these checks in every phase that touches the corresponding surface. The phase owner records `PASS`, `FAIL`, `NOT RUN`, `BLOCKED`, or `NOT APPLICABLE`, links evidence, and states the reason for N/A.

### Product, business and requirements

- [ ] Every change links to BRD requirement ID(s), accepted decision(s), a flow/FRS contract and acceptance case.
- [ ] Adoption status is preserved. Distinguish user-delegated working decisions from named-owner approval; unresolved proposals remain nonbinding unless explicitly recorded as bounded working policy.
- [ ] Actor, beneficiary, merchant of record, source seller, customer remedy, data owner, exception owner and approver are explicit for the flow.
- [ ] Happy path, rejection, retry, timeout, cancellation, dispute, partial completion and recovery states are written down.
- [ ] Every externally visible promise (warranty, availability, delivery, refund timing, “verified”, escrow, authentic product) has an evidence source and responsible party.
- [ ] Phase 1 versus deferred scope is explicit. No new feature enters from an assumption or an old PDF code sample.

### Frontend, UX, accessibility and content

- [ ] Correct role sees the correct page, navigation, action and current state. Deep links and unauthorized pages behave safely.
- [ ] Loading, empty, validation error, server error, stale data, retry, success and disabled states are clear and truthful.
- [ ] Forms have labels, field-level errors, keyboard operation, focus order, visible focus, dialog focus return, sensible heading structure and accessible status announcements.
- [ ] Mobile reflow, zoom, contrast, touch targets and long translations are checked. Record actual axe/manual AT results before claiming conformance.
- [ ] Price, discount, tax, delivery, seller identity, stock, payment, refund and order statuses match server-calculated values.
- [ ] No privileged or personal data is embedded in Inertia props, page HTML, client bundles, logs, analytics, URLs or shared caches.
- [ ] Vue/Inertia and Blade surfaces both preserve required behavior while a migration is in progress. Check locale, auth, validation, back navigation and deep links.
- [ ] Asset manifest maps each rendered page to the expected built chunk. Production build works from tracked source without relying on stale public files.

### Backend, authorization and API

- [ ] Enumerate routes and API versions, middleware, authentication schemes, throttles, CSRF/signature protections and provider webhook exceptions.
- [ ] Every object read/write/download is scoped by customer, seller, courier, admin permission and assigned relationship as applicable. Test cross-tenant ID substitution.
- [ ] Validate inputs server-side, authorize before returning sensitive existence/data, and use explicit state-transition rules.
- [ ] API contracts specify status codes, schemas, pagination, filtering, versioning, idempotency, error behavior and compatibility. Never trust client role, owner, price, amount, paid state or lineage.
- [ ] External callbacks verify signature/authenticity, correlate account/event/reference/order/currency/amount, deduplicate, tolerate reordering and retain safe diagnostics.
- [ ] Error responses do not leak secrets, private documents, stack traces or another tenant's data. Logs redact tokens, payment data and personal information.
- [ ] Background jobs and queues have retry policy, unique/idempotent operations, dead-letter visibility, alert ownership and replay procedures.
- [ ] Rate limits and abuse controls cover login/OTP, search, inquiry, import, checkout, upload, refund, payout and public tracking.

### Database, migration and data quality

- [ ] Schema changes are additive where possible, portable to the supported MySQL/InnoDB baseline, indexed for actual query paths and constrained against duplicate or orphan state.
- [ ] Migration is tested from an empty database and from representative pre-change snapshots. Rollback or forward-repair behavior is explicit.
- [ ] No migration assumes that live data is clean. Backfill has dry-run counts, bounded batches, idempotency, checkpoint and recovery instructions.
- [ ] Foreign keys/unique constraints/precision/nullability/defaults reflect approved business invariants. Check collations, decimal/minor-unit choice, timezone and soft-delete behavior.
- [ ] Transactions lock rows in consistent order. Concurrency tests use independent connections and InnoDB, not only in-memory or nested test transactions.
- [ ] Read-after-write, deadlock retry, partial external side effect and unknown completion are accounted for.
- [ ] Historical orders retain immutable product, offer, merchant, SKU/lineage, currency, price, discounts, shipping, tax and settlement snapshots.
- [ ] Backup and restore are tested and measured. Data retention, deletion, privacy export and audit log access have named owners.

### Money, payments, refunds and settlement

- [ ] Recalculate from approved inputs on the server. Use integer minor units or an owner-approved decimal policy with explicit rounding and remainder allocation.
- [ ] Tests cover quantity 1 and multiple units, percentage and flat rates, category inheritance, additive seller rate, reseller share, store margin, coupon, shipping, tax and mixed-seller orders.
- [ ] Every scenario conserves buyer charge against discount/funder, tax, shipping, platform, source seller, reseller/store and refund/payout entries. Independent oracle does not call production calculation helpers.
- [ ] Payment method selection never implies payment. Gateway success is authenticated, amount/currency/reference-bound and exactly once.
- [ ] Paid, failed, cancelled, pending, unknown and reversed transitions remain distinct. Duplicate and out-of-order delivery cannot double-credit or misstate order status.
- [ ] Wallet debit/credit and ledger entries are atomic, attributable and unique per business event. Balance reconciles to immutable entries.
- [ ] Refund entitlement is capped by paid eligible net value after prior refund, dispute and allowance reservations. Concurrent claims cannot exceed the cap.
- [ ] Refund provider success, failure, pending/unknown and reconciliation are explicit. Approval, submission, processing, recovery and customer completion are not conflated.
- [ ] Payout amount is derived from eligible ledger lines. Pending/approved/paid reserves and rejected release behavior are tested under concurrency.
- [ ] No provider or escrow feature is enabled until signed applicable contracts, sandbox proof, reconciliation owner and production incident route exist.

### Catalog, lineage, SEO and discoverability

- [ ] Canonical fields have provenance, exact model/variant and units. Category checklists gate approval, and edits retain review/correction history.
- [ ] Offer price, stock, seller, shipping and discounts are current and attributable. Unavailable/unknown data are shown as such.
- [ ] Import requires approved/published source and permission. Direct and multi-hop token resolution reject self-import, duplicate, invalid, revoked and cyclic lineage.
- [ ] Token format and migration preserve existing public links. Hash/encryption claims are technically reviewed and are not presented as identity proof without validation.
- [ ] Canonical B2B inquiry and store/SKIN B2C pages resolve intentionally; no price/cart appears for an inquiry-only product unless an approved offer exists.
- [ ] QR destinations are canonical, seller-scoped and safe against tampering. QR downloads do not disclose private IDs or another seller's listing.
- [ ] Public pages have unique titles/descriptions/canonicals, correct robots/index directives, language alternates if applicable, useful 404/410 and no private cache leakage.
- [ ] XML sitemap and Merchant Center feed contain only eligible approved products/offers, use canonical URLs and reconcile item IDs/availability/price with visible pages.
- [ ] Structured data reflects visible verified facts. Do not fabricate ratings, review counts, warranty or seller authority.
- [ ] Search indexing and Japanese-spam recovery are checked against live Google properties by their owner. Robots.txt alone is not access control or removal evidence.

### Security, privacy and abuse

- [ ] Threat model covers account takeover, BOLA/IDOR, privilege escalation, mass assignment, CSRF, XSS, SQL injection, SSRF, upload/parser abuse, webhook replay, payment tampering, race conditions and denial of service.
- [ ] Admin, finance, payout and refund approval paths apply least privilege, separation of duties where required, step-up controls if approved, and immutable actor/time/reason audit history.
- [ ] Secrets, API keys, private keys, production env files, database dumps and customer data are excluded from source, reports, logs and manifests.
- [ ] Uploads use type/size/content controls, private storage, safe download authorization and malware scanning where required.
- [ ] Session, cookie, HTTPS/proxy, CORS, CSP and security headers are checked for the deployment topology.
- [ ] Dependency and source integrity checks have dated outputs. A scanner finding is triaged for exploitability and fixed/accepted by an owner.
- [ ] Security incident response has evidence preservation, backup, credential rotation, containment, recovery and communication owners.
- [ ] No destructive clean, reset, database mutation or live account changes without a separately approved, reversible operational procedure.

### Operations, analytics and support

- [ ] Named owner, backup and hours exist for orders, payments, refunds, delivery, disputes, KYC, security and release.
- [ ] Alerts cover failed jobs/webhooks, stuck pending payments/refunds/payouts, inventory errors, settlement imbalance, repeated auth failures and provider outages.
- [ ] Daily/periodic reconciliations compare order, provider, wallet, settlement, COD, remittance, refund and payout records with exception ownership.
- [ ] Runbooks define severity, escalation, customer messaging, retry limits, idempotent replay and when to stop processing.
- [ ] Support cases retain accountable owner, next update, linked order/refund remedy and appeal path where the approved policy requires it.
- [ ] Metrics have definitions, source of truth, baseline cohort, privacy controls and alert thresholds approved by owners.
- [ ] Recovery-time and recovery-point objectives are not invented. Record approved targets and exercise restore procedures.

### Phase sign-off record

For every phase, publish: requirement IDs; decisions and owners; changed paths/migrations; threat and data impact; exact test/build commands and output; environment and fixture identity; screenshots/API/database receipts where appropriate; failed and skipped checks; rollback/recovery path; and sign-off names/date. Phase completion means every required gate passes or has a named, explicit owner-approved deferral. It never means all remaining scope was implicitly waived.
