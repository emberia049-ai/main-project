# Implementation Plan: Dynamic 100vh Hero Viewport, Seamless Background Blending and Mobile Ergonomics

## Goal Description
Enhance the Storefront Hero section across three core pillars:
1. **Seamless Equipment and Background Integration**: Ensure all three slide images (Hybrid Inverters, TOPCon Solar, LiFePO4 ESS) blend seamlessly into the background without appearing as detached cutouts, with soft pedestal floor feathering and physical under-pedestal neon floor blooms.
2. **Dynamic 100vh Desktop Viewport Fold**: Ensure that on desktop screens (where elements remain in a single row without wrapping), the combined height of the three top header bars (Utility bar + Site Header + Primary Navbar approx 158px) plus the Hero section dynamically fills **exactly 100% of the viewport height (100vh / 100dvh)** without initial scrolling.
3. **Responsive Mobile Re-Architecture and Controls Fix**: Solve the mobile carousel issue where floating '<' and '>' navigation arrows collide with the headline and text. Re-architect mobile controls into a unified, thumb-friendly bottom cluster ([ < ] [ o - o ] [ > ]) centered cleanly beneath content, with centered typography and fluid proportional scaling.

---

## User Review Required

> [!IMPORTANT]
> **Mobile Carousel Controls Re-Positioning**:
> On mobile and tablet screens (< 992px), the side '<' and '>' arrow buttons will be moved out of the center floating position and integrated directly into the bottom indicator bar alongside the dots ([ < ] [ o - o ] [ > ]). This guarantees zero collision with headline text or CTAs, and provides an ergonomic thumb zone at the bottom of the screen.

> [!NOTE]
> **100vh Desktop Viewport Calculation**:
> On screens >= 992px, the hero section will use `min-height: calc(100dvh - 158px)` with `justify-content: center` so that the entire hero section sits centered in the remaining viewport space, completely fitting the first screen fold on any monitor resolution (1080p, 1440p, 1366x768 laptop, etc.).

---

## Architecture and Visual Flow

```mermaid
flowchart TD
    subgraph D["Desktop Mode: >= 992px"]
        H1["Topbar: 36px"]
        H2["Site Header: 74px"]
        H3["Primary Navbar: 48px"]
        H_TOT["Total Headers = 158px"]
        
        HERO_D["Hero Section: calc(100dvh - 158px)"]
        GRID_D["2-Column Grid: Copy Left 1.15fr | 3D Stage Right 0.85fr"]
        ARROWS_D["Side Arrows: Positioned in Outer Margins"]
        DOTS_D["Dots: Anchored Centered at Bottom"]
        
        H_TOT --> HERO_D
        HERO_D --> GRID_D
    end

    subgraph M["Mobile / Tablet Mode: < 992px"]
        M_TOP["Sticky Mobile Header: ~56px"]
        HERO_M["Hero Section: Auto Height Proportional Fluid Padding"]
        STAGE_M["1. 3D Stage (order: -1, max-height: clamp(200px, 34vh, 280px))"]
        COPY_M["2. Centered Copy (Badge, Title, Lead, Full-Width CTAs)"]
        PILLARS_M["3. Compact 3-Pillar Telemetry Grid"]
        CONTROLS_M["4. Unified Bottom Control Bar: [ < ] [ o - o ] [ > ]"]
        
        M_TOP --> HERO_M
        HERO_M --> STAGE_M
        STAGE_M --> COPY_M
        COPY_M --> PILLARS_M
        PILLARS_M --> CONTROLS_M
    end
```

---

## Proposed Changes

### Component 1: Visual Asset Harmonization and Chroma Keying
- **Solar TOPCon Bifacial Slide**:
  Convert `media_1793728783132_76e31f65.jpg` to transparent 32-bit PNG with smooth edge anti-aliasing via CDP headless canvas script (`public/assets/img/precision/hero_solar_stage.png`).
- **Inverter and Battery Slides**:
  Update `public/assets/img/precision/hero_power_stage.png` from `media_1793728783164_468372a0.png` and `public/assets/img/precision/hero_battery_stage.png` from `media_1793728783174_a991f655.png`.
- **Pedestal Floor Dissolve**:
  Add soft bottom alpha mask on `.bh-stage-power-render`:
  `mask-image: linear-gradient(to bottom, black 86%, transparent 100%)`
  `-webkit-mask-image: linear-gradient(to bottom, black 86%, transparent 100%)`
  This eliminates any hard line at the base of the circular metallic platform, letting it melt into the card floor.
- **Physical Under-Pedestal Floor Bloom**:
  Configure a dual-layer lighting setup on the stage:
  - Upper ambient back-glow behind equipment (`bh-stage-glow`).
  - Under-pedestal floor reflection bloom (`bh-pedestal-floor-bloom`): `radial-gradient(ellipse 70% 25% at 50% 92%, var(--pedestal-glow) 0%, transparent 72%)`.

---

### Component 2: Reactive Hero Carousel Template (`Storefront/Home/Index.vue`)
#### [MODIFY] `resources/js/Pages/Storefront/Home/Index.vue`
- Restructure carousel arrows and dots into a semantic, unified control container:
```html
<!-- Unified Carousel Controls (Desktop: Side Margins | Mobile: Bottom Unified Bar) -->
<div class="bh-hero-carousel-controls" role="region" aria-label="Slide navigation">
    <button
        type="button"
        class="bh-hero-arrow bh-hero-arrow--prev"
        aria-label="Previous slide"
        @click="prevSlide"
    >
        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
    </button>
    <div class="bh-hero-pagination" role="tablist" aria-label="Slide indicators">
        <button
            v-for="(slide, sIdx) in carouselSlides"
            :key="slide.id"
            type="button"
            class="bh-hero-dot"
            :class="{ 'bh-hero-dot--active': activeSlideIndex === sIdx }"
            :aria-label="`Go to slide ${sIdx + 1}: ${slide.badge}`"
            :aria-selected="activeSlideIndex === sIdx"
            role="tab"
            @click="goToSlide(sIdx)"
        >
            <span class="sr-only">Slide {{ sIdx + 1 }}</span>
        </button>
    </div>
    <button
        type="button"
        class="bh-hero-arrow bh-hero-arrow--next"
        aria-label="Next slide"
        @click="nextSlide"
    >
        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
    </button>
</div>
```
- In the 3D Stage visual container:
  Add the under-pedestal floor reflection element:
```html
<div class="bh-hero-stage">
    <div class="bh-stage-glow bh-anim-glow" :style="{ ... }"></div>
    <div class="bh-pedestal-floor-bloom" :style="{ ... }"></div>
    <img
        class="bh-stage-power-render bh-anim-render"
        :src="currentSlide.image"
        ...
    >
</div>
```

---

### Component 3: CSS Styles and Responsive Architecture (`Storefront/Home/Index.vue`)
#### [MODIFY] `resources/js/Pages/Storefront/Home/Index.vue` (Styles)
1. **Dynamic Desktop 100vh Sizing (>= 992px)**:
```css
@media (min-width: 992px) {
    .bh-hero-showcase {
        min-height: calc(100vh - 158px);
        min-height: calc(100dvh - 158px);
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: clamp(20px, 3vh, 48px) 0 clamp(24px, 3.5vh, 48px);
    }
    .bh-hero-showcase__grid {
        height: 100%;
        align-items: center;
    }
    .bh-stage-power-render {
        max-height: min(490px, calc(100dvh - 240px));
        width: auto;
    }
    .bh-hero-arrow--prev {
        left: clamp(12px, 2vw, 28px);
        top: 50%;
        transform: translateY(-50%);
        position: absolute;
    }
    .bh-hero-arrow--next {
        right: clamp(12px, 2vw, 28px);
        top: 50%;
        transform: translateY(-50%);
        position: absolute;
    }
    .bh-hero-pagination {
        position: absolute;
        bottom: 18px;
        left: 50%;
        transform: translateX(-50%);
    }
}
```

2. **Mobile / Tablet Re-Architecture (< 992px)**:
```css
@media (max-width: 991.98px) {
    .bh-hero-showcase {
        min-height: auto;
        padding: clamp(20px, 4vw, 32px) 0 clamp(36px, 5vw, 54px);
    }
    .bh-hero-showcase__grid {
        grid-template-columns: 1fr;
        gap: 20px;
        padding-inline: 18px;
    }
    .bh-hero-showcase__visual {
        order: -1;
        display: flex;
        justify-content: center;
        width: 100%;
    }
    .bh-hero-stage {
        min-height: auto;
        width: 100%;
    }
    .bh-stage-power-render {
        max-height: clamp(210px, 34vh, 280px);
        width: auto;
        margin: 0 auto;
    }
    .bh-hero-showcase__copy {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    .bh-hero-badge {
        margin-inline: auto;
        margin-bottom: 14px;
    }
    .bh-hero-title {
        font-size: clamp(24px, 5.8vw, 32px);
        text-align: center;
        max-width: 95%;
        margin-inline: auto;
    }
    .bh-hero-lead {
        font-size: 13.5px;
        text-align: center;
        margin: 12px auto 20px;
        max-width: 95%;
    }
    .bh-hero-actions {
        width: 100%;
        max-width: 380px;
        flex-direction: column;
        margin-inline: auto;
        gap: 10px;
        margin-bottom: 20px;
    }
    .bh-hero-btn {
        width: 100%;
        height: 46px;
        justify-content: center;
    }
    .bh-hero-pillars {
        width: 100%;
        max-width: 480px;
        margin-inline: auto;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
        padding: 10px 12px;
    }
    .bh-pillar-col {
        flex-direction: column;
        text-align: center;
        gap: 6px;
    }
    .bh-pillar-sep {
        display: none;
    }

    /* Unified Bottom Carousel Controls (Prev + Dots + Next) */
    .bh-hero-carousel-controls {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 18px;
        margin-top: 22px;
        position: static;
        width: 100%;
    }
    .bh-hero-arrow {
        position: static;
        transform: none;
        width: 38px;
        height: 38px;
        font-size: 13px;
    }
    .bh-hero-arrow:hover {
        transform: scale(1.08);
    }
    .bh-hero-pagination {
        position: static;
        transform: none;
    }
}
```

3. **Pedestal Floor Dissolve and Under-Pedestal Bloom**:
```css
.bh-stage-power-render {
    mask-image: linear-gradient(to bottom, black 86%, transparent 100%);
    -webkit-mask-image: linear-gradient(to bottom, black 86%, transparent 100%);
}

.bh-pedestal-floor-bloom {
    position: absolute;
    bottom: -2%;
    left: 50%;
    transform: translateX(-50%);
    width: 80%;
    height: 70px;
    border-radius: 50%;
    filter: blur(28px);
    z-index: 1;
    pointer-events: none;
    animation: bhFloorBloomPulse 6s ease-in-out infinite alternate;
}
```

---

## Verification Plan

### Automated Build and Test Suite
1. Run Vite frontend build:
   `npm run build` (ensure 0 compilation errors, clean manifest update)
2. Run Laravel feature tests:
   `php artisan test tests/Feature/AdminDashboardRefactorTest.php`
   `php artisan test tests/Feature/LoginSubmissionTest.php`

### Visual Verification via Headless Screenshots
1. **Desktop 100vh Fold Verification**:
   Capture screenshots at 1920x1080, 1440x900, and 1366x768.
   Confirm that the 3 topbars + Hero section fit completely within the first fold with 0 scroll required.
2. **Seamless Background Integration**:
   Inspect Slide 1, Slide 2, and Slide 3. Confirm that the circular metallic pedestals melt smoothly into the hero floor, the under-pedestal neon floor blooms glow naturally, and zero hard rectangular borders exist.
3. **Mobile and Tablet Responsive Verification**:
   Capture mobile screenshots at 390x844 (iPhone 14/15) and 412x915 (Android).
   Confirm:
   - '<' and '>' arrow buttons DO NOT collide or overlap with the headline.
   - Arrow buttons and dots form an integrated, thumb-friendly cluster at the bottom.
   - Text is centered and balanced.
   - The 3-pillar telemetry strip is neatly organized without overflowing.
   - Primary and secondary buttons are easy to tap (46px height).

