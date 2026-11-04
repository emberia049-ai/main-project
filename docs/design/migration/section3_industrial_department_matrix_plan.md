# Section 3: Industrial Department Matrix / Hardware Families Plan

## Goal Description
Redesign and elevate **Section 3: Industrial Department Matrix (Hardware Families & Power Systems)** on the Bighouz storefront homepage ([`resources/js/Pages/Storefront/Home/Index.vue`](file:///g:/web-projects/naveed-bhi/main-project/resources/js/Pages/Storefront/Home/Index.vue)) from its current placeholder appearance (6 crammed boxes with mismatched cropped banners) into a world-class, Hallmark-compliant B2B engineering catalog showcase.

---

## Current State & Problem Audit

### 1. Visual Inconsistency & Asset Breakdown
- **Mismatched Images**:
  - `Solar Inverters`: Small Growatt inverter image with white background.
  - `Energy Storage Systems`: Low-contrast Huawei battery box.
  - `Solar Panels`: Angled photo of rooftop panels.
  - `PV Mounting & Racks`, `Wires & Cables`, `VFDs & Switchgear`: Currently reuse `solution_commercial.webp`, `solution_industrial.webp`, and `solution_home.webp`, which are actually application marketing banners resulting in awkwardly cropped text and cut-off visuals.
- **Tight 6-Column Single Row**:
  - On standard desktop screens (1280px–1440px), 6 columns force card widths down to ~180px, causing visual crowding and truncated text.

### 2. Hallmark Violations in Current Markup
- **Rule 9**: Eyebrow `<div class="bh-kicker">Equipment Matrix</div>` uses tracked uppercase lettering (`letter-spacing: 0.1em; text-transform: uppercase`). Hallmark requires untracked, sentence-case body face or clean heading hierarchy.
- **Rule 2**: Current CSS uses `transition: all 0.2s cubic-bezier(...)` on `.bh-dept-card`. Hallmark mandates explicit properties (`transform`, `opacity`, `box-shadow`, `border-color`).
- **Rule 6**: Missing explicit `:focus-visible` ring on category links.
- **Rule 11 & Floor**: Cards currently look generic, lacking tactile industrial texture, clear engineering telemetry, and B2B utility.

---

## Proposed Brainstorming Directions

```mermaid
graph TD
    A[Section 3 Architecture Options] --> B[Option 1: Asymmetrical Industrial Power Bento]
    A --> C[Option 2: 6-Family Precision 3x2 Hardware Pod Grid]
    A --> D[Option 3: Interactive Spec Matrix with Filter Tabs]

    B --> B1[Left: Flagship Inverter & ESS Hub 295+ Models]
    B --> B2[Right: 4 Precision Hardware Pods 2x2]

    C --> C1[3x2 Grid with Generous Breathable Cards]
    C --> C2[Isolated 3D Renders on Pedestals + Quick Sub-chips]

    D --> D1[Filter Tabs by Stage: Generation, Conversion, BOS]
    D --> D2[Technical Specs & IEC Compliance Badges]
```

---

### Option 1: The Asymmetrical Industrial Power Bento (Flagship Hero Hub + 4 Modular Hardware Pods) — *Recommended for Maximum Visual Impact*

- **Layout Structure**:
  - **Left Featured Hub (5 Columns / 42% Width)**:
    - Dedicated to **Power Conversion & Storage** (Inverters & Battery ESS), which represents the vast majority of catalog inventory (295 inverters + 59 battery systems).
    - Large, isolated 3D hardware render on a subtle dark/metallic pedestal with cyan ambient rim lighting.
    - Live Inventory Badge: `354+ Certified Models Available`.
    - Key Technical Highlights: `3kW – 150kW Hybrid & On-Grid` · `LiFePO4 5kWh – 100kWh+` · `10ms UPS Switchover`.
    - Sub-category Quick Links: `Hybrid Inverters` · `On-Grid String` · `High-Voltage ESS`.
    - Primary CTA: `Explore Inverters & Storage →`.
  - **Right Hardware Grid (7 Columns / 58% Width, 2×2 Grid)**:
    1. **Tier-1 Solar Modules**: N-Type TOPCon & Bifacial Double-Glass (550W–710W, 30-Yr Warranty).
    2. **PV Mounting & Ground Racks**: Anodized Aluminum Railing & Ground Mount Systems (Storm & Hail Rated).
    3. **DC Cables & Connectivity**: TUV 1500V DC XLPO 4mm²/6mm² Dual-Core & MC4 Connectors.
    4. **VFD Drives & Industrial Switchgear**: Solar Pumping Inverters, SPDs & DC Molded Case Breakers.
- **Pros**:
  - Breaks visual monotony; creates immediate visual hierarchy.
  - Matches the premium cinematic aesthetic established by the Hero section.
  - Emphasizes the platform's core high-value inventory.

---

### Option 2: The 6-Family Precision 3×2 Hardware Pod Grid (Engineered Density & Direct Sub-Chips)

- **Layout Structure**:
  - Balanced 3-column × 2-row grid on desktop (`repeat(3, 1fr)`), transitioning to 2-column on tablet and 1-column on mobile.
  - Each card is given generous dimensions (~380px wide × ~240px tall).
- **Card Anatomy**:
  1. **Visual Stage Pod**: Upper neutral surface (`#F8FAFC`) with an isolated 3D render of the actual hardware family on a clean circular base.
  2. **Technical Spec Pill**: High-contrast badge (`3kW – 150kW`, `550W – 710W`, `1500V DC`).
  3. **Family Title & Subtitle**: Plus Jakarta Sans 16px bold title + descriptive specification.
  4. **Direct Sub-Category Chips**: 2 to 3 clickable quick-filter tags per card:
     - *Inverters*: `[Hybrid]` `[On-Grid]` `[Off-Grid]`
     - *Batteries*: `[Wall-Mount]` `[Rack LiFePO4]` `[High-Voltage ESS]`
     - *Panels*: `[N-Type TOPCon]` `[Bifacial]` `[Mono PERC]`
     - *Structures*: `[Rooftop Racks]` `[Ground Mount]` `[Carport PV]`
     - *Cables*: `[4mm² DC]` `[6mm² Dual-Core]` `[MC4 Couplers]`
     - *Switchgear*: `[Solar VFDs]` `[DC Breakers]` `[Surge SPDs]`
  5. **Footer Action**: Subtle `Browse Catalog →` link that highlights on hover.
- **Pros**:
  - Equal representation for all 6 hardware families.
  - Sub-category chips allow buyers to filter without leaving the homepage.
  - Clean, symmetrical, and structured.

---

### Option 3: The Interactive Department Matrix with Category Tabs (Explorer Mode)

- **Layout Structure**:
  - Top tab strip allowing buyers to filter by installation phase:
    - `All Hardware Families (6)`
    - `Generation & Mounting (Panels & Racks)`
    - `Conversion & Storage (Inverters & Batteries)`
    - `Balance of System (Cables & Switchgear)`
  - Cards dynamically filter or highlight based on active tab.
  - Features real database product counts and IEC/TUV compliance tags.
- **Pros**:
  - Highly functional for technical procurement managers.
  - Interactive tactile feel.

---

## Detailed Implementation Plan (Recommended Direction 1 or 2)

### 1. High-Fidelity 3D Hardware Asset Generation
To completely replace the awkward banner crops (`solution_commercial.webp`, etc.), we will produce 6 clean, consistent 3D isolated hardware assets:
- `pv_structure_stage.webp`: Anodized aluminum solar mounting rails with mid/end clamps and stainless L-feet on neutral platform.
- `solar_cable_stage.webp`: Coil of dual-insulated black/red 6mm² solar DC cable with MC4 connectors.
- `vfd_switchgear_stage.webp`: IP65 industrial VFD solar pump inverter with heat sink and DC breaker box.
- Plus refined isolated cutouts for Inverters, Batteries, and Bifacial Panels.

### 2. Markup & Component Architecture (`Index.vue`)
- Update section header to eliminate tracked uppercase kicker:
  ```html
  <div class="bh-section-head">
      <div>
          <span class="bh-kicker">Certified Equipment Classification</span>
          <h2 id="bh-matrix-title" class="bh-section-title">Hardware Families &amp; Power Systems</h2>
          <p class="bh-section-lead">Procure Tier-1 solar generation, conversion, storage, and protection components from verified distributors.</p>
      </div>
      <a :href="cardRoutes.categories" class="bh-section-link">
          <span>View All Departments</span>
          <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
      </a>
  </div>
  ```
- Implement accessible `:focus-visible` styling on every card and chip.
- Implement explicit transitions (`transform`, `box-shadow`, `border-color`) adhering strictly to Hallmark Floor Rule 2.

### 3. Responsive Breakpoints
- **Desktop (>= 1200px)**: 3 columns (or Bento 5:7 split).
- **Tablet (768px – 1199px)**: 2 columns with stacked internal layout.
- **Mobile (< 768px)**: 1 column clean cards with horizontal sub-chip scrolling.

---

## Verification Plan

### Automated Tests
```bash
php artisan test tests/Feature/AdminDashboardRefactorTest.php tests/Feature/LoginSubmissionTest.php
npm run build
```

### Visual & Browser Verification
- Execute CDP screenshot capture script (`docs/design/migration/capture_dept.cjs`).
- Verify zero horizontal overflow (`overflow-x: clip`).
- Verify keyboard focus states (`:focus-visible`).
- Verify `@media (prefers-reduced-motion: reduce)`.

