# M7 — Current homepage surface audit

**Date:** 2026-11-20  
**North star:** All-in-one marketplace (not solar/industrial primary tone).  
**Sources:** In-repo code and config only.

## Render path

| Layer | Source | Notes |
|-------|--------|-------|
| Controller | `app/Http/Controllers/HomeController.php` | `index()` → `Inertia::render('Storefront/Home/Index', …)` |
| DTO | `app/Http/Resources/Storefront/HomePageResource.php` | Merges `config/bighouz_homepage.php` + live featured/brands/categories |
| Page | `resources/js/Pages/Storefront/Home/Index.vue` | **165 lines**. The earlier 4,722-line industrial page and its scoped CSS are gone. Marketplace layout CSS is `public/assets/css/bighouz-home-marketplace.css`, linked from `resources/views/app.php`. |
| Shell | `resources/js/Layouts/StorefrontLayout.vue` | S01–S03 utility, header, mega nav |
| Config | `config/bighouz_homepage.php` | Marketplace copy; `show_industrial_depth` default **false** |

## Active template sections (marketplace fold)

Order in the current `Index.vue` template:

1. `HomeHero`
2. `HomeHowItWorks`
3. `HomeBenefitsCard`
4. `HomeCategoryGrid`
5. `HomeCompareHint`
6. `HomeFeaturedOffers`
7. `HomeProductRail` (today's products, max 4)
8. `HomePartnerPaths`
9. `HomeTechnology`
10. `HomeTrustStrip`
11. `HomeBrandRail`
12. `HomeFinalCta`
13. `QuickViewDialog`

`show_industrial_depth` remains in `config/bighouz_homepage.php` and defaults to false. The slim page does not branch on it. Solar/industrial sections are not mounted.

## Dead / legacy script in `Index.vue`

The pre-slim carousel, sizing tabs, and equipment-catalog script are gone. The current `Index.vue` has no `carouselSlides` and no scoped style block.

`HomeController::index` does not pass `precisionImages` or `inverterUrl`. It still passes listing props the slim page does not mount, including `heroSlides`, `flashDeal`, and `categoryCollections`.

## CSS coupling risk

Shared classes `.bh-container`, `.bh-section-title`, `.bh-catalog-section`, and `.bh-catalog-grid` are no longer defined in an `Index.vue` scoped block. They live in `public/assets/css/bighouz-home-marketplace.css`, scoped to `body.bh-inertia.bh-homepage`.

Loaded on Inertia: `resources/views/app.php` links `bighouz-design-tokens.css`, `bighouz-design-system.css`, `bighouz-design-components.css`, `bighouz-storefront-shell.css`, and `bighouz-home-marketplace.css`.

## Feature flags (`bighouz_homepage.features`)

| Flag | Default | Effect |
|------|---------|--------|
| `show_industrial_depth` | false | Present in config. The current home page does not read it. |
| `skin_trademark` | false | SKIN ™ treatment |
| `unverified_claims` | false | Claim gating |

## Analytics (`resources/js/lib/homeAnalytics.js`)

Events: `home_view`, `hero_cta_click`, `category_tile_click`, `partner_cta_click`, `skin_learn_click`, `featured_product_click`, `brand_tile_click`. **No** `compare_cta_click` / `how_it_works_step` yet.

## Tests baseline

| Test | Covers |
|------|--------|
| `tests/Isolated/HomepageDesignTest.php` | Blade `index_v2`, CSS tokens — **not Inertia home** |
| Built assets in `public/build/` | Prior Vite bundle includes full Index CSS |

**Gap:** Inertia marketplace home lacks isolated contract tests — add in M7 ship slice 4c.

## Traceability gaps (S01–S15)

Documented in `docs/homepage-spec-traceability.md`: **S11–S13 missing** (how-it-works, trust strip, compare education).

## Related commerce (out of M7 scope)

Commission, settlement, dual storefront: `docs/BIGHOUZ_LOCKED_BUSINESS_RULES.md`, `docs/COMMERCE_PATENT_ROADMAP.md`. Homepage remains presentation-only.