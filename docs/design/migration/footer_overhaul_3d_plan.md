# B2B Commerce & Precision Industrial Storefront Footer Plan

## 1. Overview & Architectural Alignment
Replace the 7-link placeholder in `resources/js/Layouts/StorefrontLayout.vue` with a cohesive, **B2B Commerce-Focused Precision Industrial Footer**.
The design strictly synchronizes with the header design system:
- **Header Utility Bar Sync**: Midnight Navy (`#081b33`) top surface for the high-impact B2B Seller/Contractor banner.
- **Main Terminal Sync**: Deep Slate (`#0f172a`) body with clean borders (`rgba(255, 255, 255, 0.08)`).
- **Action Elements Sync**: Flat-fill diagonal light-to-dark berry buttons (`linear-gradient(135deg, #b81768 0%, #9e1357 52%, #820d44 100%)`) with zero glossy overlays.
- **Hallmark Floor Compliance**: Real business coordinates (Lahore HQ), authentic phone lines, verified email, and zero fabricated metrics.

---

## 2. Structural Hierarchy

```mermaid
graph TD
    A["Storefront Main Content"] --> B["Tier 1: Midnight Navy B2B Onboarding Banner"]
    B --> C["Tier 2: 4-Column Deep Slate Content Hub"]
    C --> D["Tier 3: Precision Legal & Settlement Grounding Bar"]

    subgraph "Tier 1: B2B Onboarding Banner (#081b33)"
        T1_1["Partner with Bighouz Headline"]
        T1_2["Distributor & Installer Value Proposition"]
        T1_3["Tactile Berry Action: Become a Verified Seller"]
        T1_4["Secondary Action: Partner Portal Login"]
    end

    subgraph "Tier 2: 4-Column Core Content Hub (#0f172a)"
        C1["Col 1: Company & Physical Grounding (Lahore HQ, Helplines, Social)"]
        C2["Col 2: Technical Equipment Catalog (Inverters, Batteries, Panels, VFDs)"]
        C3["Col 3: Support & Logistics (Track Order, Policies, Warranties)"]
        C4["Col 4: Business Services & Governance (NTN Invoicing, Updates, Terms)"]
    end

    subgraph "Tier 3: Grounding Bar"
        G1["© 2026 Bighouz Industrial Marketplace • NSD SOFT"]
        G2["Payment & Settlement Badges (Raast, Wire, Visa, COD)"]
        G3["Live Status: Lahore Engineering Hub Active"]
    end
```

---

## 3. Detailed Component Specifications

### Tier 1: Midnight Navy B2B Onboarding Banner (`#081b33`)
Positioned directly above the footer columns to drive seller and contractor conversions:
- **Left Column / Value Proposition**:
  - Badge: `B2B Industrial Marketplace`
  - Headline: `Expand Your Distribution Across Pakistan`
  - Description: `Join Pakistan's dedicated industrial equipment network. Supply certified solar inverters, PV modules, and electrical switchgear to vetted contractors, installers, and corporate buyers.`
- **Right Column / Action Group**:
  - Primary CTA: Flat-fill diagonal berry button `Become a Verified Seller` (`route('shops.create')`)
  - Secondary Action: Ghost link with chevron `Partner Portal Login` (`/seller/login`)
  - Fast onboarding tag: `NTN Registration & Distributor Verification Assistance`

### Tier 2: 4-Column Deep Slate Content Hub (`#0f172a`)
- **Column 1: Company & Physical Grounding**:
  - Precision brand logo with high-contrast badge.
  - Tagline: *Pakistan's Dedicated Marketplace for Solar, Energy Storage & Industrial Power Equipment*.
  - Physical Coordinates: `M-42-43, Zainab Towers, Link Road Model Town, Lahore 54700`.
  - Direct Helplines: `+92 333 3120 595` and `042-35942626`.
  - Direct Email: `info@bighouz.com`.
  - Social Links: 3D tactile square buttons for Facebook, Instagram, LinkedIn, YouTube, X.
- **Column 2: Equipment Catalog**:
  - Solar Inverters (Hybrid, On-Grid, Off-Grid)
  - Lithium & Deep-Cycle Batteries
  - Tier-1 Solar PV Modules
  - PV Mounting Structures & Hardware
  - Industrial VFDs & Motor Starters
  - Switchgear, DC Breakers & Cabling
- **Column 3: Support, Governance & Tracking**:
  - Live Consignment Tracking (`routes.trackOrder`)
  - Customer Care & Support Policy (`routes.support`)
  - Return & Warranty Claim Procedures (`routes.returns`)
  - Terms and Conditions (`routes.terms`)
  - Data Protection & Privacy Policy (`routes.privacy`)
- **Column 4: Business Services & Updates**:
  - Corporate RFQ & Wholesale Purchasing
  - NTN Compliant Invoicing & Tax Receipts
  - Seller Policy & Vendor Verification
  - Market Updates & Specs (`mailto:info@bighouz.com?subject=Bighouz%20marketplace%20updates`)

### Tier 3: Precision Grounding & Trust Bar
- **Legal Line**: `© 2026 Bighouz Industrial Marketplace. Engineered by NSD SOFT. All Rights Reserved.`
- **Verified Settlement Badges**: Embossed micro-frames for Raast, PayFast, Bank Wire Transfer, Visa, and Cash on Delivery.
- **Operational Status Indicator**: Emerald pulsing dot: `Systems Operational • Lahore Engineering Hub Active`.

---

## 4. Implementation Steps & File Changes

1. **Create Component**: `resources/js/Components/StorefrontFooter.vue` [NEW]
   - Fully encapsulated, semantic Vue 3 component.
   - Accepts `routes`, `labels`, and `app` props.
   - Strictly tokenized styling (Plus Jakarta Sans, Inter, flat diagonal gradients, disciplined margins).
2. **Update Layout**: `resources/js/Layouts/StorefrontLayout.vue` [MODIFY]
   - Import `StorefrontFooter` from `../Components/StorefrontFooter.vue`.
   - Replace lines 895-906 (`<footer class="bh-storefront-shell__footer">`) with `<StorefrontFooter :routes="routes" :labels="labels" :app="app" />`.
3. **Build Assets**: Run `npm run build` to compile Vite assets.
4. **Run Tests**: Execute `vendor/bin/phpunit tests/Isolated/StorefrontShellDesignTest.php tests/Isolated/BladeRetirementGateTest.php tests/Isolated/StorefrontCatalogTest.php tests/Isolated/HomepageDesignTest.php` (must remain 24/24 passing).
5. **Headless Visual Capture & Pixel Verification**: Capture screenshots at 1440px, 1280px, and 375px mobile to verify aesthetics, alignments, and padding.
