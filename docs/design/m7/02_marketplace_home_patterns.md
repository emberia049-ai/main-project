# M7 — Marketplace homepage patterns (primary research)

**Purpose:** Patterns for an **all-in-one marketplace** first visit (Amazon / eBay / Alibaba mental model), not category-specific catalogs.

**Method:** Cross-reference of established marketplace UX literature and in-repo implementation constraints. External patterns are described generically; implementation cites repo files only.

## 1. Above-the-fold value proposition

**Pattern:** One headline answers “what is this?” and “what can I do here?” within 5 seconds.

**Application for Bighouz:**

- Hero = platform story (multi-sided: buyers, sellers, brands, stores), not a single vertical (solar).
- Primary CTA → search/shop; secondary → partner onboarding.
- **Source:** `config/bighouz_homepage.php` `hero.*`; `HomeHero.vue`.

## 2. “How it works” (3-step strip)

**Pattern:** Guests convert faster when the journey is explicit: Browse → Compare → Buy (or Discover → Decide → Checkout).

**Application:**

- New **S11** section after hero, before category grid.
- Plain language; icons; no SKIN jargon in step 1.
- **Amazon analogue:** category + personalized rails come *after* value prop; **Alibaba analogue:** supplier/buyer roles explained early — Bighouz hybrid uses partner block (S07) later.

## 3. Category discovery grid

**Pattern:** 6–12 top categories with image + count; “View all” escape hatch.

**Application:** `HomeCategoryGrid.vue` + `discoveryCategories` from `HomeController` (live counts). Sort by `order_level`.

## 4. Product rails (social proof + action)

**Pattern:** Featured / deals / best-selling grids with **card-level actions** (view, quick view, compare, wishlist).

**Application:** `HomeFeaturedOffers` + `ProductCard.vue`; `offerType` for B2B vs B2C (`HomeController` `$productCard`).

## 5. Trust strip (payments, delivery, support)

**Pattern:** Short horizontal trust signals — not long industrial spec sheets.

**Application:** New **S12** — support, returns, verified sellers, secure checkout (copy must match policies linked in footer).

## 6. Compare education

**Pattern:** Marketplaces that expose compare in header or a micro-banner see higher compare-list use (internal UX heuristic).

**Application:** New **S13** strip + header Compare tool; route `compare` (`routes/web.php`). **Gap:** `HandleInertiaRequests` did not expose `compare` index URL until M7.

## 7. Partner / ecosystem story

**Pattern:** Alibaba-style “supplier” paths; Amazon “sell on” paths.

**Application:** `HomePartnerPaths` + `partner_roles` config.

## 8. Identity / SKIN (deeper, optional scroll)

**Pattern:** Technical identity (SKIN) belongs **below** shopping entry, with link to `/how-skin-works`.

**Application:** `HomeTechnology.vue`; `trackSkinLearn` analytics.

## 9. Visual tier — “elite marketplace”

**Pattern:** Premium marketplaces combine:

- Restrained palette (navy/plum canvas, one commerce accent)
- Generous whitespace and consistent type scale
- 44px touch targets, visible focus rings

**Application:** `bighouz-design-tokens.css` v1.4 tokens; extend `bighouz-storefront-shell.css` for home sections post-Index slim.

## 10. Superseded reference

`docs/design/migration/homepage_modernization_audit_and_plan.md` (solar 7-section) — **do not use for M7 copy**. Reuse only: compact product card discipline, tabbed hub *shape* if ever needed for non-solar use.

## Banned default narrative (M7)

Tier-1 solar, inverter, LiFePO4, TOPCon, EPC, BOQ tender desk as **homepage default** — allowed only behind `show_industrial_depth` for legacy demos.