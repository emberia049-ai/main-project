# Sticky Navbar Smart Refactoring & Overlay Collision Resolution Plan
Target: resources/js/Layouts/StorefrontLayout.vue and resources/views/app.php  
Reference Issue: User uploaded media_1793615982600_560bb987.png (Floating Search & Cart overlaying Brands and Deals in sticky mode)  
Status: PROPOSED FOR USER REVIEW (Under /plan and /hallmark)

---

## 1. Goal Description

The user requested:
> "yeh sticky bar jab hoti hai to tab right side pe aik buttons as overlay ban jate hain. is k liye think and then update . behtar hai navbar k items bi smartly kuch kar kr do."

When the user scrolls down, the sticky navigation rail activates (isScrolled = true). In this state:
1. Two floating circular action buttons (Search and Cart) appear on the right side and physically overlay directly on top of the "Brands" and "Deals" buttons.
2. The navbar categories crowd together because the mini-brand logo (& BIGHOUZ) is added on the left (~125px) and sticky actions are added on the right (~85px), shrinking the available track width by ~210px.

This plan solves both problems with an intelligent, cohesive, and robust e-commerce sticky header architecture.

---

## 2. Root Cause Analysis

```
Normal Mode (isScrolled = false) - Fits 1240px container:
[All Categories v] --- [Inverters] [Batteries] ... [Brands] [Deals] -----------------

Sticky Mode Current Bug (isScrolled = true) - Total width = 1335px > 1240px:
[& BIGHOUZ] [All Categories v] --- [Inverters] ... [Brands] [Deals] 
                                                        |-- OVERLAY --|
                                                        [Search] [Cart]
```

1. Dual Right-Anchor Conflict:
   - Deals was placed at the end of .bh-primary-nav__list with margin-left: auto !important.
   - .bh-sticky-actions was placed outside .bh-primary-nav__track also with margin-left: auto.
   - Both competed for the exact same right edge coordinates.
2. overflow: visible !important:
   - resources/views/app.php forced overflow: visible !important on .bh-primary-nav__track.
   - When the row width exceeded the container, the track did not clip or wrap; it spilled past its bounds, right underneath the sticky action buttons.
3. No Dynamic Density Management:
   - All 10 department links (some with very long labels like "Electrical Accessories" [160px] and "Tools & Hardware" [135px]) remained in the DOM with full width, ignoring the fact that mini-brand and action buttons reduced available space.
4. Height Asymmetry:
   - .bh-sticky-action-btn was styled at 36px x 36px, exceeding the rail's strict 34px height discipline.

---

## 3. Proposed Smart Architecture

### A. Dedicated Right Actions Cluster (.bh-primary-nav__actions)
Instead of having Deals inside the category track while Sticky Actions is an uncoordinated overlay:
- Move Deals into a unified right-hand actions container (.bh-primary-nav__actions).
- Normal Mode:
  - Displays: [Deals] button.
  - Symmetrical bookends: [All Categories v] on left, [Deals] on right.
- Sticky Mode:
  - Displays: [Deals] + [Search] + [Cart (0)] side-by-side in a single cohesive flex group (gap: 8px).
  - Strict 34px height discipline across all 3 controls.
  - flex: 0 0 auto; margin-left: auto; guarantees this group is ALWAYS cleanly pinned to the right edge and can never be overlapped by categories.

### B. Smart Category Prioritization & "More v" Dropdown
To smartly handle navbar items when horizontal space is constrained in sticky mode:
1. Core Anchor Departments (Always visible in sticky and normal mode):
   - Inverters
   - Batteries
   - Solar Panels
   - PV Structure
   - Wires & Cables
2. Secondary Departments (Adaptive density):
   - Electrical Accessories
   - VFDs
   - LED Lights
   - Tools & Hardware
   - Brands
3. Smart Sticky Adaptation:
   - In Normal Mode: All departments are displayed across the track.
   - In Sticky Mode:
     - Secondary departments fold cleanly into a sleek "More v" dropdown button.
     - Clicking "More v" reveals a clean Midnight Navy floating menu with the secondary departments.
     - Result: The sticky rail is spacious, elegant, and never crowded:
       [& BIGHOUZ] [All Categories v] | Inverters | Batteries | Solar Panels | PV Structure | Wires & Cables | More v | [Deals] [Search] [Cart 0]
     - Note: Full catalog is also accessible at all times via [All Categories v].

### C. Strict Track Isolation & Overflow Mask
- Change .bh-primary-nav__track to:
  - flex: 1 1 0% !important;
  - min-width: 0 !important;
  - overflow: hidden !important;
- This ensures categories will NEVER spill over or overlap any adjacent buttons under any screen size.

### D. Pixel-Perfect 34px Button Discipline
- Update .bh-sticky-action-btn:
  - height: 34px !important; width: 34px !important; border-radius: 6px !important;
  - Frosted Midnight Navy styling (background: rgba(255, 255, 255, 0.1) !important; border: 1px solid rgba(255, 255, 255, 0.18) !important;)
  - Hover: background: var(--bh-gradient-action) !important; border-color: rgba(255, 255, 255, 0.3) !important;

---

## 4. Verification Plan

1. Compilation: npm run build
2. Automated Tests:
   - vendor/bin/phpunit tests/Isolated/StorefrontShellDesignTest.php tests/Isolated/BladeRetirementGateTest.php tests/Isolated/StorefrontCatalogTest.php tests/Isolated/HomepageDesignTest.php
   - Gate requirement: 24/24 (100%) passing.
3. Visual Verification with Headless Edge:
   - Capture normal header at scroll 0 (actual_header_normal_check.png).
   - Capture sticky header at scroll 350px (actual_header_sticky_smart_verified.png).
   - Verify zero overlap between Deals, Search, Cart, and category links.
   - Verify "More v" dropdown and clean spacing.

