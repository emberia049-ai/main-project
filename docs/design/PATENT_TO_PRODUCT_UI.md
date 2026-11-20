# Bighouz product model to interface map

Updated: 31 October 2026  
Status: implementation reference; claims and runtime capability remain subject to engineering, legal and product verification.

## Business rules (commission, approval, additive fees)

Implementation and QA must follow **`docs/BIGHOUZ_LOCKED_BUSINESS_RULES.md`** and the one-page checklist **`docs/BIGHOUZ_MASTER_REQUIREMENTS_EL5.md`**.  
Gap tracking: **`docs/BIGHOUZ_REQUIREMENTS_GAP_MATRIX.md`**. Execution order: **`docs/COMMERCE_PATENT_ROADMAP.md`**.

Early client wording suggested “category first, seller second override”; the **locked rule is additive** (category amount + seller shop amount). Admin **quality approval** remains required in category commission mode.

## Source order

The [provisional patent specification dated 31 March 2026](../../../Bighouz-Idea-Patent.pdf) defines the product-system concept: canonical product records, SKIN identity, authorization-gated D-SKIN derivation, parent-child lineage, canonical/variable attribute governance, transaction events and graph-based settlement. It does not prescribe visual styling.

The planning pack's [UI specification (23 October 2026)](../../../Bighouz_Planning_Pack_v0.1/09_UI_UX_AND_ACCESSIBILITY_v0.1.md) adopts Precision Industrial and records `#742B70` as its primary. The later approved visual concept and current design-system reference (28 October; system updated 31 October) use canvas `#F5F7F9`, navy `#13263C`, berry `#A91560` and slate `#627592`. Keep the newer concept as the implemented visual direction; preserve the older planning value only as a documented historical discrepancy until the planning pack receives a versioned update. Do not infer colors from the patent.

## Product concepts mapped to UI

| Product concept | Shared UI pattern | Role-specific use | Evidence boundary |
|---|---|---|---|
| Canonical product record | Technical fact rows with source/revision attribution | Buyer sees approved facts; catalog reviewers see evidence and conflict state | Unknown/missing values stay explicit; never imply a source review that data does not state |
| SKIN / D-SKIN | Monospaced identity token with identity type and copy/open actions | Buyer sees only approved public identity; seller sees own authorized mappings; catalog/operations see scoped lineage | Current source contains seller-map hashes and legacy SKIN references. That does not prove patent-level deterministic identity or lineage integrity |
| Parent-child propagation | `LineageIdentityRail` shows one explicitly selected path | Partner/catalog tools may show authorized upstream and downstream records | Partial/unavailable/empty are different states. A path is not the complete DAG unless the server says so |
| Canonical vs variable attributes | Two grouped fact panels with source owner, edit permission and revision | Downstream seller can edit only fields granted by the server | UI permissions are presentation only; Laravel policy/service remains authoritative |
| Offers and merchant responsibility | Offer cards compare named seller, unit/terms and enquiry destination | Buyers compare offers; sellers manage only their own authorized offers | Do not infer warranty, stock, official status or settlement from identity/lineage |
| Transaction and settlement | Separate order event history and finance-only allocation view | Buyer sees own order states; scoped finance users see authorized reconciliation | Escrow/conditional release and payout formulas remain gated by planning decisions; no implied live settlement |
| QR/passport access | Public-safe product summary plus authorized private entry | Public visitor sees approved facts; authenticated partner sees scope-checked details | No personal data, private ancestry, contract pricing or earnings in public view |

## Layout system

- **Public catalog:** product identity and model first, technical facts with provenance next, then distinct seller offers and a specific enquiry/purchase action. Keep identity visible but subordinate to the buyer task.
- **Buyer account:** order and remedy state first; seller partitions, shipment and event ownership remain legible on narrow screens.
- **Seller/partner workspace:** a role-specific persistent shell, compact operational tables and a clear separation between canonical inherited facts and editable offer fields.
- **Catalog/operations:** dense review layout with identity, evidence, attribute governance, permission scope and audit chronology grouped together. Risky actions show their actual scope before confirmation.
- **Finance:** transaction, merchant allocation and reconciliation are separate sections. Pending/unknown is never styled or labeled as paid.

All roles share tokens, focus, control behavior, status language and spacing. Density and navigation remain role-specific. Use the three-layer token model in `DESIGN_SYSTEM_V1.md`; new Vue component styling lives in the shared component CSS rather than page-scoped style blocks.

## Migration contract

1. Resolve the declared Vue/Vite dependency lock, build the new Vite page resolver, then establish the official Laravel Inertia adapter, a tested root response and persistent role layouts without replacing existing Laravel routes or business services.
2. Migrate public discovery and product facts/offers after route, data, authorization and action contracts are mapped.
3. Migrate buyer account and order/remedy flows; preserve payment uncertainty and idempotent server behavior.
4. Migrate seller/partner and catalog review surfaces, then operations/finance screens with their access scopes.
5. Retire each Blade browser consumer only after route, behavior, responsive and keyboard parity evidence exists. Email/PDF/provider handoff outputs keep their server-rendered contract.

The canonical identity components are `resources/js/components/identity/LineageIdentityRail.vue` and `resources/js/components/identity/AttributeGovernancePanel.vue`. They accept server-supplied nodes, labels, values, provenance, permissions, states and destinations; they do not create identity, authorize access, claim integrity, or calculate settlement. Governance labels default to unavailable until the page supplies an authoritative state.
