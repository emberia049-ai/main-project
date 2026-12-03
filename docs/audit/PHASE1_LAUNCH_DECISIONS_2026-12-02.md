# Phase 1 launch contract decision packet

**Status:** WORKING DECISIONS RECORDED / FACT-DEPENDENT GATES OPEN.
**Baseline:** BRD v0.20 and Planning Pack v0.1.
**Purpose:** Preserve the original owner-evidence checklist while the user has delegated working business and technical choices to document evidence and expert judgment. The 37-item [working decision register](PHASE1_WORKING_DECISIONS_2026-12-02.md) records those choices. This packet remains the checklist for real-world evidence and named owner approvals; it does not claim that an external owner, provider or regulator supplied facts.

The complete question-by-question source worksheet is [here](PHASE1_37_QUESTION_DECISION_WORKSHEET_2026-12-02.csv). Source proposal status is preserved there. Read each source proposal alongside its working resolution and fact dependencies in the [working decision register](PHASE1_WORKING_DECISIONS_2026-12-02.md).

## Decision rules

- Treat the working choices as implementation policy under the user's delegation; do not represent them as a named company's officer approval, provider evidence, or legal/tax determination.
- Keep real-world facts open until the relevant owner, date, evidence and affected requirement IDs are entered in the canonical decision register.
- `TBD` is acceptable only with a named owner and target decision point. Do not use it to activate an affected capability.
- Recommendations in the planning pack remain source proposals; where adopted as a working choice, cite the new working register.
- DEC-016–020 working policies are recorded in the new register; names, contracts, operational evidence and formal release approval remain open where listed.
- Reply using the IDs below and the included fields. Do not place passwords, private keys, account credentials or customer data in the record.

## A. Governance and release authority

| Decision | Owner(s) | Required answer/evidence | Affected work |
|---|---|---|---|
| DEC-016 / Q-001 | Sponsor | Name Product, Operations/Support, Finance, Engineering and Release owners, backups, delegated authority and escalation path. State any separation-of-duty rule. | All launch phases and sign-off. |
| Q-002 | Sponsor + Finance | Spending/risk-acceptance limits, who can approve a release/rollback, alternates, and how waivers are recorded. | Release and operational controls. |
| DEC-017 / Q-003 | Sponsor + Product | Select first business outcomes, cohort and baseline window. Approve measurement definitions after a baseline exists. Numeric targets can remain deferred until data supports them. | Metrics, dashboard and launch scorecard. |

## B. Launch catalog, partners and customer promise

| Decision | Owner(s) | Required answer/evidence | Affected work |
|---|---|---|---|
| Q-009 | Product + Catalog Operations | Exact launch categories and representative product/model/SKU list. Identify mandatory attributes, evidence sources, reviewers, approval SLA and unavailable-item behavior. | Catalog/search, product pages and launch readiness. |
| Q-010 | Product + Legal/Partner Operations | Which manufacturers/authorized sources qualify; required partner rights/contract evidence; correction, expiry and revocation process. | Canonical facts, import rights and public verification claims. |
| Q-013/Q-014 | Operations + Support | Launch service regions, delivery coverage, business hours, customer support hours, named exception owner, handoff and customer update commitments. Include exclusions. | Checkout eligibility, delivery promises and support. |
| Q-018 | Product + Sales Operations | Is managed B2B quote-to-order required at launch? If yes, approve coordinator ownership, quote fields/version, validity/expiry, acceptance identity and conversion rules. | Inquiry and exactly-once order conversion. |
| DEC-019 / Q-024–026/Q-033 | Product + Legal + Security | Approve exact public passport fields, partner/buyer/staff private views, relationship visibility, earnings visibility, wording, revocation and retention. | SKIN pages, QR, privacy and public claims. |

## C. Money, provider and refunds

| Decision | Owner(s) | Required answer/evidence | Affected work |
|---|---|---|---|
| Q-004 | Finance + Legal + Provider | Name candidate/provider only after evidence. Supply signed applicable merchant/provider agreement for platform collection, mixed-seller order, beneficiary settlement, fees, refund and reconciliation. | Gateway selection and payment activation. |
| Q-005 | Engineering + Finance + Provider | Current official callback/signature, inquiry, correlation, idempotency, retry, refund, unknown-result, partial-refund and reconciliation contract plus sandbox receipts. | Payment integration and incident runbooks. |
| Q-006 | Finance | Whether manual transfer is in launch; approved beneficiary, eligible order scope, reference matching and reconciliation owner. Clarify receipt uploads are not payment confirmation. | Manual transfer checkout and review. |
| Q-007 | Operations + Finance | COD eligible products/regions/value limits, collection authority, remittance cadence, discrepancy process and customer communication. | COD checkout and courier reconciliation. |
| Q-008/Q-012/Q-015/Q-016 | Finance + Legal + Provider + Support | Confirm funding/beneficiary responsibility, refund method and deadlines, seller funding/recovery, dispute and chargeback overlap, return shipping/warranty responsibility, appeal and customer remedy ownership. Provide signed/official evidence where provider-dependent. | Refund, dispute, support and settlement lifecycle. |
| DEC-020 / Q-035 | Sponsor + Finance + Legal + Provider | Decide whether conditional custody/escrow is deferred. Any alternative requires qualified legal/provider review, signed custody/beneficiary arrangement, hold/release/cancel/dispute rules and operational proof. Internal wallet/ledger state is not escrow proof. | Escrow language, payment activation and settlement. |
| DEC-008 / Q-020/Q-021 and related allocation questions | Finance + Product | Approve commission basis, category precedence, additive seller commission, downstream reseller share, store margin, funder for discounts/shipping, rounding and residual allocation, tax treatment and example scenarios. | Money engine, order snapshot, refunds and payout. |

## D. Deployment, security and operational acceptance

| Decision | Owner(s) | Required answer/evidence | Affected work |
|---|---|---|---|
| DEC-018 | Engineering + Release Owner | Select the intended source of truth for tracked Laravel skeleton/base schema and deployment artifact. Approve how the existing dirty working tree is reviewed and split into safe commits. Do not include credentials, local dumps or generated caches. | Clean clone, CI and deployment. |
| Q-027 and related ops questions | Operations + Engineering + Provider | Name provider and platform support contacts, incident escalation, reconciliation schedule, monitoring ownership, recovery expectations, backup/restore responsibilities and staging environment. Numeric SLO/RPO/RTO remain unset until approved. | On-call and release readiness. |
| Security incident report | Security Owner + hosting/GSC/Merchant Center owners | Decide whether the historical Japanese listing/compromise report is still active. If yes, approve evidence-preserving runbook, owners, backups, account review and communications. Provide dated before/after evidence. | External incident response and SEO recovery. |
| QR/feed scope | Product + Marketing/Operations | Confirm store/product QR downloads and Merchant Center feed are Phase 1 acceptance items. Define eligible offer fields, canonical URL and feed owner. | QR pages, SEO and feed generation. |
| Q-001/Q-002 plus quality gate | Release Owner + all affected owners | Identify required acceptance signers and evidence retention location. Set any deferral authority and expiration/revisit date. | Phase close and production release. |

## Response template

For each applicable ID, provide:

```text
ID:
Decision: APPROVE / REJECT / DEFER / TBD
Exact answer and boundaries:
Accountable owner and backup:
Effective date:
Evidence or contract reference (no credentials):
Requirements affected:
Review or expiry date:
```

## Phase 1 gate

Phase 1 is closed as a decision and engineering-contract phase in the [closeout record](PHASE1_CLOSEOUT_2026-12-02.md). Required catalog, rights, region, staffing, legal/tax, provider and release evidence is explicitly deferred there to the relevant capability-activation gates. This closes planning without claiming production readiness. Provider-dependent capabilities remain disabled until their own evidence is verified.

The working register defers live escrow, selects no provider, sets no tax rate, and makes no unsupported delivery/refund promise. Neither this packet nor the working register authorizes production changes or an external release.
