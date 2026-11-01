# Implementation Plan: Mobile Storefront Modernization (Header, Search, Chips & Drawer)

Modernize the mobile navigation experience on small screens (< 992px) to match high-end native commerce applications, replacing hidden elements with a sticky app bar, high-precision search, swipeable horizontal category chips, and a rich slide-out drawer hub.

---

## Goal Description
On mobile and tablet screens (< 992px), the desktop navigation bar was previously hidden completely, depriving mobile users of quick departmental browsing. The mobile header lacked utility actions (Helpline, Track Order, Seller Portal) and had a rudimentary search bar. 

This change introduces:
1. **App-Style Sticky Mobile Bar**: Brand logo, Category Drawer trigger, Cart action with live badge count, and direct Account link.
2. **Dedicated High-Precision Search Bar**: Lead magnifying glass, auto-suggestions dropdown, clear input, and Berry action submit button.
3. **Touch-Swipeable Category Chips Strip**: Seamless horizontal scrolling pills (`⚡ Deals`, `Solar Panels`, `Inverters`, `Batteries`, `VFD's`, `Wire & Cables`, `Electrical Accessories`, `Brands`).
4. **Slide-Out Drawer Hub**: Slide-in drawer integrating the full category hierarchy, user greeting, and utility portals (Helpline `+92 333 3120595`, Track Order, PKR currency, Become a Seller).

---

## User Review Required

> [!IMPORTANT]
> **Mobile Space Allocation**: The mobile header will feature 3 compact vertical zones: (1) App Bar (46px), (2) Search Bar (44px), (3) Horizontal Category Chips Strip (38px). The Category Chips Strip smoothly scrolls horizontally with touch gestures and keeps all 9 departments 1 tap away.

> [!NOTE]
> All changes are self-contained in `resources/js/Layouts/StorefrontLayout.vue` and its scoped styles, preserving backward compatibility and certified test suites.

---

## Proposed Changes

### Storefront Layout Component
#### [MODIFY] [`resources/js/Layouts/StorefrontLayout.vue`](file:///g:/.web-projects/naveed-bhi/main-project/resources/js/Layouts/StorefrontLayout.vue)

1. **Mobile Top App Bar**:
   - Render `.bh-mobile-app-bar` on screens `< 992px`.
   - Left: Drawer toggle button `<button class="bh-mobile-menu-btn" @click="openCategoryDialog">` with `<i class="fa-solid fa-bars"></i>` and Brand Logo link.
   - Right: Direct Wishlist link, Cart action with live badge count (`.nsd-header-action-badge`), and Account link.

2. **Mobile Search Bar**:
   - Modernize `.bh-storefront-shell__mobile-search`:
     - Container with 1.5px border, rounded corners, lead magnifying glass icon.
     - Berry submit button (`#a91560`) with white magnifying glass icon.
     - Integration with `<SearchSuggestions />` component for mobile suggestions.

3. **Touch-Swipeable Category Chips Strip (`.bh-mobile-category-strip`)**:
   - Render directly beneath the search bar.
   - Touch-scrollable container (`overflow-x: auto`, `scrollbar-width: none`, `-webkit-overflow-scrolling: touch`).
   - First Chip: `⚡ Deals` in high-gloss berry gradient with pulsing lightning icon.
   - Following Chips: Level 0 categories from `$page.props.navigationCategories` (`Solar Panels`, `Inverters`, `Batteries`, `VFD's`, `Wire and Cables`, `Electrical Accessories`, `LED Lights`, `Tools and Hardware`, `PV Structure`) + `Brands`.

4. **Slide-Out Drawer Hub Integration**:
   - Enhance `.bh-category-drawer`:
     - Drawer header with user greeting (or Login/Register CTA).
     - Utility portal section with high-contrast touch rows:
       - Helpline call shortcut: `<a href="tel:+923333120595">` with phone icon.
       - Track Order shortcut: `<a :href="routes.trackOrder">` with truck icon.
       - Currency pill: `PKR (Rs.)`.
       - Become a Seller shortcut: `<a :href="routes.sellerJoin">` with store icon.
     - Department category tree with expand/collapse and child subcategories.

5. **Scoped CSS Refactoring**:
   - Add responsive styles for `.bh-mobile-app-bar`, `.bh-mobile-category-strip`, `.bh-mobile-chip`, and drawer enhancements.
   - Ensure zero layout shift and touch target compliance (min 44px for primary taps).

---

## Architecture Diagram

```mermaid
flowchart TD
    Shell["Storefront Shell (Mobile < 992px)"]
    Shell --> TopBar["Sticky Mobile App Bar<br/>(Drawer Toggle · Logo · Wishlist · Cart Badge · User)"]
    Shell --> SearchBar["High-Precision Search Bar<br/>(Lead Icon · Search Input · Berry Submit · Live Autocomplete)"]
    Shell --> ChipsStrip["Swipeable Category Chips Strip<br/>(⚡ Deals · Solar Panels · Inverters · Batteries · VFDs · Cables · Brands)"]
    Shell --> PageContent["Main Page Slot<br/>(Home / Catalog / Detail)"]
    Shell --> BottomNav["Mobile Bottom Navigation Bar<br/>(Home · Categories · Cart · Account)"]
    
    TopBar -.->|Taps Hamburger| DrawerHub["Slide-Out Drawer Hub<br/>(User Info · Categories Tree · Helpline · Track Order · Currency · Become Seller)"]
```

---

## Verification Plan

### Automated Tests
1. **Asset Compilation**:
   ```powershell
   npm run build
   ```
   Verify 0 compilation errors, valid CSS/JS chunks.
2. **PHPUnit Certified Test Suite**:
   ```powershell
   vendor/bin/phpunit tests/Isolated/BladeRetirementGateTest.php tests/Isolated/StorefrontShellDesignTest.php tests/Isolated/StorefrontCatalogTest.php tests/Isolated/HomepageDesignTest.php
   ```
   Verify all tests continue to pass 100%.

### Manual Verification
1. Open browser responsive view at `375px` (iPhone), `414px`, and `768px` (iPad).
2. Verify sticky app bar remains fixed at top with logo, hamburger, and cart count.
3. Test horizontal touch scrolling on the category chips strip (check `⚡ Deals`, `Solar Panels`, `Inverters`, `Batteries`).
4. Test mobile search input: type "inverter" and verify live suggestions appear on mobile.
5. Tap hamburger button and verify slide-out drawer displays categories + Helpline, Track Order, Currency, and Become a Seller.

