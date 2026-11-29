# Admin Phase B — marketplace catalog (kickoff scope)

**Status:** **In progress** (Phase 14). Seller and product moderation Inertia pages now use `AdminLayout` + `AdminInertiaChrome`. Phase A (MVP ops chrome) is complete (`AdminInertiaNav`, `AdminInertiaNavParityTest`).

## First migration candidates (high traffic, commerce MVP)

| Screen | Named route (today) | Inertia target | Notes |
|--------|---------------------|----------------|-------|
| Product moderation list | `admin.moderation.products` | `Admin/Moderation/Products.vue` | Deep-linked from Inertia nav already |
| Seller moderation list | `admin.moderation.sellers` | `Admin/Moderation/Sellers.vue` | Same |
| Category commission (Blade) | `business_settings.vendor_commission` | Keep Blade or thin Inertia wrapper | Settlement-free |

## Phase B acceptance (per screen)

1. Page renders inside `AdminLayout` with shared `adminNav`.  
2. Feature test: admin 200, non-admin blocked.  
3. No change to payout, KYC storage, or wallet writers.  
4. Optional: one Playwright smoke if customer/seller visible surface is unchanged.

## Out of scope for Phase B

POS, addon marketplace, and long-tail CRUD remain Phase C–D (`ADMIN_MIGRATION_PHASES.md`).