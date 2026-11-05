# Section 4 Option A: Integrated Vector Single-Line Diagram (SLD)

## Overview & Problem Resolution
In the previous implementation of the **Live Power Topology** schematic, the flow connector pills (`[DC Power]`, `[Bidirectional]`, `[AC Output]`) sat unanchored between node boxes with a tight 6px gap, causing them to collide with and overlap the card borders. In addition, the dual bottom cards squeezed long technical copy into narrow channels, violating the Hallmark Floor rule against "card-inside-a-card" nesting.

As approved, we implemented **Option A: The Integrated Vector Single-Line Diagram (SVG Conduit Busbar)** in [`resources/js/Pages/Storefront/Home/Index.vue`](file:///g:/web-projects/naveed-bhi/main-project/resources/js/Pages/Storefront/Home/Index.vue).

---

## Key Engineering Enhancements

1. **Zero Control Collision & Dedicated Conduit Tracks**:
   - Replaced loose flex connectors with structured vertical conduit tracks:
     - **DC Ingress Conduit Track**: Dedicated 38px vertical height with center line (`#0284C7`) and anchored `⌄ DC Power · 600V` pill.
     - **Split Y-Busbar Conduit Track**: Dedicated 44px vertical height featuring horizontal distribution crossbar and dual drops (`#10B981` ESS and `#38BDF8` AC).
     - Result: Minimum 8px clear air margin on all sides of every flow pill.
2. **True Electrical Busbar Stations (No Card-in-Card Nesting)**:
   - Station 1: **Solar PV Array Generation** (Amber `#F59E0B` photovoltaic terminal with `600V DC Max` / `1100V DC` ratings).
   - Station 2: **Power Conversion Hub** (Electric cyan `#00F2FE` central hub with `Active MPPT Tracking` live pulse).
   - Station 3: **Downstream Dual Terminals** (Emerald `#10B981` ESS & Net Metering + Cyber Indigo `#818CF8` Protected AC Living Loads).
3. **No Horizontal Squeeze**:
   - Balanced `grid-template-columns: minmax(0, 1fr) minmax(0, 1fr)` with vertical copy hierarchy. Technical descriptions have 100% width clearance with zero truncation.
4. **Dynamic Application Scaling**:
   - Dynamically adapts across **Residential** (51.2V DC Low-Voltage Bus, 6–10kW Hybrid, Villa AC), **Commercial** (HV Modular ESS 400V–800V, 50–100kW Three-Phase, Factory HVAC), and **Industrial / Agricultural** (Direct Solar Bus, 15HP–100HP VFD, Tubewell motors).
5. **Section 3 Deterministic Sort Order**:
   - Refined `findTaxonomyMeta` and `hardwareFamilies` computed property to sort strictly by `taxonomyKey` (`['inverter', 'batter', 'solar', 'vfd', 'wire', 'structure', 'electrical', 'light', 'tool']`), preventing keyword collision between Tools and Solar.

---

## Visual Validation Highlights
- **Desktop Residential**: Clean 600V DC conduit flow to 6kW–10kW Hybrid Hub, branching cleanly into 51.2V ESS and protected Villa AC loads.
- **Desktop Commercial**: 1100V DC high-voltage array feeding 50kW–100kW Three-Phase Inverter, branching into HV Modular ESS and factory HVAC loads.
- **Mobile Viewport**: Fully responsive single-column layout with zero text overlap and scaled telemetry metrics.

---

## Test Verification
- `npm run build`: Assets compiled cleanly in 3.65s (`vite v5.4.21`).
- `php artisan test tests/Feature/AdminDashboardRefactorTest.php tests/Feature/LoginSubmissionTest.php`: 10/10 tests passed in 7.26s.
- `php artisan test tests/Isolated/BladeRetirementGateTest.php`: 5/5 tests passed in 0.85s.
- Git commit: `8f45d46` (`feat(storefront): implement collision-free Option A Live Power Topology and Section 3 dynamic 9-category matrix`).
