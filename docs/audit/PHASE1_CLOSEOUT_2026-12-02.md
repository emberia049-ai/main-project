# Phase 1 closeout — launch policy and engineering contract

**Date:** 2 December 2026

**Phase status:** **CLOSED — POLICY, PRODUCT BOUNDARY, AND DEFERRED-CAPABILITY CONTRACT COMPLETE.**

**Production launch status:** **NOT READY / NOT AUTHORIZED.** Provider, partner, legal/tax, service-capacity, runtime and release evidence are not implied by this closeout.

**Decision authority:** The user explicitly delegated business/technical working choices and asked to complete Phase 1. This authorizes the bounded policies and safe deferrals below; it does not claim the user has a named corporate officer role or that external organizations approved any arrangement.

**Scope:** Planning Pack v0.1 Phase 1, BRD v0.20, decisions Q-001–Q-037, BGH-BR-001–068 traceability.

## Phase 1 exit result

The Phase 1 objective was to establish a bounded, implementable launch contract. It is complete for engineering handoff because:

1. All 37 questions have a recorded working disposition in the [working decision register](PHASE1_WORKING_DECISIONS_2026-12-02.md), and the [source worksheet](PHASE1_37_QUESTION_DECISION_WORKSHEET_2026-12-02.csv) preserves the planning pack's original proposal/open status separately from the delegated working choice.
2. The adopted business model, role boundaries, product families, offer/source ownership, pricing, stock, refund, disclosure, money-calculation and quote policies are stated as implementation constraints.
3. The [catalog and offer contract](PHASE1_CATALOG_CONTRACT_2026-12-02.md) defines common identity/evidence fields, category-specific technical attributes, offer boundaries, publication gates and acceptance fixtures for panels, inverters and batteries.
4. Every unavailable real-world, legal, provider or operating input has an explicit safe disposition: defer it until its activation gate, with an accountable owner-role and required evidence below. No unsupported value is invented.
5. Verification confirms complete Q-001–Q-037 worksheet/register coverage and valid local documentation links. No application code, database, provider, production setting, or customer data was changed in this phase.

This closeout does **not** claim every customer-facing feature is implemented or that real commerce can launch. Downstream phases must implement and verify each enabled flow. Until the facts and evidence below exist, the affected capability remains disabled, unpublished, or enquiry-only as appropriate.

## Launch contract frozen for implementation

- **Catalog:** Initial product families are solar panels/modules, inverters, and batteries/storage. Accessories enter only with a completed category checklist, evidence, supply and offer terms. Exact SKUs remain source-verified inputs.
- **Two product surfaces:** Main catalog pages present reviewed canonical facts and B2B inquiry. Retail checkout requires a specific authorized Store/SKIN offer with its own named merchant, price, stock, terms and eligible destination.
- **Partner authority:** Brand, Seller, and Store roles remain distinct and least-privileged. A role label alone grants no rights to publish, import, set price, alter stock, issue invoices, view orders, or receive earnings.
- **Commercial authority:** The merchant owns its offer price. Any partner override must be expressly scoped. Inventory uses its designated source/pool and explicit allocations; quantities are not duplicated across offers. Reservations must be atomic before commitment.
- **Money:** Preserve accepted commission and discount-allocation decisions. Calculate with currency-aware integer minor units and deterministic, versioned rounding. Keep merchant proceeds, platform fees, reseller/store earnings, taxes, subsidies, refunds, payouts, COD and provider settlement distinct.
- **Refunds and documents:** Preserve seller-funded third-party refunds and separately owned funding-pending cases. Supplier invoices, order overviews and payment receipts remain different documents. No third-party invoice is issued without seller authority and applicable fiscal review.
- **Quotes:** Use managed, versioned B2B quotes; a material change requires fresh buyer acceptance. A quote does not reserve stock, grant credit, or create a paid order.
- **Disclosure and security:** Public product/passport data is allowlisted and evidence-reviewed; buyer data, private lineage, contract prices and earnings stay private. Sensitive financial changes require independent maker-checker controls.
- **Risk boundary:** No provider is selected; escrow is deferred; COD/manual transfer, unsupported delivery routes, unfunded promotions, unverified partner activation, and automatic external payouts stay disabled until their individual evidence gates pass.
- **Promises:** Publish only evidenced claims for price, availability, compatibility, warranty, authorization, shipping, delivery, support hours, response time, refund time, authenticity and service coverage.

## Explicit deferrals and activation gates

These deferrals are user-authorized working decisions for the project plan. They are not waivers of client requirements: each affected capability must remain unavailable until the listed evidence is produced and verified.

| Questions | Responsible owner-role | Deferred input | Required evidence and activation trigger |
|---|---|---|---|
| Q-001, Q-002 | Sponsor; Finance for limits | Named people, backups, spending/risk limits and release/rollback authority | Dated owner/authority register; required before spending, risk acceptance, production release or appeals requiring independent review. |
| Q-003, Q-031, Q-032 | Sponsor + Product; Engineering/Operations for service metrics | Cohort/window, participant recruitment/budget, workload and numeric business/SLO/RPO/RTO targets | Reproducible event baseline, consented research plan/results and workload/restore measurements; required before targets or service-level claims. |
| Q-004, Q-005 | Finance + Legal + selected Provider; Engineering | Provider, account/beneficiary arrangement, signature/retry/inquiry/refund semantics | Applicable signed agreement, current official integration contract, authorized sandbox receipts, reconciliation and incident ownership; required before gateway activation. No provider is selected by this phase. |
| Q-006, Q-007 | Finance + Operations + Bank/Carrier | Transfer beneficiary/reconciler; COD eligible route/SKU/value and remittance | Approved route and beneficiary, collection contract, reconciliation/return process and synthetic/authorized operational proof; required before enabling either method. |
| Q-008, Q-037 | Finance + qualified Tax/Legal | Tax/withholding, invoice numbering/correction, fee-refund and subsidy accounting | Jurisdiction-specific written review, seller issuance authority and reconciled example calculations; required before invoice issuance or tax/subsidy computation. |
| Q-009, Q-010 | Product/Catalog + technical reviewer; source owner | Exact SKUs, source documents/revisions, category field acceptance and reviewer roster | Model-matched manufacturer documents, source provenance, completed [catalog contract](PHASE1_CATALOG_CONTRACT_2026-12-02.md), rights and review record; required before SKU publication. |
| Q-011, Q-012, Q-019 | Merchant/source owner + Partnerships/Legal + Engineering | Actual seller/brand/store rights, scoped grants, source stock/pool and freshness/reservation protocol | Executed participant agreement or equivalent authority, verified identity, written allocation/source semantics and race-safe implementation proof; required before offer activation or stock commitment. |
| Q-013, Q-014, Q-017 | Operations + Support + Finance/Logistics | Delivery allowlist, carrier/service capacity, hours, dispatch windows, freight tariffs and promotion funding | Current route/service matrix, staffed rota/escalation, approved tariffs and funded campaign parameters; required before delivery eligibility, service promises or shared promotion. |
| Q-015, Q-016 | Operations + Legal + Merchant + Finance/Provider | Cancellation/return/warranty terms, appeal authority, recovery route/deadlines | Purchase-time approved terms by category/reason, named obligor and appeal reviewer, seller funding/recovery agreement and provider action evidence; required before paid remedy activation. |
| Q-018 | Product/Sales Operations + Merchant/source | Sales owners, quote expiry/negotiation bounds, any inventory hold | Named sales owner and approved quote terms; separate source-backed hold authority for any reserved stock. Required before quote conversion or representing held availability. |
| Q-020, Q-021 | Sponsor + Finance + Legal + Provider | New reward rates/beneficiaries, payout route/schedule/fees and after-payout recovery | Funded approved rule version, participant terms, tax review and reconciled provider/bank evidence; required before any new reward or external payout. Existing accepted commission policy is preserved. |
| Q-022, Q-023 | Engineering + Catalog + source owner + Legal | Identity normalization/cutover map and pilot sources | Schema/identifier inventory, collision map, authorization model, migration recovery plan, concurrent cycle/revocation proof and a named approved pilot; required before identity migration/import expansion. |
| Q-024, Q-025, Q-026 | Product + Legal/Privacy + Security + Finance | Final public/private passport allowlist, retention schedule, role/session/recovery model | Approved field-purpose matrix, applicable retention basis, access/export/deletion process, role matrix and independent sensitive-change reviewers; required before production data collection or passport exposure. |
| Q-027, Q-028, Q-029 | Engineering + Operations + Release | Hosting/staging/backups/on-call, must-preserve workflow inventory, installed runtime/schema facts | Authorized environment inventory, restore evidence, mapped route-to-side-effect inventory and sanitized runtime/schema/build receipts. Clean-clone and full database reproduction remain Phase 0 follow-up gates. |
| Q-030 / BGH-BR-041 | Product + QA/Accessibility | Supported locales/devices/browsers/assistive technology | Audience-backed test matrix and actual manual/automated accessibility results; required before conformance claims. WCAG 2.2 AA remains the working target. |
| Q-033 | Product/Catalog + Legal | Exact public claim wording and approver | Approved evidence-linked copy and named approver; required before use of warranty, compatibility, authorization, authenticity, brand or service guarantee claims. |
| Q-034 | Security + Engineering + Provider where external | Test accounts, system boundary, external test permission | Written staging/security scope, authorized account/environment, synthetic fixtures and provider permission for any external test; required before running beyond isolated mocks. |
| Q-035 | Sponsor + qualified Legal/Finance/Provider | Any future escrow/custody proposal | Escrow stays deferred. Reopen only with a qualified legal review, signed supported custody/beneficiary arrangement, explicit hold/release/cancel/dispute rules, and operational proof. |
| Q-036 | Sponsor/Product for any later baseline amendment; Release owner for release approval | Any requested change to this working contract or production release | Dated change record with affected requirements and evidence; separate named release approval is required before production. |

## Phase 1 acceptance checklist

- [x] User delegated the working business/technical choices; authority and limits of that delegation are documented.
- [x] Q-001 through Q-037 each have a working disposition, an explicit safe boundary, and a link to the register.
- [x] Original Planning Pack proposal/open statuses remain preserved as source history; delegated decisions are not misrepresented as third-party evidence.
- [x] Initial category families and catalog schema contract are defined with units, conditions, provenance, publication controls and synthetic acceptance fixtures.
- [x] Store/Seller/Brand capability boundaries, merchant price ownership, source stock authority, quote semantics and public/private disclosure defaults are stated.
- [x] Payment, COD/manual transfer, escrow, supplier invoicing, delivery promises, promotions, payouts and unsupported claims have individual fail-closed evidence gates.
- [x] Every outstanding factual input in Phase 1 has a responsible owner-role and an evidence/activation trigger.
- [x] Documentation links, worksheet/register ID coverage and formatting were checked; no application code or database mutation occurred.
- [x] Deferred release work is mapped to the downstream plan; this phase makes no claim that runtime, security, accessibility, SEO, operations, or provider acceptance has passed.

## Verification record

| Check | Result | Limit |
|---|---|---|
| Worksheet/register consistency | PASS — 37 rows, 37 unique IDs, 37 decision rows, zero missing IDs | Confirms document coverage, not business execution. |
| Local Markdown links | PASS | Does not validate external links or business evidence. |
| Whitespace and tracked diff check | PASS for the files checked | No application test suite was run. |
| Catalog contract review | PASS as a schema/acceptance definition | No SKU/source documents were supplied or published. |
| Application/database/provider/deployment verification | NOT RUN | No code or operational state was changed in Phase 1. |
| Phase 0 reproducibility | DEFERRED | Full disposable DB, clean-clone, browser and production-build evidence remains required by its own gate. |

## Handoff

Phase 1 is complete as the **decision and engineering-contract phase**. The next planned engineering slice is authorization and sensitive-read verification; start it only after its disposable Phase 0 test-harness prerequisites are satisfied, as specified in the [completion plan](BIGHOUZ_COMPLETION_PLAN_2026-12-02.md). Keep the above evidence-gated capabilities disabled during implementation. Full launch readiness remains blocked until external evidence and the Phase 0 reproducibility gate are satisfied. This closeout does not authorize deployment or production changes.
