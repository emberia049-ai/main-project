# Admin Phase B — marketplace catalog (kickoff scope)

**Status:** **Phase B complete** (Phase 20). All MVP ops screens above plus **commission settings** use `AdminLayout` + `AdminInertiaChrome`. Phase C: long-tail Blade admin CRUD.

## First migration candidates (high traffic, commerce MVP)

| Screen | Named route (today) | Inertia target | Notes |
|--------|---------------------|----------------|-------|
| Product moderation list | `admin.moderation.products` | `Admin/Moderation/Products.vue` | Deep-linked from Inertia nav already |
| Seller moderation list | `admin.moderation.sellers` | `Admin/Moderation/Sellers.vue` | Same |
| Seller KYC queue | `admin.seller_kyc.index` | `Admin/SellerKyc/Index.vue` | On `AdminLayout` (index + show) |
| Seller payouts list | `admin.seller_payouts.index` | `Admin/SellerPayouts/Index.vue` | On `AdminLayout` (index + show) |
| Courier payouts list | `admin.courier_payouts.index` | `Admin/CourierPayouts/Index.vue` | On `AdminLayout` (index + show) |
| Order fulfillment list | `admin.fulfillment.orders` | `Admin/Orders/FulfillmentIndex.vue` | On `AdminLayout` (index + show) |
| COD remittances list | `admin.cod_remittances.index` | `Admin/CodRemittances/Index.vue` | On `AdminLayout` (read-only) |
| Customer refunds list | `admin.refund_requests.index` | `Admin/RefundRequests/Index.vue` | On `AdminLayout` (index + show) |
| Wallet deposit requests | `admin.deposit_requests` | `Admin/Deposits/Index.vue` | On `AdminLayout` (read-only queue) |
| Commission settings | `business_settings.vendor_commission` | `Admin/Commission/Index.vue` | On `AdminLayout`; posts to existing `business_settings.update` |

## Phase B acceptance (per screen)

1. Page renders inside `AdminLayout` with shared `adminNav`.  
2. Feature test: admin 200, non-admin blocked.  
3. No change to payout, KYC storage, or wallet writers.  
4. Optional: one Playwright smoke if customer/seller visible surface is unchanged.

## Out of scope for Phase B

POS, addon marketplace, and long-tail CRUD remain Phase C–D (`ADMIN_MIGRATION_PHASES.md`).