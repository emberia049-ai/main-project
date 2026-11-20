# M7 — Current homepage surface audit

**Date:** 2026-11-20  
**North star:** All-in-one marketplace (not solar/industrial primary tone).  
**Sources:** In-repo code and config only.

## Render path

| Layer | Source | Notes |
|-------|--------|-------|
| Controller | `app/Http/Controllers/HomeController.php` | `index()` → `Inertia::render('Storefront/Home/Index', …)` |
| DTO | `app/Http/Resources/Storefront/HomePageResource.php` | Merges `config/bighouz_homepage.php` + live featured/brands/categories |
| Page | `resources/js/Pages/Storefront/Home/Index.vue` | **4722 lines** — template ~450 lines active marketplace; **~3500 lines scoped CSS** for legacy industrial UI |
| Shell | `resources/js/Layouts/StorefrontLayout.vue` | S01–S03 utility, header, mega nav |
| Config | `config/bighouz_homepage.php` | Marketplace copy; `show_industrial_depth` default **false** |

## Active template sections (marketplace fold)

Order when `show_industrial_depth` is false (default):

1. `HomeHero` — config-driven marketplace hero (`HomePageResource.hero`)
2. `HomeBenefitsCard` — four marketplace benefits
3. `HomeCategoryGrid` — discovery categories with counts
4. `HomePartnerPaths` — brand / seller / store CTAs
5. `HomeTechnology` — SKIN explainer block
6. `HomeFeaturedOffers` → `ProductCard` (quick view, compare, wishlist)
7. `HomeBrandRail`
8. `HomeFinalCta`
9. `QuickViewDialog`

Gated behind `show_industrial_depth` (off by default): trust rail, dept matrix, app hub, B2B desk — **solar/industrial copy and markup**.

## Dead / legacy script in `Index.vue`

Not referenced by current template:

- Lines ~50–193: precision hero carousel (`carouselSlides`, timers)
- Lines ~194–554: application sizing tabs, industrial category taxonomy mapping
- Lines ~614–735: equipment catalog tabs (`activeCatalogTab`, inverter/battery filters), `brandMetaMap` (solar OEM metadata)

Still passed from backend but unused in marketplace template:

- `precisionImages` (Growatt/Huawei solar assets)
- `inverterUrl` (category keyword fallback to “inverter”)
- Many listing props (`heroSlides`, `flashDeal`, `categoryCollections`, …) — available for future rails, not mounted in slim fold

## CSS coupling risk

Shared classes `.bh-container`, `.bh-section-title`, `.bh-catalog-section`, `.bh-catalog-grid` were defined only in `Index.vue` scoped block (lines ~1197–3950). Child components (`HomeFeaturedOffers`, `HomeBrandRail`) use those class names — **styles must live in global storefront CSS** after Index slimming.

Loaded on Inertia: `resources/views/app.php` links `bighouz-design-tokens.css`, `bighouz-design-system.css`, `bighouz-design-components.css`, `bighouz-storefront-shell.css`.

## Feature flags (`bighouz_homepage.features`)

| Flag | Default | Effect |
|------|---------|--------|
| `show_industrial_depth` | false | Hides solar/industrial sections |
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