# Bighouz Design System v1.2

Status: **shared tokens now load in storefront, seller and admin shells; shared buttons/cards and the equipment-family discovery component use the canonical layer. The system-wide rollout is not complete.**
Updated: 31 October 2026.
Reference: approved Precision Industrial concept supplied 28 October 2026.

## Product direction

Bighouz is a discovery-first solar, energy and electrical marketplace. Use a readable, premium industrial interface that helps buyers find categories and models, compare available products, understand the seller context, and continue to an enquiry or purchase. Keep the visual language quiet and purposeful: product imagery and buyer tasks lead; decoration stays secondary.

The implemented visual direction uses light canvas `#F5F7F9`, deep navy `#13263C`, berry accent `#A91560`, slate blue `#627592`, and white surfaces. This comes from the later approved visual concept dated 28 October 2026. The planning pack UI specification dated 23 October records the earlier `#742B70` primary and remains a documented discrepancy until that pack is versioned. The patent defines product-system behavior, not a visual palette. The screenshot is a visual concept; its sample products, ratings, prices, brands, delivery promises and trust labels are not approved catalog facts. See [the product-model-to-UI map](PATENT_TO_PRODUCT_UI.md).

## Token architecture

Tokens have three levels. New storefront work consumes semantic or component tokens; raw values belong in the primitive layer.

| Level | Owns | Examples |
|---|---|---|
| Primitive | Calibrated palette, 4px spacing steps, type, shape, shadow and motion values | navy, berry, slate blue, canvas, `4/8/12/16/24/32/40/48/64px` |
| Semantic | Meaning shared across screens | page canvas, raised surface, primary text, muted text, border, brand action, technical accent, focus, success, warning, error |
| Component | Reusable control and surface geometry | 48px control target, 12px card corner, primary/secondary button, search field, category tile, product card, trust row |

The canonical shared token layer is `public/assets/css/bighouz-design-tokens.css`, loaded after legacy CSS in the storefront, seller and admin shells. It contains only `--bh-*` variables and adds no global presentation rules. Shared semantic components live in `public/assets/css/bighouz-design-components.css`; buttons, cards and the Vue equipment-family discovery component consume this layer. The Vue component owns its data and empty state while its styling lives centrally, ready for route integration once its data/action contract is reviewed. The storefront component layer is `public/assets/css/bighouz-design-system.css`; load it only in the storefront shell so its marketing and catalog styles do not reshape operational screens. Legacy AIZ aliases remain in that storefront layer as a migration bridge, not a second source of truth. New role-specific components consume semantic `--bh-*` tokens while preserving role-specific layouts. Do not add new unscoped hex values, one-off gradients or component styles to Blade templates.

## Foundation rules

- **Color:** page canvas `#F5F7F9`; surfaces `#FFFFFF`; primary navy `#13263C`; navy hover `#1C3857`; berry action `#A91560`; berry hover `#8E104F`; secondary text `#627592`; borders `#D1D5DB`; success `#16834A`; sale and rating `#F59E0B`. Use state colors only for actual success, warning and error states.
- **Type:** Manrope for headings; Inter for controls and interface copy. Use a consistent responsive scale, short readable line lengths, and sentence case.
- **Layout:** 1320px maximum storefront container, 4px spacing base, logical properties where practical, and reflow to 320px without page-level horizontal scrolling.
- **Controls and surfaces:** 48px ergonomic control height; 12px standard card corners; visible focus; borders and elevation communicate grouping rather than decoration.
- **Motion:** 160ms interaction timing, no motion required to understand state, and reduced-motion support.
- **Accessibility:** semantic landmarks and native controls; named actions; keyboard access; visible focus; verified contrast on rendered states; forced-colors support; no color-only status.
- **Content truth:** use database or approved settings for products, categories, promotions and brands. No sample discount, SKU, rating, stock, delivery or authorization claim may appear as live storefront content.

## Homepage contract

The homepage follows the reference's equipment-first order while retaining real application behavior:

1. Storefront utility and primary navigation with working search.
2. Equipment-led hero, truthful explanatory copy, and category/search actions.
3. Concise buying information and a search form limited to supported catalog filters.
4. Database-backed category discovery and application routes.
5. Existing asynchronous product listings, configured promotions, brand data and marketplace destinations.

Homepage category icons and configured top-brand tiles use neutral icon treatments when artwork is absent. Existing legacy banner/product fallback images remain part of the later shared-storefront rollout. Promotional content must come from approved configuration; no hardcoded campaign rotation is permitted.

## Hero image attribution

The homepage hero background is a locally stored, optimized WebP replacement for the previous watermarked image. Source: [Solar panels are installed on a rooftop](https://unsplash.com/photos/solar-panels-are-installed-on-a-rooftop-73JOOymZQTQ) by Rafael Moreno, provided under the Unsplash License. The local file is `public/assets/img/precision/solar_hero.webp`.

## Component contracts

- **Primary action:** glossy berry gradient from `#A91560` to `#8E104F`, with a restrained white top sheen and deeper berry hover. Keep the gradient tokenized and exclusive to primary actions. Secondary actions use a white surface and visible border.
- **Category tile:** real category label and route; actual category image when present; neutral icon fallback when absent.
- **Equipment-family grid:** data-driven category cards, explicit empty state, shared focus/motion/forced-colors behavior, and a “Browse categories” action using the same real destination prop. Component styling belongs in the shared CSS layer; page integration waits for the route/data contract review.
- **Identity lineage rail:** show only server-supplied identity nodes and relationships; distinguish unavailable, unlinked and partial data; identify a selected path as a path, not the complete graph. It does not assert cryptographic verification or settlement. Canonical Vue home: `resources/js/components/identity/LineageIdentityRail.vue`.
- **Attribute governance panel:** separate canonical facts from variable partner values and keep value, provenance, revision and permission text visible. It is a read-only view; server authorization remains authoritative. Canonical Vue home: `resources/js/components/identity/AttributeGovernancePanel.vue`.
- **Product card:** preserve the existing product, seller, price, stock, wishlist, compare, cart and bid behavior. Do not use concept data as a fallback product.
- **Search:** GET form, explicit accessible name, real destination, supported fields only, and retained values when filters are applied.
- **Promotion/trust copy:** render only when backed by current configuration and operational evidence. No generic “verified”, “free delivery” or “official” badges.

## Rollout plan

1. **Homepage and foundation:** align tokens, remove demo content/dead homepage markup, apply the concept to the real data-driven home route, and preserve commerce behavior. This is the current increment.
2. **Shared storefront:** normalize utility/header/navigation, category and product components, empty/loading states, and footer using the token system.
3. **Buyer journeys:** apply the system to search/category, product detail, enquiry, cart/checkout, orders and support; review responsive and keyboard states per journey.
4. **Seller and operations screens:** migrate one bounded screen at a time, retaining role-specific behavior and tabular information.
5. **Retire compatibility styles:** remove legacy aliases and theme overrides only after all active views use canonical tokens and their rendered states have been checked.

The storefront is not considered fully standardized until the active routes have been inventoried, migrated, and reviewed at desktop, tablet, mobile, keyboard and empty/loading/error states. A homepage pass does not certify the rest of the system.
