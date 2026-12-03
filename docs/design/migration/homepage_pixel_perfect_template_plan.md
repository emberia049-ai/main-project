# Bighouz Homepage Pixel-Perfect Template Implementation Plan
Reference Template: media_1793716738544_4a208f56.jpg
Standard: Hallmark Design System and Precision Industrial UI Specification
Work item: full-vue-inertia-migration (historical tracking reference)

---

## 1. Executive Summary and Design Alignment

This plan provides the surgical blueprint to bring the Bighouz storefront homepage into 1:1 pixel-perfect alignment with the high-fidelity desktop UI template provided in the reference image (media_1793716738544_4a208f56.jpg).

The refactoring encompasses five core visual zones:
1. Tier 1: Precision Utility Top Bar: Dimensions, colors, vertical alignment, hairline separators, location pin, and dropdowns.
2. Tier 2: Brand Header Bar: Brand mark typography, full pill search bar with integrated Berry action button, and 3-action cluster (Account, Wishlist, Cart with notification badge).
3. Tier 3: Navigation Rail: Obsidian Navy #081B33 46px rail, high-gloss Berry "All Categories" capsule, 10 department links, and anchored Berry Deals capsule.
4. Hero Showcase Section: Atmospheric cybernetic deep navy backdrop, electric cyan headline accent, primary and secondary action buttons, 3-column glassmorphic mini-buying strip with dividers, carousel side arrows (< / >), 3 indicator dots, and seamless 3D equipment stage.
5. Trust Rail 4-Card Grid (bh-trust-rail__grid): 4 white elevated cards with vertical hairline dividers, squircle icon badges, and smooth hover transition to solid Berry background with pure white icon.

---

## 2. Component-by-Component Specifications

### Zone 1: Tier 1 Utility Top Bar (resources/js/Layouts/StorefrontLayout.vue)

- Bar Container: Height 34px - 36px, Background: #FFFFFF / #F8FAFC, Border-bottom: 1px solid #E2E8F0.
- Location Indicator: Deliver to Pakistan with chevron.
  - Pin icon: Berry Red #b81768 (fa-solid fa-location-dot).
  - Text: #1E293B, 12px, font-weight 600.
  - Chevron: #64748B, 10px (fa-solid fa-chevron-down).
- Utility Links: Help Center, For Business, Partner Program, Investor Opportunities.
  - Color: #475569, 12px, font-weight 500.
  - Spacing/Gap: 18px.
  - Hover: #b81768.
- Vertical Separator: Hairline divider line (|) in #CBD5E1 between Investor Opportunities and PKR selector.
- Currency and Language: PKR and EN with chevrons.
  - Font: 12px, font-weight 500, #475569.
  - Chevrons: #64748B, 10px.

---

### Zone 2: Tier 2 Brand Header Bar (resources/js/Layouts/StorefrontLayout.vue)

- Bar Container: Height 76px, Background: #FFFFFF, Border: None, Container width: 1320px.
- Brand Identity:
  - Ampersand: Deep Berry #b81768, 32px, font-weight 900.
  - BIGHOUZ: #081B33, 22px, font-weight 900, tracking -0.02em.
  - Subtitle: PRECISION INDUSTRIAL in #64748B, 9.5px, font-weight 750, tracking 0.14em.
- Interactive Search Pill:
  - Max-width: 700px, Height: 46px.
  - Shape: Full pill (border-radius: 9999px).
  - Border: 1.5px solid #CBD5E1 (Focus: #b81768 with 3.5px subtle glow).
  - Placeholder: "Search products, brands, models or SKUs... e.g. Growatt 6kW, solar panel, lithium battery".
  - Submit button: Solid Berry capsule/circle on right with white search magnifying glass icon.
  - Increase wrapper max-width from 620px to 700px so full placeholder text is displayed comfortably without ellipsis truncation.
- Header Tools Cluster:
  - Gap: 28px, Color: #081B33, font-size: 13.5px, font-weight: 600.
  - 1. Account with down chevron (fa-regular fa-user).
  - 2. Wishlist (fa-regular fa-heart).
  - 3. Cart (fa-solid fa-cart-shopping) with red circular notification badge 0 positioned at top right corner with white hairline border.

---

### Zone 3: Tier 3 Navigation Rail (resources/js/Layouts/StorefrontLayout.vue)

- Rail Container: Background: Solid Deep Obsidian Navy #081B33, Height: 46px, Border-top: 1px solid rgba(255,255,255,0.08), Shadow: 0 4px 12px rgba(2,6,23,0.25).
- All Categories Button: Left-anchored Berry button (background: #b81768; color: #FFF; border-radius: 6px; padding: 0 16px; height: 34px).
  - Icon: fa-solid fa-bars.
  - Label: All Categories.
  - Chevron: fa-solid fa-chevron-down.
- Department Links: Exactly 10 Links:
  - Inverters, Batteries, Solar Panels, PV Structure, Wires & Cables, Electrical Accessories, VFDs, LED Lights, Tools & Hardware, Brands.
  - Color: rgba(255,255,255,0.95), Font: 13px, font-weight 600, padding: 0 12px.
  - Balanced flex gap so items span harmoniously across the bar.
- Deals Button: Right-anchored Berry button (background: #b81768; color: #FFF; border-radius: 6px; padding: 0 16px; height: 34px).
  - Icon: fa-solid fa-bolt.
  - Label: Deals.
  - Anchored flush to the right margin.

---

### Zone 4: Hero Showcase Section (resources/js/Pages/Storefront/Home/Index.vue)

- Backdrop and Stage Glow:
  - Deep cybernetic midnight navy gradient (#061528 to #081B33) with large radial cyan glow behind the 3D stage and subtle ambient energy curved vector lines.
- Authority Badge:
  - Green pulse dot: #10B981.
  - Label: Tier-1 Solar & Industrial Power Hub.
  - Translucent pill background with hairline white border.
- Main Headline:
  - Precision Equipment for High-Yield Energy Projects.
  - Font size clamp(34px, 3.4vw, 48px), font-weight 800, line-height 1.15.
  - High-Yield Energy highlighted in vivid electric cyan (#38BDF8) with subtle ambient glow.
- Lead Description:
  - Direct procurement of certified hybrid & on-grid inverters, Tier-1 N-Type TOPCon bifacial panels, and high-voltage lithium ESS storage from verified distributors.
  - Color: #94A3B8, font size 15px, line-height 1.6.
- Action Buttons:
  - Primary: "Explore Inverters & Storage ->" (Solid Berry #b81768, 46px height, rounded-8px, white text, arrow icon).
  - Secondary: "Request Bulk Tender Quote" with document icon (fa-regular fa-file-lines). Translucent dark glass background, white border 1px solid rgba(255,255,255,0.25).
- 3-Column Mini Buying Strip:
  - Translucent glassmorphic card strip with 3 columns separated by hairline vertical dividers:
    - Col 1: Shield icon + Official Warranty / Manufacturer-backed
    - Col 2: Truck icon + 48h Fast Dispatch / Eligible orders
    - Col 3: Invoice icon + FBR NTN Invoicing / Business-ready billing
- Carousel Controls:
  - Side arrows: Floating circular semi-transparent buttons (left < and right >) with white chevrons.
  - Indicators: 3 bottom-centered dots (center active cyan pill 24x6px, two inactive muted dots 6x6px).
- 3D Power Stage:
  - 3D equipment render seamlessly blended on glowing circular pedestal with cyan rim lighting and 3 callout badges (99.2% Efficiency, IP66 Rated, IEC Certified).
  - Vertical alignment aligned with left copy without hard rectangular boundary clipping.

---

### Zone 5: Trust Rail 4-Card Grid (resources/js/Pages/Storefront/Home/Index.vue)

- Rail Container: Background: #FFFFFF, Border-bottom: 1px solid #E2E8F0, Padding: 24px 0, Container width: 1320px max.
- 4 Equal Width Columns with vertical hairline dividers (#E2E8F0) between cards:
  - Card 1: Hardware Integrity
    - Squircle icon: Gear/chip icon (fa-solid fa-gear).
    - Title: Hardware Integrity (#0F172A, 14px, font-weight 750).
    - Text: 100% genuine Tier-1 solar equipment with verifiable manufacturer warranties. (#64748B, 12px).
  - Card 2: Nationwide Logistics
    - Squircle icon: Delivery truck (fa-solid fa-truck-fast).
    - Title: Nationwide Logistics (#0F172A, 14px, font-weight 750).
    - Text: Secured pallet transport and insured rapid delivery across all Pakistan regions. (#64748B, 12px).
  - Card 3: Technical Datasheets
    - Squircle icon: Document with certificate badge (fa-solid fa-file-shield).
    - Title: Technical Datasheets (#0F172A, 14px, font-weight 750).
    - Text: Direct access to IEC compliance certificates, dimensional diagrams & specs. (#64748B, 12px).
  - Card 4: B2B Tender Desk
    - Squircle icon: Corporate enterprise building (fa-solid fa-building-circle-check).
    - Title: B2B Tender Desk (#0F172A, 14px, font-weight 750).
    - Text: Volume wholesale pricing, FBR tax invoices & dedicated account managers. (#64748B, 12px).
- Squircle Hover State:
  - Default: Soft slate #F1F5F9 background, dark navy #081B33 icon.
  - Hover: Solid Berry #b81768 background, pure white #FFFFFF icon, elevated shadow 0 4px 14px rgba(184, 23, 104, 0.3).
  - Explicit transitions: transition: background-color 0.2s ease, color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease.

---

## 3. Implementation Steps and File Modifications

### Step 1: Update resources/js/Layouts/StorefrontLayout.vue
1. Utility Bar: Set container height to 36px, add hairline divider (|) before PKR, set location pin to Berry Red #b81768, style PKR/EN dropdowns.
2. Main Header: Set main row height to 76px, expand search bar max-width to 700px with full rounded pill geometry and integrated Berry submit button, refine Account, Wishlist, and Cart badge positioning and styles.
3. Primary Navbar: Set rail height to 46px, polish Berry All Categories button and Berry Deals button, distribute 10 category links with balanced flex gap.

### Step 2: Update resources/js/Pages/Storefront/Home/Index.vue
1. Hero Showcase Markup & Styles:
   - Add carousel side navigation arrows (< and >) with translucent glass buttons.
   - Add bottom-centered 3-dot pagination indicators.
   - Update headline with electric cyan highlight span:
     `<h1 id="bh-home-title" class="bh-hero-title">Precision Equipment for <span class="bh-hero-cyan">High-Yield Energy</span> Projects.</h1>`
   - Update secondary CTA button to include fa-regular fa-file-lines document icon.
   - Restructure buying strip into 3 glassmorphic columns with vertical hairline dividers.
   - Refine 3D power stage glow and vertical alignment.
2. Trust Rail Grid:
   - Update squircle icon classes and text styles.
   - Apply smooth transition: squircle to solid Berry #b81768 with white #FFFFFF icon on hover.

### Step 3: Build & Verification
1. Run `npm run build` to compile Inertia/Vue bundle.
2. Run automated test suites:
   - `php artisan test --filter=AdminDashboardRefactorTest`
   - `php artisan test --filter=LoginSubmissionTest`
3. Execute `docs/design/migration/capture_homepage.cjs` to capture headless Chrome screenshot of http://127.0.0.1:8000/.
4. Perform 1:1 visual verification against media_1793716738544_4a208f56.jpg.

---

## 4. Verification Checklist & Success Criteria

- [ ] Top utility bar height is 36px with light background #F8FAFC and visible separator before PKR.
- [ ] Deliver to Pakistan pin is Berry Red with down chevron.
- [ ] Search input is a full rounded pill (border-radius: 9999px) with max-width 700px, full placeholder visible, and right Berry button.
- [ ] Account, Wishlist, and Cart actions are evenly spaced, with cart badge 0 in red circular pill over top right corner of icon.
- [ ] Navbar background is deep solid Obsidian Navy #081B33, height 46px.
- [ ] All Categories is an elevated Berry capsule on the left; Deals is an elevated Berry capsule on the right.
- [ ] 10 department links are displayed in crisp white font (13px, font-weight 600) without overlapping.
- [ ] Hero headline includes electric cyan highlight #38BDF8 on High-Yield Energy.
- [ ] Hero features 3-column glassmorphic mini-buying strip with hairline dividers.
- [ ] Hero includes carousel navigation arrows (< / >) and 3 indicator dots.
- [ ] Trust Rail cards have squircle icon badges that transition smoothly to Berry background with pure white icon on hover.
- [ ] Zero horizontal overflow (overflow-x: clip).
- [ ] Strict Hallmark compliance (tokenized variables, no transition: all, :focus-visible present).

