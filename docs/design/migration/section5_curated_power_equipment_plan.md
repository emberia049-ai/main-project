# Section 5: Curated Power Equipment (Featured & Today's Deals Catalog Grid) Plan

## 1. Context & Objectives
In Section 4, we successfully resolved the schematic control collision by deploying **Option B (3D System Package Stage with Telemetry Dashboard)**. 

Now we proceed to **Section 5: Curated Power Equipment (Featured & Today's Deals Catalog Grid)**.

Currently in `resources/js/Pages/Storefront/Home/Index.vue`:
1. `featuredProducts` and `todayProducts` are mutually exclusive in a ternary (`featuredProducts.length ? featuredProducts : todayProducts`), causing Today's Deals to never render.
2. An awkward secondary section `bh-catalog-section--alt` is stacked directly beneath for `bestSellingProducts`, creating visual repetition and unnecessary vertical scrolling.
3. The section typography relies on generic text ("Marketplace Catalog", "Featured Products", "A focused selection from across the marketplace.").
4. The product cards are functional, but lack commercial industrial confidence signals (Official Distributor badge, FBR Tax Invoice status, warranty specifications).

---

## 2. Hallmark Design Invariants (The Floor)
- **Rule 1 (Tokens)**: All colors and typography sourced via `:root` tokens (`--bh-brand`, `--bh-navy-primary`, `--bh-slate-500`, etc.).
- **Rule 2 (No transition: all)**: Strict explicit transitions (`transition: transform 0.2s ease, box-shadow 0.2s ease`).
- **Rule 3 (No tracked small caps/eyebrows)**: Untracked natural sentence case for category tags and kickers.
- **Rule 4 (Focus ring)**: Instant `2px solid #00F2FE` or `var(--bh-brand)` on all clickable tabs, cards, and buttons with `:focus-visible`.
- **Rule 5 (Grid stability)**: Image-bearing grid tracks strictly use `minmax(0, 1fr)`.
- **Rule 6 (Reduced motion)**: `@media (prefers-reduced-motion: reduce)` fallbacks for all card hover transitions.

---

## 3. Proposed Architectures for Section 5

### Option 1: The Unified Power Equipment Hub (Recommended)
Unites Featured Products, Today's Deals, and Best-Sellers into a single, high-utility interactive catalog hub:
- **Interactive Segmented Category Switcher**:
  - `[All Certified Equipment]`
  - `[⚡ Today's Trade Deals]` (with active promotional discount badge)
  - `[Inverters (Hybrid & Three-Phase)]`
  - `[Energy Storage (LiFePO4)]`
  - `[Solar PV Modules]`
- **Hot Deals Flash Banner (Contextual)**:
  - If deals are active, displays a sleek cybernetic counter ribbon highlighting active contractor promotions without cluttering individual cards.
- **Unified Card Grid**:
  - Displays up to 8–12 products based on the active tab.
  - Cards include:
    - Verified Tier-1 brand tag (Growatt, Huawei, Longi, GoodWe).
    - Authentic technical specs pills (e.g. `3-Phase`, `IP66`, `LiFePO4`, `Bifacial`).
    - Verified pricing with clear `FBR Sales Tax Included` confidence indicator.
    - Compact action footer with `Choose Options →` and quick-action icons (Wishlist, Compare, Quick View).
- **Consolidation**:
  - Eliminates the duplicate `.bh-catalog-section--alt` below, making the homepage leaner and more cohesive.

---

### Option 2: Dual Curated Sections (Hot Deals Strip + Master Catalog Grid)
Separates the offers into two focused sections:
- **Sub-Section 5A: Today's Deals & Flash B2B Discounts**:
  - High-urgency deal strip with countdown timer (`Ends in 08:42:15`), promotional discount badges (`-15% Off`), and limited stock indicators.
- **Sub-Section 5B: Certified Hardware Catalog Grid**:
  - 4-column desktop grid for core verified equipment catalog.

---

### Option 3: EPC & Contractor Trade Hub (B2B Spec & Pallet Matrix)
Tailored exclusively for EPC contractors and trade buyers:
- Features unit price alongside wholesale/pallet bulk tier indicators.
- One-click "Add to Project BOQ" button directly on each card.
- Direct datasheet PDF download link.

---

## 4. Implementation Steps
1. User selects preferred direction (Option 1 recommended).
2. Update `Index.vue` script to provide client-side filtering across `featuredProducts`, `todayProducts`, and `bestSellingProducts`.
3. Enhance `ProductCard.vue` / card presentation with refined Hallmark tokens and commercial confidence indicators.
4. Test and verify responsive behavior across desktop (1440px), tablet (768px), and mobile (390px).
5. Run test suites (`php artisan test` + `npm run build`) and commit.
