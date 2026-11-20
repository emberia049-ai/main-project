# M7 Visual & a11y QA checklist

## Pre-release

- [ ] Home loads with `show_industrial_depth=false` and **no solar copy** in visible DOM
- [ ] Focus rings visible on hero CTAs, category tiles, header tools (Compare, Cart, Wishlist)
- [ ] Touch targets ≥44px on header tools and primary CTAs
- [ ] No horizontal scroll at 390px / 992px / 1280px
- [ ] `prefers-reduced-motion`: hero orbit / animations respect reduced motion
- [ ] Color contrast: navy on lavender, plum CTAs on white (WCAG AA spot check)

## Automated

```bash
vendor/bin/phpunit tests/Isolated/HomepageDesignTest.php
vendor/bin/phpunit tests/Isolated/StorefrontShellDesignTest.php
# After M7: tests/Isolated/HomeInertiaMarketplaceTest.php
```

## Manual

1. Guest: home → category → product card → quick view → add compare → header compare
2. Partner CTA from hero secondary
3. SKIN block → how-skin-works

## Token references

- `--bh-spec-lavender`, `--bh-spec-industrial-navy`, `--bh-spec-purple-700`, `--bh-spec-commerce-magenta`
- Source: `public/assets/css/bighouz-design-tokens.css`