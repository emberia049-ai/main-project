# Bighouz project working rules

## Source and decision control

1. Treat BRD and registers through v0.20 as the baseline. Preserve each requirement's adoption state.
2. Use the Master Technical Requirements PDF for the embedded voice transcript and technical intent. Do not infer approval from a proposed design, patent mapping, sample code, or generated planning pack.
3. Distinguish user-delegated working decisions from named-company approval and external evidence. The dated [Phase 1 working decision register](../audit/PHASE1_WORKING_DECISIONS_2026-12-02.md) records choices authorized by the user for planning/implementation; it does not fill factual prerequisites or claim that a provider, regulator, named officer or partner approved them. The original Planning Pack proposal statuses remain intact.
4. Keep Phase 2 integrations, AI assistants and ERP/CRM deferred unless approved separately.
5. Distinguish `working decision`, `formal owner approval`, `code`, `test`, `operations`, and `external provider` evidence. Missing evidence is `OPEN`, `NOT RUN`, or `UNVERIFIED`, never PASS.

## Commerce invariants to retain and prove

- Canonical product facts have an accountable source and admin quality review. Seller commercial offers belong to a specific seller/listing and carry their own price, stock, shipping and discount terms.
- Resolve checkout SKIN to the exact seller-map lineage. Preserve source, chosen offer/merchant and commercial terms in immutable order-line snapshots.
- A customer-supplied method label or return redirect is not payment evidence. Only an authorized, correlated payment transition can change an order to paid.
- Stock, order rows, payment state and ledger effects require explicit transaction, retry and failure semantics. Keep failed checkout recoverable and do not report success for rejected work.
- Commission and lineage settlement must conserve the approved monetary total. Prefer integer minor units and independently calculated expected-value tests.
- Delivery, refund and payout transitions must be authorized, idempotent and auditable. Refund intake is not funding; a payout state is not bank confirmation.
- COD collection/remittance, provider payment, seller earning, refund recovery and payout are separate records and flows. Avoid accidental cross-credit.

## Implementation and evidence

- Inspect the route and all relevant writers before editing. Prefer the existing domain service and keep changes surgical.
- Preserve user changes in the dirty working tree. Never discard tracked or untracked work as routine cleanup.
- Use isolated disposable test data. Do not use production/customer data or live provider credentials for ordinary verification.
- For each delivery slice, record scope, paths, migration impact, exact commands/results, database and provider setup, and unverified cases.
- Verify the release from a clean tracked checkout. Build artifacts must correspond to source and manifest.
- External operational actions such as changing GSC, Merchant Center, payment accounts, production config or deployed data require the designated owner and a separate approved runbook.
