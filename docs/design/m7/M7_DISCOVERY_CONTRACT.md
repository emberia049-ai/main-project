# M7 Discovery contract (home + cards)

## Routes (Inertia shared)

| Key | Route name | Use |
|-----|------------|-----|
| `search` | search | Primary shop entry |
| `compare` | compare | Compare list page |
| `compareAdd` | compare.addToCompare | POST from ProductCard |
| `compareReset` | compare.reset | Clear list |
| `skinExplain` | skin.explain | SKIN education |

## ProductCard actions

| Action | Auth | Feedback |
|--------|------|----------|
| View / Choose options | Guest OK | Navigate to PDP |
| Quick view | Guest OK | Modal |
| Compare | Guest OK (session) | Toast via `compareAdded` label |
| Wishlist | Customer | Login prompt |

## Labels (`homeLabels`)

Required: `compare`, `compareAdded`, `quickView`, `chooseOptions`, `viewProduct`, `compareHintTitle` (optional if component uses config).

## Analytics extensions

| Event | When |
|-------|------|
| `how_it_works_view` | S11 in viewport (optional mount) |
| `compare_hint_click` | S13 CTA |
| `compare_header_click` | Header tool |
| `featured_product_click` | existing |

Implement in `resources/js/lib/homeAnalytics.js`.

## Empty states

- Featured rail hidden if zero products (`v-if="products.length"`).
- Categories: grid hidden if empty.
- Compare hint always shown (educational).

## Non-goals

PDP spec tables, cart drawer redesign, checkout.