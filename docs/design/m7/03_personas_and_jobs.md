# M7 — Personas and jobs-to-be-done

## P1 — First-time guest buyer

**Job:** “I landed on Bighouz — is this legit, can I shop like other marketplaces, and where do I start?”

**Success signals on home:**

- Understands multi-seller marketplace in one screenful
- Reaches category or search in ≤2 clicks
- Sees products with prices and clear “view / compare” paths

**Frictions today:** Legacy solar copy in dead code paths; compare not in header; no explicit “how it works” section (S11 gap).

## P2 — Returning buyer

**Job:** “Jump to deals, categories, or repeat purchase flow.”

**Success signals:**

- Fast search in header (S02)
- Featured products rail with quick view
- Cart/wishlist in header

## P3 — Partner-intent (brand / seller / store)

**Job:** “Can I join and sell here?”

**Success signals:**

- Secondary hero CTA + S07 partner cards + final CTA pillars
- Utility bar seller links

## P4 — Comparison shopper

**Job:** “Shortlist options and compare specs/price before committing.”

**Success signals:**

- Compare on product cards
- S13 explains “add up to N items”
- Header link to compare list

## P5 — Curious about SKIN (secondary)

**Job:** “What does structured product identity mean for me?”

**Success signals:**

- Short S08 block + link to `skin.explain` route
- No jargon above the fold

## Journey map (happy path)

```mermaid
flowchart TD
  land[Land_on_home] --> grasp[Grasp_platform_S04_S11]
  grasp --> browse[Browse_categories_S06]
  browse --> rail[Featured_products_S09]
  rail --> card[ProductCard_actions]
  card --> qv[Quick_view]
  card --> cmp[Compare_list]
  card --> pdp[Full_product_page]
  grasp --> partner[Partner_CTA_S07]
```

## Non-goals (M7 wave 1)

- Checkout redesign
- PDP long-form spec tables
- SKIN v2 encoding (M5)
- Industrial depth pages (`show_industrial_depth`)

## Content tone

- **Elite marketplace:** confident, clear, short sentences; Pakistan context where relevant (delivery, support).
- **Avoid:** Equipment datasheets tone as default; unverified superlatives (`features.unverified_claims`).