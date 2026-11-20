# Homepage spec traceability (S01–S15)

| Spec | Inertia / Laravel surface |
|------|---------------------------|
| S01 Utility | `StorefrontLayout.vue` utility bar; tokens `--bh-shell-utility-bg` |
| S02 Header | `StorefrontLayout.vue` search + tools |
| S03 Nav | `StorefrontLayout.vue` mega menu + `navigationCategoryTree` |
| S04 Hero | `components/home/HomeHero.vue` |
| S05 Benefits | `components/home/HomeBenefitsCard.vue` |
| S06 Categories | `components/home/HomeCategoryGrid.vue` + `HomeController` counts |
| S07 Partners | `components/home/HomePartnerPaths.vue` + `config/bighouz_homepage.php` |
| S08 SKIN | `components/home/HomeTechnology.vue` + `/how-skin-works` |
| S09 Featured | `HomePageResource` + `HomeFeaturedOffers.vue` + `ProductCard` `offerType` |
| S10 Brands | `components/home/HomeBrandRail.vue` |
| S11 How it works | `components/home/HomeHowItWorks.vue` + `config/bighouz_homepage.php` `how_it_works` |
| S12 Trust strip | `components/home/HomeTrustStrip.vue` + `config/bighouz_homepage.php` `trust_strip` |
| S13 Compare hint | `components/home/HomeCompareHint.vue` + `config/bighouz_homepage.php` `compare_hint` |
| S14 Final CTA | `components/home/HomeFinalCta.vue` |
| S15 Footer | `StorefrontFooter.vue` |
| §9 Analytics | `resources/js/lib/homeAnalytics.js` |
| §7 DTO | `app/Http/Resources/Storefront/HomePageResource.php` |

Feature flags: `config/bighouz_homepage.php`, shared as `homeFeatureFlags` in `HandleInertiaRequests`.

## M7 narrative pack

- `docs/design/m7/M7_NARRATIVE_SPEC_v1.md`
- `docs/design/m7/M7_SECTION_STORYBOARD.md`
- `docs/design/m7/M7_DISCOVERY_CONTRACT.md`
- `docs/design/m7/M7_VISUAL_QA_CHECKLIST.md`

## Related docs (commerce + patent)

Homepage S01–S15 is **presentation only**. Commerce logic (commission, SKIN, settlement, dual storefront) lives in:

- `docs/BIGHOUZ_LOCKED_BUSINESS_RULES.md`
- `docs/BIGHOUZ_REQUIREMENTS_GAP_MATRIX.md`
- `docs/COMMERCE_PATENT_ROADMAP.md`
