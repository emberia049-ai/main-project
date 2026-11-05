# Section 6: Midnight Navy B2B Procurement Desk Plan

## 1. Context & Objectives
Section 6 represents the enterprise commercial procurement gateway for Bighouz Precision Industrial. 

While Sections 1–5 cater to individual product browsing and scale-based system sizing, Section 6 addresses:
- Commercial EPC contractors procuring MW-scale projects.
- Industrial factories and plazas requiring official tender quotes.
- Wholesale buyers needing FBR sales tax invoices and container-load logistics.

---

## 2. Hallmark Invariants & Floor Rules
- **Rule 1 (Tokens)**: Every color and font declared at `:root` (`--bh-navy-primary`, `--bh-navy-dark`, `--bh-cyan-400`, etc.).
- **Rule 2 (No transition: all)**: Explicit property transitions (`transition: transform 0.2s ease, border-color 0.2s ease`).
- **Rule 6 (Focus rings)**: Instant `:focus-visible` with `outline: 2px solid #00F2FE`.
- **Rule 9 (No tracked capital eyebrows)**: Untracked sentence case for tags and kicker badges.
- **Rule 10 (No glued arrows)**: Dedicated flex gap (`gap: 8px`).
- **Rule 11 (No card in card)**: Integrated command deck structure without multi-level card nesting.

---

## 3. Design Options for Section 6

### Option A: The EPC Contracting Command Deck (Recommended)
Transforms the flat text box into a high-authority procurement deck:
- **Left Column**:
  - Kicker: `Enterprise procurement & tender support`
  - Headline: `Supplying an Industrial Solar Project, Factory or Housing Development?`
  - Narrative: `Connect directly with authorized manufacturer distribution channels. Submit your Bill of Quantities (BOQ) for wholesale tier pricing, verified FBR sales tax invoices, and priority container logistics.`
  - **3 Contractor Trust Badges**:
    1. `FBR Sales Tax Invoices`: 100% compliant corporate tax credits & adjustment returns.
    2. `Container & Pallet Logistics`: Priority dispatch from Karachi & Lahore bonded warehouses.
    3. `PEC Engineering Signoff`: Technical single-line diagrams (SLD) & net-metering approval assistance.
- **Right Column (Procurement Action Deck)**:
  - Deep obsidian card container with glowing cyan perimeter.
  - Response SLA badge: `Fast Turnaround: Within 2 Hours (Working Hours)`.
  - Primary Action: `Submit BOQ & Request Tender Pricing →`.
  - Secondary Action: `B2B Engineering Assistance & WhatsApp Desk`.

---

### Option B: The Dual-Track Marketplace Hub (Buyer BOQ + Seller Onboarding)
- **Track 1**: Commercial EPC Buyers (Submit BOQ, Request Wholesale Tenders).
- **Track 2**: Authorized Tier-1 Importers & Manufacturers (Register inventory, reach installers across Pakistan).

---

### Option C: The Streamlined Cybernetic Fast-Track Strip
- Ultra-compact horizontal banner with glowing cyan border, 4 contractor spec pills, and prominent CTAs. Takes minimal vertical height.

---

## 4. Verification Plan
- Automated feature tests (`php artisan test tests/Feature/AdminDashboardRefactorTest.php tests/Feature/LoginSubmissionTest.php`).
- Isolated blade retirement test (`php artisan test tests/Isolated/BladeRetirementGateTest.php`).
- Visual verification across desktop (1440px) and mobile (390px).
