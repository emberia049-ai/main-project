# Precision Command Header & Design System Typography Overhaul Plan

## Goal Description
Resolve 4 core defects highlighted in the user audit:
1. **Search Button Geometry Pinch**: Eliminate the asymmetrical optical gap between the search button and the pill cap by converting to either an integrated flush industrial cap or a mathematically concentric radial inset.
2. **Account Menu Stacking Context Trap (Z-Order Bug)**: Fix the stacking context hierarchy where `.bh-site-header` (`z-index: 25`) causes the Account dropdown to be clipped underneath `.bh-primary-nav` (`z-index: 40`).
3. **Primary Navbar Height Justification**: Unify all navbar interactive elements ("All Categories", category links, "Brands", "Deals") to an exact 36px component height standard with matched baseline alignment and hover geometry.
4. **Design System Typography Elevation**: Integrate Google Fonts (`Plus Jakarta Sans` for headings, `Inter` for interface, tabular numerals for industrial specs), define an optical letter-spacing system, and replace generic fallback type.

---

## User Review Required

> [!IMPORTANT]
> **Stacking Context Architecture**: We will adjust the stacking order so `.bh-site-header` has `z-index: 45` and `.bh-primary-nav` has `z-index: 35`. When the user scrolls down, `.bh-primary-nav--scrolled` transitions to `z-index: 50`. This permanently prevents dropdowns from being clipped behind the navbar.

> [!TIP]
> **Typography Pairing Selection**: The recommended pairing is **Plus Jakarta Sans** (Headings & Brand, weights 700/800) + **Inter** (Interface & Navigation, weights 500/600) with tabular numerals enabled for product specs and prices.

---

## Root Cause Analysis

### 1. Search Button Optical Misalignment
- **Current Issue**: The container has `height: 42px; border-radius: 999px;` (21px radius arc). Inside it, a 34px circle button sits with `padding: 0 4px 0 ...`. Because the parent cap curves at 21px, placing a 34px circle inside it creates an uneven gap on the corners vs the right edge. Furthermore, the FontAwesome `fa-magnifying-glass` icon has an optical slant that pulls down-left.
- **Solution Options**:
  - **Option A (Integrated Industrial Cap - Recommended)**: Full-height (42px) action button seamlessly integrated into the right end with `border-radius: 0 999px 999px 0`, creating a solid, purposeful industrial command button like McMaster-Carr / Amazon Industrial.
  - **Option B (Mathematically Concentric Inset Circle)**: Strict concentric positioning where parent has `padding: 3px;` and button is `36px x 36px` inside `42px` height, using `display: grid; place-items: center;` with optical compensation on the SVG icon.

### 2. Account Dropdown Behind Navbar (Z-Index Failure)
- **Current Issue**: In `StorefrontLayout.vue`:
  - `.bh-site-header` has `z-index: 25`
  - `.bh-primary-nav` has `z-index: 40`
  - Child `.bh-header-account-menu` has `z-index: 100`, but is constrained to the stacking context of `.bh-site-header`.
  - When opened, the dropdown renders physically underneath `.bh-primary-nav`.
- **Solution**:
  - Assign `.bh-site-header` `z-index: 45`.
  - Assign `.bh-primary-nav` `z-index: 35`.
  - On scroll (`.bh-primary-nav--scrolled`), elevate sticky nav to `z-index: 50` so it stays above page content.

### 3. Navbar Heights & Geometry Not Justified
- **Current Issue**:
  - "All Categories" button: heavy 36px block.
  - Category links: raw 13px text links with baseline padding only.
  - "Deals": soft pink pill with different padding and height.
  - Result: 3 completely mismatched visual objects on the same line.
- **Solution**:
  - Standardize **every interactive item** to `height: 36px; display: inline-flex; align-items: center;`.
  - All category links receive subtle rounded interactive targets (`border-radius: 6px; padding: 0 10px;`) with smooth hover feedback.
  - "Deals" receives the exact same 36px height with refined berry accent styling.
  - All items vertically align along the exact same center axis of the 44px navbar.

### 4. Typography System Elevation
- **Current Issue**: `resources/views/app.php` loads no web fonts; `:root` defines `--bh-font-heading: Manrope` and `--bh-font-interface: Inter`, but without font files, Windows falls back to Segoe UI.
- **Solution**:
  - Preconnect and load **Inter** (400, 500, 600, 700) and **Plus Jakarta Sans** (600, 700, 800) in `resources/views/app.php`.
  - Configure optical tracking in `bighouz-design-tokens.css`:
    - Display headings: `letter-spacing: -0.025em;`
    - Small labels & metadata: `letter-spacing: 0.01em;`
    - Industrial SKU/prices: `font-variant-numeric: tabular-nums;`

---

## Proposed Changes

### Component 1: Typography & Global Fonts
#### [MODIFY] `resources/views/app.php`
- Inject Google Fonts preconnect and stylesheet link:
  ```html
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  ```

#### [MODIFY] `public/assets/css/bighouz-design-tokens.css`
- Update font tokens:
  ```css
  --bh-font-interface: 'Inter', system-ui, -apple-system, sans-serif;
  --bh-font-heading: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
  ```

---

### Component 2: Stacking Context & Stacking Order
#### [MODIFY] `resources/js/Layouts/StorefrontLayout.vue`
- Update `.bh-site-header`:
  ```css
  .bh-site-header {
      position: relative;
      z-index: 45; /* Above static primary nav */
      background: var(--bh-surface) !important;
  }
  ```
- Update `.bh-primary-nav`:
  ```css
  .bh-primary-nav {
      position: sticky;
      top: 0;
      z-index: 35; /* Below open dropdowns when at top */
  }
  .bh-primary-nav--scrolled {
      z-index: 50; /* Above page content when sticky */
  }
  ```
- Update `.bh-header-account-menu`:
  ```css
  .bh-header-account-menu {
      position: absolute;
      top: calc(100% + 8px);
      right: 0;
      z-index: 100;
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
  }
  ```

---

### Component 3: Search Bar Button Alignment
#### [MODIFY] `resources/js/Layouts/StorefrontLayout.vue`
- Update search submit button to seamless integrated industrial cap:
  ```css
  .bh-site-header .bh-header-search {
      height: 42px;
      padding: 0 0 0 16px;
      border-radius: 999px;
      overflow: hidden;
  }
  .bh-site-header .bh-header-search__submit {
      width: 48px;
      height: 42px;
      border-radius: 0 999px 999px 0;
      display: grid;
      place-items: center;
      background: var(--bh-gradient-action);
  }
  ```

---

### Component 4: Primary Navbar Item Height Justification
#### [MODIFY] `resources/js/Layouts/StorefrontLayout.vue`
- Unify interactive height to 36px across all navbar elements:
  ```css
  .bh-primary-nav__inner {
      min-height: 44px;
      display: flex;
      align-items: center;
  }
  .bh-nav-categories {
      height: 36px;
      padding: 0 14px;
      border-radius: 6px;
      display: inline-flex;
      align-items: center;
  }
  .bh-nav-link {
      height: 36px;
      padding: 0 12px;
      border-radius: 6px;
      display: inline-flex;
      align-items: center;
      font-size: 13.5px;
      font-weight: 600;
  }
  .bh-nav-link:hover {
      background: var(--bh-slate-100);
      color: var(--bh-brand);
  }
  .bh-nav-link--deals {
      height: 36px;
      padding: 0 14px;
      border-radius: 6px;
      display: inline-flex;
      align-items: center;
  }
  ```

---

## Verification Plan

### Automated Tests
1. Isolated test suite validation:
   ```powershell
   vendor/bin/phpunit tests/Isolated/StorefrontShellDesignTest.php tests/Isolated/BladeRetirementGateTest.php tests/Isolated/StorefrontCatalogTest.php tests/Isolated/HomepageDesignTest.php
   ```
2. Production asset compilation:
   ```powershell
   npm run build
   ```

### Visual Verification via Headless Edge
1. Capture desktop screenshot with Account dropdown open (`1280x900`) to confirm dropdown sits 100% on top of primary nav.
2. Capture zoomed screenshot of search submit button to confirm zero optical distortion.
3. Capture navbar screenshot to verify all buttons and links share identical 36px vertical bounds.

