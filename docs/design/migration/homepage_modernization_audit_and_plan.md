# Homepage Comprehensive Modernization Implementation Plan

## Goal Description
Fully modernize all sections of the Bighouz Industrial homepage (`Storefront/Home/Index.vue`), eliminating all visual shortcomings identified in the audit and harmonizing the entire page with the **Midnight Navy Header** (`#081B33`) and **3D Enterprise B2B Footer**.

---

## Finalized Architecture & Design Decisions (Aligned with User)

### 1. Section 1: 3D Precision Industrial Hero Showcase
- **Hero Layout**: Asymmetric 60/40 hero stage.
- **Copy & Actions**:
  - Industrial Badge: `[Tier-1 Solar & Industrial Power Hub]` with emerald active status indicator.
  - Headline: **Precision Equipment for High-Yield Energy Projects.**
  - Lead Description: Certified on-grid & hybrid inverters, Tier-1 N-Type TOPCon bifacial panels, and high-voltage lithium ESS storage direct from authorized distributors.
  - Primary CTA: `Explore Inverters & Storage ->` (Signature flat berry gradient `#b81768` -> `#820d44`).
  - Secondary CTA: `Request Bulk Tender Quote` (Slate border, frosted translucent fill).
- **3D Hardware Stage**:
  - Photorealistic rendering of flagship solar inverter & battery storage with ambient midnight navy radial illumination (no ghosted multiply cutouts!).
  - Floating live hardware telemetry tags:
    - Tag 1: `Growatt WIT 20kW` • `IP66 Dual MPPT` • `99.2% Efficiency`
    - Tag 2: `Huawei LUNA2000` • `LiFePO4 High-Voltage` • `100% DoD`
- **Eliminated Elements**:
  - Removed redundant secondary search bar (`.bh-catalog-finder`) — global search is already accessible in the sticky header.
  - Removed cramped 225px right-side link box (`.bh-equipment-guide`).

---

### 2. Section 2: High-Yield Trust & Telemetry Rail
- Replaces the plain static `.bh-buying-strip` with 4 interactive high-precision pillars:
  1. `[Hardware Integrity]` — 100% Genuine Tier-1 Hardware with manufacturer warranty.
  2. `[Nationwide Logistics]` — Secured pallet transport across all Pakistan regions.
  3. `[Technical Datasheets]` — Direct access to IEC, FBR NTN & engineering specs.
  4. `[B2B Tender Desk]` — Volume wholesale pricing & dedicated account managers.

---

### 3. Section 3: Industrial Department Matrix (Hardware Families)
- Replaces cartoon clip-art line drawings with authentic high-res hardware images, category tags, and power capacity ranges:
  1. **Solar Inverters**: On-Grid, Hybrid, Off-Grid (3kW to 150kW)
  2. **Lithium Battery Storage**: Low-Voltage 48V, High-Voltage ESS (5kWh to 100kWh+)
  3. **Solar Panels**: N-Type TOPCon, Bifacial Double-Glass (550W to 700W)
  4. **Mounting Structures**: Anodized Aluminum Rails, Ground & Rooftop Racks
  5. **Solar DC Cables & Protection**: 4mm/6mm XLPO Cables, DC Breakers & SPDs
  6. **VFDs & Industrial Controls**: Solar Pump Inverters, Heavy-Duty VFDs

---

### 4. Section 4: Interactive Application & System Sizing Hub
- 3 interactive clickable switcher tabs with instant hardware bill of materials (BOM):
  - **Tab 1: Residential Solar & Backup (5kW – 15kW)**: Single/Three-phase hybrid inverters, modular wall batteries, net metering ready.
  - **Tab 2: Commercial Rooftop & Facilities (20kW – 100kW)**: Three-phase high-efficiency commercial inverters, scalable storage, zero-export protection.
  - **Tab 3: Industrial & Agricultural Mini-Grids (100kW+)**: Megawatt-scale solar arrays, heavy-duty solar pump VFDs, containerized ESS.
- Action: `Request Complete BOM & System Layout ->` (Direct inquiry modal/link).

---

### 5. Section 5: Modernized Industrial Product Cards & Live Deal Showcase
- **Refactored `ProductCard.vue` (Hybrid Option 1 + Option 2)**:
  - **Eliminated Button Bloat**: The 4 separate stacked oval pills (`Compare`, `Wishlist`, `Choose options`, `Quick view`) are removed, reducing card height from ~550px to a balanced ~390px.
  - **Technical Spec Badge Strip**: Directly on the card face under the title:
    - Inverters: `3-Phase` • `IP66 Dual MPPT`
    - Batteries: `LiFePO4` • `6000+ Cycles`
    - Panels: `N-Type TOPCon` • `Tier-1`
  - **Proper Currency Formatting**: `PKR 725,000` with clean spacing.
  - **Unified Compact Action Row (34px height)**:
    - Primary CTA: `Choose Options` / `View Specs` (Flat berry gradient).
    - Compact Micro Icon Cluster: Sleek icon buttons for `Wishlist` (heart), `Compare` (arrows), and `Quick View` (eye) with tooltips.
- **Spotlight Flash Deal Integration**:
  - Left column: High-impact dark midnight spotlight card with live countdown timer and specs.
  - Right column: Responsive grid of top-demand products.

---

### 6. Section 6: High-Contrast Midnight Navy B2B Procurement Desk
- Deep Midnight Navy (`#081B33`) enterprise procurement banner matching the footer:
  - *"Supplying a Commercial Solar Project, Factory or Housing Society?"*
  - *"Submit your Bill of Quantities (BOQ) or request wholesale distributor pricing with verified FBR invoices and dedicated logistics."*
  - CTA Button: `Submit BOQ / Bulk Inquiry ->`

---

### 7. Section 7: Authorized Tier-1 Manufacturer Brand Hub
- High-trust brand showcase featuring verified manufacturer logos:
  - Growatt, Huawei FusionSolar, GoodWe, Solis, LONGi Solar, Jinko Solar, Canadian Solar, BYD.
  - Each with an `Authorized Distributor Partner` trust seal and direct catalog link.

---

## Proposed Changes by Component

1. `resources/js/Pages/Storefront/Home/Index.vue`:
   - Replace old hero layout, buying strip, redundant finder, and cartoon categories with the new 7-section architecture.
   - Implement interactive application tab switching logic.
2. `resources/js/components/catalog/ProductCard.vue`:
   - Restructure card body to include technical spec tags.
   - Refactor action buttons into a single primary CTA + compact horizontal icon row (34px height discipline).
3. `public/assets/css/bighouz-design-system.css` / `public/assets/css/bighouz-design-components.css`:
   - Add modern styles for 3D Hero stage, interactive application tabs, B2B procurement desk, and compact product cards.
4. `app/Http/Controllers/HomeController.php`:
   - Ensure hardware telemetry specs and application bundles are properly wired in props.

---

## Verification Plan

### Automated Tests
```bash
vendor/bin/phpunit tests/Isolated/StorefrontShellDesignTest.php tests/Isolated/BladeRetirementGateTest.php tests/Isolated/StorefrontCatalogTest.php tests/Isolated/HomepageDesignTest.php
```

### Visual Verification
- Headless Edge CDP visual captures at 1440px desktop, 992px tablet, and 390px mobile.
- Verify zero horizontal blowout (`overflow-x: clip` discipline).
- Confirm color harmony between the Midnight Navy Header, the new body sections, and the 3D Footer.
