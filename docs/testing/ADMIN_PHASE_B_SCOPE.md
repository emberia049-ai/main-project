# Admin Phase B — marketplace catalog (kickoff scope)

**Status:** **In progress** (Phase 16). Moderation, **Seller KYC**, and **seller payouts** (index/show) use `AdminLayout` + `AdminInertiaChrome`. Phase A (MVP ops chrome) is complete (`AdminInertiaNav`, `AdminInertiaNavParityTest`).

## First migration candidates (high traffic, commerce MVP)

| Screen | Named route (today) | Inertia target | Notes |
|--------|---------------------|----------------|-------|
| Product moderation list | `admin.moderation.products` | `Admin/Moderation/Products.vue` | Deep-linked from Inertia nav already |
| Seller moderation list | `admin.moderation.sellers` | `Admin/Moderation/Sellers.vue` | Same |
| Seller KYC queue | `admin.seller_kyc.index` | `Admin/SellerKyc/Index.vue` | On `AdminLayout` (index + show) |
| Seller payouts list | `admin.seller_payouts.index` | `Admin/SellerPayouts/Index.vue` | On `AdminLayout` (index + show) |
| Category commission (Blade) | `business_settings.vendor_commission` | Keep Blade or thin Inertia wrapper | Settlement-free |

## Phase B acceptance (per screen)

1. Page renders inside `AdminLayout` with shared `adminNav`.  
2. Feature test: admin 200, non-admin blocked.  
3. No change to payout, KYC storage, or wallet writers.  
4. Optional: one Playwright smoke if customer/seller visible surface is unchanged.

## Out of scope for Phase B

POS, addon marketplace, and long-tail CRUD remain Phase C–D (`ADMIN_MIGRATION_PHASES.md`).