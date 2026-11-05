# Section 7: Authorized Tier-1 Manufacturer Brand Hub Refactor Plan

## Current State Analysis
- **Current Visual Hierarchy**: 11 brands rendered in a 4-column desktop grid, leaving an awkward 1-item orphan gap in the bottom row.
- **Card Design**: Plain white boxes with small logo, brand title, and generic green `Authorized Partner` badge.
- **Mobile Issues**: On screens under 640px, the 2-column layout forces "Authorized Partner" to wrap awkwardly across multiple lines, and brand names clip or collide with badges.
- **Missing Value Proposition**: Does not convey authorized distributor status, official Tier-1 Bloomberg NEF tiering, RMA warranty claim support, or engineering backup for EPC contractors.

---

## Design Proposals

### Option 1: The Verified Tier-1 OEM Accreditation Wall (Recommended)
- **Concept**: Precision industrial certification wall celebrating official distribution relationships with genuine OEM warranties.
- **Architecture**:
  - **Header Structure**:
    - Untracked natural sentence case kicker: `Authorized distribution network`
    - High-authority title: `Tier-1 Manufacturer Partners & OEM Warranties`
    - Subtitle: `Direct manufacturer procurement with verified factory warranties, local RMA centers, and PEC-certified engineering support across Pakistan.`
    - Trust badges inline in header:
      - `100% Factory direct`
      - `Official OEM warranty`
      - `Local RMA center support`
  - **Brand Card Geometry**:
    - 4-column balanced grid on desktop (11 active partner cards + 1 interactive 12th card: "Explore Full OEM Catalog (50+ Brands)"). This completely eliminates the awkward empty gap!
    - Clean logo vessel with light industrial contrast background (`#F8FAFC`), padded and centered with crisp aspect ratio preservation (`object-fit: contain`).
    - Brand Metadata:
      - Primary brand name (`font-weight: 750; font-size: 15px`).
      - Equipment Domain Tag (e.g., `PV Modules & Tier-1 Cells`, `Hybrid Inverters & VFDs`, `Industrial Copper Cables`, `High-Voltage Battery ESS`).
      - Official Verification Status Pill: glowing emerald dot (`#059669`) with `Verified OEM Partner`.
    - Hover Interaction: Clean border elevation (`border-color: #0F172A` / `#00F2FE`), subtle shadow, quick arrow link.
  - **Responsive Behavior**:
    - Desktop (>= 1024px): 4 columns.
    - Tablet (768px - 1023px): 3 columns.
    - Mobile (< 768px): Refined horizontal cards (logo left, info right) with no badge wrapping or truncation.

### Option 2: Domain-Segmented Subsystem Partner Hub
- **Concept**: Interactive equipment domain tabs allowing contractors to filter manufacturer partners by their technical domain:
  - `All Partners (11)`
  - `Inverters & Power Electronics (Growatt, GoodWe, Solis, Inverex, Fox)`
  - `Solar PV Modules (Trina Solar, Jinko Solar, CanadianSolar, SolarMax)`
  - `Battery ESS Storage (BYD)`
  - `Transmission & Cabling (Pakistan Cables)`
- **Pros**: Instantly helps EPC engineers find certified vendors for a specific trade.
- **Cons**: Adds extra filter state overhead when 11 brands can be viewed at a glance.

### Option 3: Cybernetic Midnight OEM Showcase
- **Concept**: Dark midnight theme matching Section 6's Obsidian/Cyan command deck style.
- **Visuals**: `#081226` background, glowing cyan perimeter borders (`rgba(0, 242, 254, 0.25)`), telemetry integration badges (`SEMS Portal Ready`, `ShinePhone Cloud`, `FusionSolar Compatible`).
- **Pros**: High visual drama and cybernetic continuity with Section 6.
- **Cons**: Can feel overly heavy if adjacent sections are light slate/white.

---

## Hallmark Floor Compliance Checklist
1. All colors declared at `:root` via CSS variables.
2. No `transition: all`; specific transitions for `transform`, `border-color`, and `box-shadow`.
3. `:focus-visible` with 2px offset on all interactive brand cards.
4. Natural sentence-case labels (no uppercase eyebrows or tracked small caps).
5. Grid tracks use `minmax(0, 1fr)`.
6. Reduced motion fallbacks configured.
