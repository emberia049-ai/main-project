# Vue migration design direction

This direction evolves the active `docs/design/DESIGN_SYSTEM_V1.md` and existing storefront work. It does not replace role layouts with a single dashboard shell or treat the static homepage mock as catalog truth.

## Shared foundations, role-specific surfaces

- Keep the approved Precision Industrial palette, Manrope/Inter pairing, 4px spacing base, 48px control target, 12px card shape, visible focus and reduced-motion support.
- Build Vue foundations as primitive → semantic → component tokens. Keep marketplace components in shared homes; keep Admin, Seller, Delivery and Storefront shells separately tuned for their information density.
- Preserve the five configured storefront themes as explicit visual variants until routes and settings show which are active. Theme selection must not decide or fabricate catalog facts.
- Reuse existing header, product-card, footer, category and async listing contracts as migration evidence. Do not replace them with the generic placeholder preview.

## Distinctive marketplace patterns to map and build

### Equipment-family discovery grid

The existing `EquipmentFamilyGrid.vue` is an unintegrated starting point: it accepts real category items, has a neutral image fallback and an empty state. Connect it to the real category/search routes after the controller and route contracts are resolved. Remove sample category names and unsupported promotion language from any rendered path.

### Specification provenance rail

For technical product facts, present value and unit together with the available source type: manufacturer document, seller-supplied value, normalized catalog field or unavailable. Show document links only where they exist. Keep unknown, conflicting or absent fields explicit; do not imply certification, verification or suitability from layout styling.

### Seller offer comparison

Compare offers by the selected product/variant, named seller, displayed price and unit, seller responsibility, and only the shipping/availability terms the source provides. Make `Ask seller` or `Request quote` a first-class action when the flow is enquiry-led. Keep required details visible at narrow widths; label seller-specific conditions rather than blending them into a marketplace promise.

## Trust and interaction rules

- A trust cue requires a real source field and an approved meaning. No generic official, verified, warranty, free-delivery or stock badge.
- Every offer card and spec document link must preserve real Laravel routes, permissions, query state and server decisions.
- Use visible text and icon/shape together for status. Include loading, empty, unavailable, error and retry states without suggesting stock or price is confirmed.
- Compact comparison may scroll horizontally only inside a labeled region; the whole page must reflow. Keep keyboard focus visible and dialogs/drawers operable without pointer-only actions.

These are proposed Vue component contracts. They become implementation requirements only after their source fields, owners, route actions and available runtime evidence are mapped in the inventory.
