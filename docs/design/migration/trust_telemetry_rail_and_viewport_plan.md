# Technical Design & Implementation Plan: Section 2 (Trust & Telemetry Rail) & Dynamic 100vh Fold

## Goal Description
On large desktop screens, dedicating the entire `100vh` viewport exclusively to the Hero section caused vertical over-expansion and made the screen feel isolated ("ajeeb"). The objective is to redesign **Section 2: High-Yield Trust & Telemetry Rail** (`.bh-trust-rail`) and integrate it directly into the desktop first fold, so that:
$$\text{Top 3 Headers (158px)} + \text{Hero Showcase} + \text{Trust \& Telemetry Rail (84px)} = \mathbf{100dvh}$$
When a visitor arrives on any desktop resolution, they immediately see the complete ecosystem:
1. Navigation & utility tier.
2. Active hero slide (headline, kinetic CTAs, 3D equipment stage, interactive carousel).
3. Ground-level 4-pillar trust console (Hardware Integrity, Nationwide Logistics, Technical Datasheets, B2B Tender Desk) anchoring the fold.
4. Below the fold, the catalog matrix begins naturally.

---

## Visual & Ergonomic Design Ideas

### 1. Structural Harmony (Reference Match)
Based on the reference template (`media_1793716738544_4a208f56.jpg`):
- **Base Ground**: Crisp white `#FFFFFF` surface with a 1px hairline top separator (`#E2E8F0`) meeting the dark hero stage with an energetic transition.
- **4-Column Distribution**: `grid-template-columns: repeat(4, minmax(0, 1fr))` on desktop.
- **Hairline Vertical Column Dividers**: Subtle `1px` `#E2E8F0` divider between cards (height 60%) that gracefully fades out when hovering adjacent cards.

### 2. Micro-Interactions & Hover Dynamics (Hallmark Compliant)
- **Icon Container**: `44px × 44px` with `border-radius: 10px`, background `#F1F5F9`, holding a high-definition industrial icon (`#081B33`).
- **Interactive State**:
  - Card gently lifts: `transform: translateY(-2px);`
  - Icon container transitions to brand berry gradient (`#b81768` $\to$ `#820d44`) with luminous shadow `0 4px 14px rgba(184, 23, 104, 0.28)`.
  - Icon turns pure white `#FFFFFF`.
  - Card background gains subtle `#F8FAFC` warmth with soft elevation shadow.
- **Strict Hallmark Floor Rules**:
  - No `transition: all`. Only `transform`, `opacity`, `background-color`, `border-color`, `box-shadow`.
  - No purple-to-blue gradients; no small caps or tracked capitals.
  - `:focus-visible` on any actionable link or card.

### 3. Precision Telemetry Content (The 4 Pillars)
| Pillar | Icon | Headline | Micro-Copy & Utility Link |
| :--- | :--- | :--- | :--- |
| **01. Hardware Integrity** | `fa-shield-halved` / `fa-gear` | **Hardware Integrity** | 100% genuine Tier-1 solar equipment with verifiable manufacturer warranties. |
| **02. Nationwide Logistics** | `fa-truck-fast` | **Nationwide Logistics** | Secured pallet transport and insured rapid delivery across all Pakistan regions. |
| **03. Technical Datasheets** | `fa-file-shield` | **Technical Datasheets** | Direct access to IEC compliance certificates, dimensional diagrams & specs. |
| **04. B2B Tender Desk** | `fa-building-circle-check` | **B2B Tender Desk** | Volume wholesale pricing, FBR tax invoices & dedicated account managers. |

---

## Viewport Height Distribution Mathematics

```mermaid
flowchart TD
    subgraph Fold1 ["Complete First Viewport Fold (100dvh)"]
        H1["Tier 1: Utility Bar (36px)"]
        H2["Tier 2: Brand Header (74px)"]
        H3["Tier 3: Category Navbar (48px)"]
        HERO["Hero Showcase (calc(100dvh - 158px - 84px))<br/>- Dynamic 3D Pedestal Stage (max-height: min(420px, calc(100dvh - 300px)))<br/>- Kinetic Headline & CTAs<br/>- Bottom Carousel Navigation"]
        RAIL["Section 2: High-Yield Trust & Telemetry Rail (84px)<br/>- 4 Pillars: Hardware Integrity | Nationwide Logistics | Datasheets | B2B Desk"]
    end
    FOLD2["Section 3: Industrial Department Matrix (Below the Fold)"]
    
    H1 --> H2 --> H3 --> HERO --> RAIL --> FOLD2
```

### Desktop Layout Rules ($\ge 992\text{px}$)
- Total Headers: $36\text{px} + 74\text{px} + 48\text{px} = 158\text{px}$.
- Trust Rail: height $\approx 84\text{px}$ (padding: $18\text{px} \ 0$).
- Hero Showcase:
  ```css
  min-height: calc(100dvh - 158px - 84px) !important;
  max-height: calc(100dvh - 158px - 84px) !important; /* on large screens */
  ```
  Or flex-shrink resilient:
  ```css
  min-height: calc(100dvh - 242px);
  padding: clamp(14px, 2vh, 32px) 0;
  ```
- Pedestal Stage Render:
  ```css
  max-height: min(420px, calc(100dvh - 310px));
  ```

### Mobile & Tablet Layout Rules ($< 992\text{px}$)
- Hero reverts to `auto` height with fluid padding.
- Section 2 Trust Rail adapts responsively:
  - **Tablet ($640\text{px} - 991\text{px}$)**: 2-column grid (`repeat(2, minmax(0, 1fr))`).
  - **Mobile ($< 640\text{px}$)**: Clean single-column vertical cards or horizontal snap-scroll track with zero horizontal overflow (`overflow-x: clip`).

---

## User Review Required

> [!IMPORTANT]
> **Actionable Link Destinations**:
> - Should **B2B Tender Desk** trigger a direct navigation (e.g. `/shops/create` or a Tender Quotation modal), and **Technical Datasheets** link to the documentation/catalog filter?
> - Or should all 4 trust cards remain informative interactive badges with rich hover dynamics?

> [!TIP]
> **Fold Geometry**:
> By setting Hero + Trust Rail = `calc(100dvh - 158px)`, the entire desktop viewport is saturated with high-signal content without a single pixel wasted or awkwardly stretched.

---

## Proposed File Changes
- **`resources/js/Pages/Storefront/Home/Index.vue`**:
  - Update `.bh-hero-showcase` desktop viewport height calculation to account for the docked 84px Trust Rail.
  - Refine `.bh-trust-rail` CSS rules (84px compact console layout, 4-column grid, vertical hairline dividers, luminous berry hover states, `:focus-visible`).
  - Add responsive tablet (`repeat(2, 1fr)`) and mobile rules.

---

## Verification Plan
1. **Compilation**: `npm run build` with zero Vite errors.
2. **PHP Test Suite**: `php artisan test tests/Feature/AdminDashboardRefactorTest.php tests/Feature/LoginSubmissionTest.php`.
3. **Headless Chrome Visual Verification**:
   - Capture desktop screenshot (1440x900) confirming that Utility Bar + Header + Navbar + Hero + Trust Rail fit 100% inside the 900px viewport without scrolling.
   - Capture mobile screenshot (390x844) confirming clean responsive reflow.

