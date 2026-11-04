# Section 4: Interactive Application & System Sizing Hub - Technical Design Plan

## Executive Overview
Section 4 (.bh-app-hub / .bh-application-section) bridges hardware procurement with real-world engineering deployments. Solar buyers (residential homeowners, EPC contractors, corporate facility managers, and agri-tubewell operators) do not buy isolated products; they procure balanced, engineered systems.

Currently, Section 4 suffers from:
1. Broken Visual Assets: solution_home.webp, solution_commercial.webp, and solution_industrial.webp are low-resolution legacy marketing banners with awkwardly cropped raster text ("Backup lutions for mily.").
2. Shallow Interactivity: The 3 tabs only swap static text descriptions without giving tangible engineering utility (BOM specs, capacity sizing, or component-level routing).
3. Hallmark Floor Violations: Missing explicit :focus-visible rings on tab buttons, generic button styling without micro-interactions, and tracked capital eyebrows (.bh-kicker).

---

## The 3 Application Scales (Data & Product Catalog Alignment)

| Application Profile | Target Scale | Core Architecture | Verified Pakistan Specs | Direct Catalog Query |
| :--- | :--- | :--- | :--- | :--- |
| Residential Solar & Backup | 3kW - 15kW Hybrid | Single & 3-Phase Hybrid Inverter + Low-Voltage 51.2V LiFePO4 ESS | 10ms UPS cutover, zero-export net metering, 15-45 kWh/day yield | /search?keyword=hybrid+inverter |
| Commercial & Industrial Rooftop | 20kW - 100kW Three-Phase | Three-Phase Multi-MPPT Inverters + High-Voltage Modular ESS | Diesel generator synchronizer, peak shaving, 90-450 kWh/day yield | /search?keyword=three+phase |
| Agricultural & Tubewell Pumping | 7.5kW - 75kW (10HP - 100HP) | IP65 Solar VFD Drive + DC Protection Switchgear | Sensorless vector motor drive, solar-grid changeover, 8-hr full irrigation | /search?keyword=vfd |

---

## 3 Architectural Directions for User Selection

### Option 1: The Engineered System BOM Blueprint & Live Energy Flow Schematic (Recommended)
- Concept: Treat the section like a precision engineering sizing tool.
- Left Column:
  - Scale switcher tabs with capacity tags (5kW - 15kW, 20kW - 100kW, 100kW+ / VFD).
  - 4-Part Modular BOM Architecture Breakdown:
    1. Inverter Stage: Recommended KW, phase count, MPPT trackers.
    2. Energy Storage Stage: Recommended LiFePO4 battery capacity, C-rate, DOD.
    3. PV Module Array: Module count, wattage, string voltage.
    4. Protection & Switchgear: DC/AC SPDs, isolators, changeovers.
  - Quick action chips linking directly to each component catalog search ([6kW Inverter], [10kWh Battery], [585W TOPCon Panels]).
  - Primary CTA: View Recommended BOM Equipment.
- Right Column (Visual Stage):
  - High-tech cybernetic Interactive Energy Flow Schematic (vector SVG with glowing animated telemetry pulses showing power flow: PV Panels -> Inverter -> Battery / Grid / Loads) accompanied by key real-time telemetry gauges (Efficiency 98.4%, UPS Transfer < 10ms, Daily Yield 42 kWh).
  - Zero raster text clipping, 100% crisp vector precision.

### Option 2: Photorealistic 3D Architectural Installation Renders + Spec Matrix
- Concept: Photorealistic visual realism paired with high-yield specification metrics.
- Visuals:
  - Generate 3 bespoke, museum-grade 3D architectural renders on deep obsidian radial backgrounds (no raster text!):
    - Residential: Modern luxury home with black glass rooftop solar panels, wall-mounted inverter and battery in a high-tech modern garage.
    - Commercial: Modern glass corporate facility / warehouse with high-density rooftop array and industrial switchgear.
    - Agricultural: Solar-powered agricultural irrigation station with high-torque motor pump, ground mount racks, and IP65 VFD cabinet.
- Content:
  - Interactive tab switcher.
  - Key installation deliverables checklist.
  - Live technical specifications badge grid (Rated Power, PV String Voc, Battery Chemistry, System Warranty).
  - Dual CTAs: View Recommended BOM Equipment and Request Sizing Consultation.

### Option 3: Interactive Dual-Stage Sizing Calculator (Interactive Load & BOM Selector)
- Concept: Allow users to actively adjust a sizing slider or preset buttons to see instantaneous BOM recommendations.
- Controls:
  - Users select application (Home / Office / Tubewell) and choose load tier (e.g. 5kW (1 AC), 10kW (2-3 ACs), 15kW (Full Villa)).
  - Dynamically recalculates: Recommended Inverter Model, Battery Capacity, Solar Array Size, Estimated Generation (kWh/month), and Estimated ROI Period (months).
  - Shows 3D render of the matched equipment package.

---

## Hallmark Design Floor Compliance Checklist

- [x] No transition: all: All transitions explicitly declared (transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease, background-color 0.15s ease).
- [x] Keyboard Accessibility: Strict :focus-visible ring (outline: 2px solid #00D2FF; outline-offset: 2px) on all tabs, action buttons, and BOM component chips.
- [x] Semantic Hierarchy: Untracked sentence-case category kicker (bh-app-kicker), h2 section heading, h3 application title, role="tablist" / role="tab" / aria-selected attributes.
- [x] Zero Raster Artifacts: No cut-off or pixelated text banners.
- [x] Reduced Motion: Fallbacks for @media (prefers-reduced-motion: reduce).
- [x] Mobile Responsiveness: Tab grid stacks fluidly; BOM chips remain touch-friendly (> 44px touch targets).

