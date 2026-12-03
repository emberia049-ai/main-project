# Phase 1 catalog and offer contract

**Date:** 2 December 2026

**Decision authority:** User-delegated working decision; this is a product/engineering contract, not supplier evidence or a legal warranty approval.

**Requirements:** BGH-BR-001/003/004/005/006/009/010/045; BGH-FR-001/002/003; Q-009/Q-010/Q-011/Q-012/Q-013.

**Sources:** BRD v0.20 adopted directions, Planning Pack v0.1 SRS/FRS, and [Phase 1 decisions](PHASE1_WORKING_DECISIONS_2026-12-02.md).

## Launch catalog scope

1. Initial product families are **solar panels/modules, inverters, and batteries/storage**.
2. Supporting accessories may be included only when their own category checklist, source evidence, supply, offer owner, and fulfillment terms are ready.
3. Each catalog record identifies an exact manufacturer, model, variant, market/region variant when relevant, and revision. A seller SKU remains a seller-specific identifier and never replaces the canonical model identity.
4. A category being in scope does not approve any SKU, seller, brand relationship, claim, offer, or public listing.
5. Main catalog product pages are canonical, evidence-reviewed product information and a B2B quantity inquiry path. B2C purchase is offered only through a specifically authorized Store/SKIN offer with its own seller, price, stock, and delivery terms.

## Common canonical identity and evidence fields

Every candidate product must record:

| Field | Rule |
|---|---|
| Manufacturer / brand | Exact name as stated by authoritative product documentation; authorization status is a separate reviewed relationship. |
| Model and variant | Exact manufacturer model string plus region, hardware, capacity, generation, or bundle variant where applicable. Preserve original spelling and a normalized search key separately. |
| Product type | Controlled category/subcategory; do not use a marketing family label as a model identity. |
| Manufacturer part number | Store only when the source provides one; preserve variant-specific distinctions. |
| Seller SKU | Belongs to a seller offer or seller catalog mapping, never used as a global product identifier. |
| Source evidence | Source organization, source type, document title/URL or private file reference, revision/date, retrieval/verification date, and reviewer. |
| Claim provenance | Associate material rating, compatibility, certification, warranty, or authorization claims with the evidence item and applicable model/revision. |
| Units and conditions | Store a typed value, canonical unit, any displayed source unit, and test/environment condition when the rating depends on it. Never silently convert away the source value. |
| Review state | Draft, evidence review, approved, correction required, or withdrawn. Only approved records are publishable. |
| Change history | Preserve prior value, source/revision, actor, reason, and review outcome for material corrections. |

### Minimum source hierarchy

Use manufacturer technical documentation for model ratings and certifications; use a written, verifiable authorized source for claims that depend on seller/brand authorization; use the actual merchant/source record for commercial terms and stock. A marketplace listing, copied description, image, OCR output, or seller assertion alone does not prove manufacturer ratings or authorization. When sources conflict, preserve both references, block the disputed claim from approval, and assign a reviewer.

## Category-specific minimum technical templates

These are minimum attribute schemas, not sample product values. Mark an attribute `not applicable` only with a category/reviewer reason. A blank required fact blocks publication; conditional fields become required when the product design or claim makes them relevant.

### Solar panel / PV module

| Attribute | Type / canonical unit | Rule |
|---|---|---|
| Cell technology and construction | Controlled text | Exact documented cell type and module construction; do not infer from appearance. |
| Rated maximum power (Pmax) | W | Record rating condition (normally STC) and the datasheet revision. |
| Power tolerance | % or W | Preserve source representation and sign/range. |
| Maximum-power voltage/current (Vmp/Imp) | V / A | Both required when present in the manufacturer datasheet. |
| Open-circuit voltage / short-circuit current (Voc/Isc) | V / A | Both required; these are not substitutes for Vmp/Imp. |
| Maximum system voltage and maximum series fuse | V / A | Required where stated; retain applicable system/certification condition. |
| Temperature coefficients | %/°C or mV/°C | Record the exact coefficient type and unit; never label one coefficient as another. |
| Mechanical dimensions and mass | mm (L×W×H) / kg | Record frame/orientation convention when needed for installation fit. |
| Connectors and cable details | Controlled text / mm | Record only documented connector family and cable length/section. |
| Bifacial rating | % | Conditional: include only for bifacial modules, with the documented measurement condition. |
| Operating/environment limits | °C, Pa or kPa | Conditional: preserve whether value denotes operating range, load rating, or another condition. |
| Product and performance warranty | Separate term fields | Show only source-backed terms and identify the warrantor; no implied local service coverage. |

### Solar inverter

| Attribute | Type / canonical unit | Rule |
|---|---|---|
| Inverter topology and grid type | Controlled text | Identify grid-tied, off-grid, hybrid, microinverter, or other documented type; specify phase where applicable. |
| Rated AC active/apparent output | W or kW / VA or kVA | Keep active and apparent power distinct; record continuous/peak and duration conditions separately. |
| Supported AC voltage/frequency | V / Hz | Preserve phase and range; do not infer local grid approval. |
| Maximum PV DC voltage and start voltage | V | Separate maximum from operating/start thresholds. |
| MPPT count and operating range | count / V | Record each relevant range and per-MPPT mapping where documentation supplies it. |
| Maximum input current and short-circuit current | A | Separate operating input current from allowable Isc per MPPT/string. |
| Battery interface | Voltage range / chemistry or protocol | Conditional for hybrid/storage models; list supported protocol/model evidence rather than generic compatibility. |
| Efficiency | % | Identify peak, weighted, or other named measurement; never collapse unlike metrics. |
| Protection and enclosure | Controlled fields / IP code | Include only declared protections and their scope; no unverified safety claim. |
| Environment, dimensions, mass, noise | °C / mm / kg / dB(A) | Add only documented ratings with test conditions where relevant. |
| Grid/certification status | Standard + evidence | Separate manufacturer-declared certification from local utility acceptance or installation approval. |
| Warranty and service | Separate terms | Identify warrantor and territory/conditions from evidence; local service availability is a separate offer/operations fact. |

### Battery / stationary energy storage

| Attribute | Type / canonical unit | Rule |
|---|---|---|
| Chemistry and product form | Controlled text | Use manufacturer terminology; distinguish cell, module, rack, cabinet, and complete system. |
| Nominal voltage and operating range | V | Record nominal and min/max separately. |
| Nominal and usable energy | kWh | Distinguish rated energy from usable energy and state the applicable conditions. |
| Capacity | Ah | Conditional where provided; do not substitute Ah for energy without voltage context. |
| Continuous/peak charge and discharge power/current | kW / A | Separate continuous from peak and record peak duration. |
| Depth of discharge and cycle life | % / cycles | Cycle claim must include test temperature, discharge rate, end-of-life threshold and other stated conditions. |
| Battery management / communications | Protocol/interface | Record exact supported protocol/version and the tested compatible system when that claim is made. |
| Parallel/series expansion | count / configuration | Conditional: record manufacturer-approved limits and system constraints. |
| Operating/storage environment and enclosure | °C / IP code | Separate operating and storage limits; include installation orientation/environment if required. |
| Dimensions and mass | mm (L×W×H) / kg | Required for transport/installation evaluation. |
| Certifications and warranty | Evidence-linked fields | Preserve exact certification scope, warrantor, territory and conditions; never imply installer or recycling service. |

## Offer, inventory, and fulfillment boundary

Each sellable offer must bind to one canonical product and an explicit offer owner. Preserve, independently from canonical product facts:

- contractual seller and any distinct inventory/source owner;
- seller-specific SKU, pack/unit basis, minimum order quantity and quote/order increment;
- price, currency, tax treatment state, and validity/update time;
- stock authority, source pool or authorized allocation, freshness time, and reservation result;
- seller-funded or explicitly funded discount and its applicable terms;
- shipping method, charge, eligible destination allowlist, dispatch commitment and any known exclusions;
- purchase-time cancellation/return/warranty terms and the responsible obligor;
- source/lineage and permission evidence for imported or distributed offers.

If any buyer-critical offer fact is absent or stale, the offer is not purchase-eligible. Do not substitute canonical product existence for stock, seller authority, warranty, price, or delivery eligibility. Shared stock is represented once at its authority and allocated explicitly; it is not copied across storefront offers.

## Publication and purchase acceptance gates

- [ ] Exact manufacturer/model/variant identity is supported by a current applicable source.
- [ ] Every category-required value has a typed value, canonical unit, and source/revision; conditional specs are complete or reasoned N/A.
- [ ] Warranty, certification, compatibility, authorization, and service wording is limited to what the evidence proves and names the relevant obligor.
- [ ] Brand/source rights, reviewer, and correction/revocation owner are documented before public approval.
- [ ] Merchant and inventory authority are explicit; imported offer lineage and permissions resolve to the exact approved chain.
- [ ] Offer price/currency/unit, stock freshness/reservation, destination eligibility, shipping charge, and purchase-time terms are independently valid before checkout.
- [ ] B2B inquiry and Store/SKIN B2C behavior are distinct; inquiry alone does not create an order or reserve stock.
- [ ] Public content exposes only the reviewed public field allowlist; private evidence and partner terms remain access-controlled.
- [ ] Search/filter units and labels derive from typed fields; unavailable or incomparable facts are not fabricated.
- [ ] Reviewer, timestamp, source revision, and rejection/correction reason are retained for acceptance evidence.

## Acceptance fixtures and verification

Build representative synthetic fixtures for each family, including exact-model variants, a conflicting/mismatched datasheet, a missing required rating, a stale stock source, an unauthorized source claim, and a valid offer with unsupported destination. Expected results: uncertain canonical facts stay in review; invalid offer claims cannot become purchase-eligible; unsupported destinations cannot proceed; inquiry remains available only when its owner and customer promise are configured. Do not use live customer or partner records for these fixtures.

Phase 1 defines this contract. Runtime enforcement, authorization negatives, concurrency, mobile/accessibility, SEO and money-path evidence are verified in the corresponding implementation phases; this document alone does not claim them passed.

## Explicitly pending evidence

No actual SKU, manufacturer, authorized distributor, seller, warranty obligor, stock system, price, shipment route, delivery window or payment provider is named here because none is established by the reviewed source pack. Product/Catalog owns the pilot SKU/evidence list; Partnerships/Legal owns source-rights proof; each merchant/source owner owns offer, stock and warranty facts; Operations owns route and capacity evidence; Finance/Legal/provider owners own money and fiscal evidence. The capability gate stays closed until each required record is attached and reviewed.
