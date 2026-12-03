# Phase 1 working decision register

**Date:** 2 December 2026
**Authority:** The user explicitly delegated business and technical choices to evidence in the project documents, with expert judgment where evidence is silent. This register records those choices as **user-authorized working decisions**, not as a claim that named company officers, lawyers, providers, merchants, or regulators supplied facts or approvals.
**Baseline:** BRD v0.20 and its accepted registers; the Master Technical Requirements PDF and embedded transcript; Planning Pack v0.1, especially its 37-question register; current Phase 0 evidence.
**Scope:** Decisions Q-001–Q-037 for Phase 1 planning and safe implementation boundaries. Canonical BRD/register files and the versioned Planning Pack remain untouched.

## Decision rule

1. Preserve already adopted BRD decisions. A question that repeats an adopted rule inherits that rule; it does not reopen it.
2. Adopt conservative, reversible product and engineering policy where the documents support it or a safe default is needed.
3. Do not fabricate names, contracts, tax rules, rates, beneficiaries, supported regions, supplier facts, service capacity, or measured targets. Where such a fact is absent, the working decision is to keep the dependent capability disabled or the promise unpublished until evidence exists.
4. Treat implementation state, runtime proof, operational readiness, and external authorization as separate gates. A working policy decision never turns code or operations green by itself.
5. A later named accountable owner can amend any working decision through a dated decision record with affected requirement IDs and evidence.

## Decisions

| ID | Working decision | What remains fact/evidence dependent | Gate / affected scope |
|---|---|---|---|
| Q-001 / DEC-016 | Use six accountable functions: Sponsor, Product, Operations/Support, Finance, Engineering, and Release. Compatible functions may be combined only when sensitive approval independence is preserved; finance and appeal decisions require a separate reviewer. | Actual names, backups, delegated scope, escalation contacts. | No spending, production release, finance approval, or appeal authority until named. |
| Q-002 | Review risk by affected owner; record the decision, impact, mitigation, expiry, and rollback. Do not invent numeric spending or risk-waiver limits. | Named approvers, alternates, numeric limits, release/rollback authority. | No spend or risk waiver without recorded authority. |
| Q-003 / DEC-017 | First outcomes: catalog completeness, exact-model discovery, eligible enquiry/purchase completion, and owned after-sale outcomes. Instrument a reproducible baseline before setting targets. | Cohort, observation window, numeric targets, budget, and business owner. | Instrumentation may be designed; no target or performance claim until baseline is approved. |
| Q-004 | Select no payment provider by name. Enable no provider collection until the actual arrangement proves marketplace collection, seller beneficiaries, mixed-seller charging, refunds, and reconciliation. | Signed merchant/provider agreement and applicable legal/Finance review. | Provider payment remains disabled. Candidate names in research are not selections. |
| Q-005 | Provider adapters must authenticate callbacks, correlate event/account/reference/order/currency/amount, deduplicate, support inquiry/reconciliation, and keep uncertain outcomes pending with an owner. | Current provider-specific signature, retry, partial-refund, idempotency, inquiry, and sandbox semantics. | Adapter cannot be enabled before official contract plus sandbox receipts and reconciliation proof. |
| Q-006 | Manual transfer is disabled until Finance approves eligible scope, beneficiary, reference matching, reviewer, and reconciliation owner. A receipt upload is evidence submitted for review, never payment confirmation. | Beneficiary arrangement, eligible orders, secure operational procedure and named reconciler. | No transfer-based order is marked paid from user-submitted material alone. |
| Q-007 | COD is disabled until route/SKU/value eligibility, collector authority, remittance, returns, discrepancy handling, and reconciliation are approved. | Carrier/merchant contracts, coverage, limits, and named Operations/Finance owners. | COD collection, remittance, and payout remain distinct. |
| Q-008 | Keep supplier-specific invoice, order overview, and payment receipt as different documents. Generate an invoice only under seller issuance authority and reviewed fiscal rules. | Jurisdictional tax/withholding rules, numbering/timing, correction rules, seller authority. | No tax rate, legal invoice claim, or invoice issuance policy is invented. |
| Q-009 | Prioritize panels, inverters, and batteries as initial product families. Do not publish a launch catalog based on family names alone. | Exact SKUs/models, evidence sources, reviewers, accessories, supply and rights. | Category publication waits for an approved SKU/evidence checklist. |
| Q-010 | Require common identity and provenance fields plus category-specific required/conditional facts, explicit units and conditions, revision history, and reviewed conflict handling. | Final per-category field templates, source hierarchy, reviewer and correction SLA. | Incomplete/conflicted facts block the affected listing or are shown as unknown. |
| Q-011 | The merchant owns the price of its offer. A partner override exists only when explicitly scoped, authorized by agreement, attributed, and auditable; role labels confer no blanket override. | Actual partner grants/contracts and permitted bounds. | No unauthorized repricing; preserve the accepted merchant pricing model. |
| Q-012 | Inventory follows its designated authority. Do not duplicate one shared stock pool into multiple offers. Reserve the authorized pool atomically before order commitment; stale or unknown stock cannot be presented as committed. | Actual source contracts, shared-pool allocations, freshness/expiry values and adapter capabilities. | No stock commitment until the source and race-safe reservation semantics are verified. |
| Q-013 | Advertise only explicit, owner-approved delivery and service allowlists. Do not imply nationwide, heavy-item, battery, reverse-logistics, or installation coverage without evidence. | Actual supported addresses/routes, constraints, carriers and service owners. | Out-of-area service is rejected or clearly unavailable, not guessed. |
| Q-014 | Publish only staffed channels and hours with an escalation owner. Distinguish automated acknowledgement from human response; derive dispatch, transit, and response promises from demonstrated capacity. | Roster, calendar, timezone, route windows and measurable targets. | No unsupported delivery or support SLA. |
| Q-015 | Preserve the terms shown and accepted at purchase, require reasoned case decisions and independent appeal, and do not promise blanket freight refunds. | Category/reason windows, warranty obligor, shipping remedy, legal terms and appeal authority. | Paid remedies stay disabled where purchase-time terms or responsible party are missing. |
| Q-016 | Preserve the adopted seller-funded third-party refund direction. Do not voluntarily advance Bighouz funds for seller default. Keep an approved but unfunded obligation visible as funding-pending with an owner. | Funding route, deadlines, recovery authority, and distinct first-party obligations. | Refund request, approval, funding, provider completion and customer completion remain separate. |
| Q-017 | Preserve the adopted proportional allocation across eligible merchandise after item discounts, excluding shipping and tax. Keep undefined freight splits and promotions disabled; never stack or transfer subsidy loss by assumption. | Tariffs, combined-shipment refunds, stacking/caps, campaign funder and tax treatment. | Only funded and configured promotions may affect checkout. |
| Q-018 | Support a managed, versioned quote path for the B2B enquiry flow. A material revision requires fresh buyer acceptance. No stock hold, credit, tender, or negotiation authority is implied by a quote. | Expiry values, assigned sales owners, negotiation bounds, and any source-authorized stock hold. | Quote conversion must be explicit and exactly-once; no inventory promise absent a verified hold. |
| Q-019 | Keep Store distribution, Seller supply/merchant, and Brand governance capabilities separate and least-privileged. Activate no partner on role label alone. | Actual identities, contracts, evidence, individual grants and suspension owners. | No partner imports, stock writes, invoice rights, order access, or payout until its grant is verified. |
| Q-020 | Keep merchant proceeds, platform fees, and partner/reward earnings separate. Existing accepted commission rules remain authoritative; do not create new reward rates, beneficiaries, or attribution rules. | Any additional fee/reward program, funding pool, rate, precedence, participant terms, tax review. | New earnings program stays disabled until fully funded and approved. |
| Q-021 | Keep pending, payable, initiated, paid, failed, and unknown states distinct. Never treat an internal ledger state as a bank transfer. | Payout schedule/minimum/fees, reserves, refund-after-payout recovery and provider route. | No automatic external payout without approved rail and reconciled proof. |
| Q-022 | Audit existing identifiers/schema before a cutover. Preserve legacy references; use versioned identity rules, uniqueness constraints and concurrency-safe cycle/revocation enforcement for any approved graph expansion. | Exact normalization/token algorithm, permissions, migration map, collision evidence and source-owner approval. | No bulk rewrite or identity cutover before mapping and recovery plan. |
| Q-023 | Keep legacy identity records addressable. Limit any new SKIN/source integration to a small, reversible pilot after partner rights, schema mapping and negative tests pass. | Named pilot sources/partners, exceptions, migration boundary and owner approval. | No broad import or destructive cutover. |
| Q-024 / DEC-019 | Default public passport data to a reviewed allowlist of product facts and approved documents. Exclude personal/buyer data, private ancestry, contract prices, private identifiers and earnings. Partner views require authenticated scoped grants. | Exact field allowlists, identity wording, revocation behavior and legal/content review. | No public financial relationship graph or authenticity guarantee. |
| Q-025 | Minimize personal/evidence/log data and restrict access by purpose and owner. Preserve records needed for lawful financial/accountability duties while honoring an approved retention schedule. | Jurisdictional basis, retention periods, export/deletion policy and accountable privacy owner. | Do not invent retention years or expose/export data without an approved process. |
| Q-026 | Enforce actor/object/action-scoped authorization, least privilege, and independent maker-checker for sensitive beneficiary/financial changes. | Actual roles, authentication/recovery/session policy, privileged access and named reviewers. | Privileged workflows require verified policy and negative cross-tenant tests. |
| Q-027 | Use isolated staging with synthetic data, provider mocks or approved sandboxes, and restricted egress. Require a restore rehearsal and incident ownership before release. | Hosting choice, staging access, backup schedule, queue/scheduler operators and on-call coverage. | No production connectivity or credentials in ordinary verification. |
| Q-028 / DEC-018 | Preserve existing working URLs, roles, data, order history and side effects. Migrate incrementally behind mapped route-to-owner-to-service-to-data-to-view evidence; do not couple a cosmetic migration to checkout/payment changes. | Actual workflow inventory and the lowest-risk pilot chosen after mapping. | No migration selection or replacement until compatibility and fallback are evidenced. |
| Q-029 | Treat Phase 0’s dated inventory as the baseline evidence; verify actual lockfile/runtime/schema/build/bootstrap details at the point of each implementation. Declarations and local files are not clean-clone proof. | Full installed-version/schema inventory and clean-clone reproducibility remain incomplete. | Clean-clone, migrations and build claims remain unverified per Phase 0 report. |
| Q-030 | Adopt WCAG 2.2 AA as the design/verification target for enabled journeys. Include keyboard, screen reader, zoom/reflow and responsive checks. | Supported locale, browser/device and assistive-technology matrix from audience/Product. | Do not claim conformance until actual manual and automated evidence exists. |
| Q-031 | Use consent-based buyer and professional-seller research to test model assumptions before claiming demand or market size. | Participants, recruitment owner, budget, sample and consent protocol. | No market-size or demand claim from the planning pack alone. |
| Q-032 | Measure representative workload, latency, availability and restore behavior before setting SLO, RPO or RTO numbers. | Approved workload profile and Product/Engineering/Operations targets. | No service-level claim until measured and approved. |
| Q-033 | Public compatibility, authorization, warranty, authenticity, service and brand claims require traceable evidence; Legal reviews regulated or contractual claims. | Named copy approver, exact approved wording and supporting evidence. | No blanket “official”, “verified”, “authentic”, “nationwide” or “guaranteed” claim without substantiation. |
| Q-034 | Start security and integration checks with synthetic fixtures in isolated staging. External/live testing requires written system scope, authorized accounts and provider permission. | Approved test scope, environment, accounts and third-party permission. | No live external tests outside authorized scope. |
| Q-035 / DEC-020 | Defer live escrow and conditional custody from initial scope. Internal wallet/ledger states do not imply custody, escrow, or guaranteed release. Reopen only with qualified legal/provider review and a supported signed arrangement. | Any future qualified sponsor, provider, legal opinion, custody/beneficiary rules and operational proof. | Escrow language and affected workflows remain disabled. |
| Q-036 | Adopt the safe working policies in this register for planning and isolated implementation; retain BRD v0.20 decisions and scope as authority. Treat Planning Pack release slices as a roadmap, not blanket release approval. | Named owner review for amendments, release sign-off and any change to baseline scope. | Only independently gated, evidenced slices may proceed; no broad production authorization. |
| Q-037 | Use currency-aware integer minor units for monetary calculations, explicit currency per transaction, deterministic versioned rounding, and independently tested conservation/remainders. Keep subsidy, tax, withholding and fee-refund accounting separate. | Applicable tax/withholding rules, rounding convention for each currency/provider, subsidy funder and accounting sign-off. | No tax amount, cross-seller loss transfer, or monetary policy is invented. |

## Decision graph

```mermaid
flowchart TD
    A[BRD v0.20 and accepted decisions] --> B[Preserve adopted rules]
    C[Planning Pack proposals and 37 questions] --> D[Apply delegated working judgment]
    B --> E[Phase 1 working policy]
    D --> E
    E --> F{Needs real-world or regulated evidence?}
    F -->|No| G[Implement in a bounded slice]
    F -->|Yes| H[Keep dependent capability disabled or promise unpublished]
    H --> I[Collect named owner, contract, legal, provider, or operating evidence]
    I --> J[Update canonical decision record]
    J --> G
    G --> K[Code verification]
    G --> L[Operational verification]
    K --> M[Release gate]
    L --> M
    M --> N[Owner-authorized release]
```

## Phase 1 verification checklist

- [ ] Every Q-001–Q-037 row is present in the worksheet and maps to this register.
- [ ] Adopted BRD rules are inherited rather than silently reopened; proposals remain distinguishable from baseline decisions.
- [ ] Each fact-dependent item has an explicit safe state and an evidence owner/type; no names, prices, rates, tax rules, providers, regions or SLAs are fabricated.
- [ ] Q-004–Q-007, Q-020–Q-021 and Q-035 cannot enable money movement or imply payment/custody without the listed gates.
- [ ] Q-008, Q-015, Q-025 and Q-033 do not assert legal, tax, privacy or warranty obligations without qualified review.
- [ ] Q-009–Q-014, Q-018–Q-019 and Q-022–Q-024 constrain publication, quote, partner, stock and lineage behavior as stated.
- [ ] Phase 0 conflicts and limitations remain visible; no doc-only decision is represented as code, test, operations or provider verification.
- [ ] All proposed Phase 1 business choices are traceable to the BRD, planning recommendation or stated conservative rationale.
- [ ] Release remains gated by reproducible code, security, accessibility, database, SEO, operations and owner sign-off evidence in the completion plan.

## Completion state

**Decision analysis:** complete for the 37 questions as working policies.
**External/operating facts:** still open where identified in the table. These are evidence prerequisites, not requests for the user to decide every technical detail again.
**Phase 1:** closed as the policy and engineering-contract phase in [the closeout record](PHASE1_CLOSEOUT_2026-12-02.md). Production launch readiness remains blocked on the explicit owner/provider/legal/operations evidence gates there and the separate Phase 0 reproducibility gate.
**Verification:** documentation cross-check only; no application tests, migrations, builds, provider calls or production operations were run for this register.
