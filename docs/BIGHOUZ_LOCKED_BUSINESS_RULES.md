# Bighouz locked business rules (client + patent)

**Status:** Authoritative for Phase-1 Laravel scope (no Shopify/WP/ERP).  
**Supersedes:** Informal “Category 1st, Seller 2nd override” wording in early voice notes.  
**Last updated:** 2026-03-21

## Stakeholders (5 roles)

| Role | `user_type` / flags | Responsibility |
|------|---------------------|----------------|
| Admin / Moderator | `admin`, staff roles | Quality approval (`approved`), publish policy, commission settings, escrow |
| Brand Partner | `seller` + `seller_type=brand_partner` | Canonical product (Form 1), B2B inquiry on main catalog |
| Seller Partner | `seller` + seller/reseller types | Import upstream SKIN, commercial terms, marketplace supply |
| Store Partner | `seller` + `store_partner` | Import seller listing, add margin, B2C via store URL / SKIN link |
| Customer | `customer` | Browse, cart/checkout on allowed offers |

## Product model

| Layer | Storage (today) | Target (patent-aligned) |
|-------|-----------------|-------------------------|
| Canonical (Form 1) | `products` + translations, media, specs | Locked downstream; admin quality gate before marketplace |
| Commercial (Form 2) | Partially on `products`; import terms on `product_seller_map` | Full commercial fields per seller/store map row |
| Identity | `product_seller_map` + `encrypted_product_skin_hashes` | Move toward deterministic SKIN + D-SKIN + DAG (`parent_map_id`, depth) |

## Commission (locked Nov 2026 voices)

1. **Admin quality approval stays:** New canonical listings require `approved` (and usually `published`) before marketplace import. Removing the per-product commission *gate* does not remove quality approval.
2. **Global mode**
   - **OFF** `vendor_commission_activation` **or** `seller_commission_type = product_based` → product-wise manual commission required before approve (`admin_commission_rate` > 0).
   - **ON** + `category_based` (or default additive strategy) → category + seller additive resolution; approve UI not blocked by missing product commission.
3. **Category tree (3 levels):** Walk leaf → parent → root; first node with `commision_rate > 0` wins for the category leg. Types: `percentage` | `flat`/`amount` on `commission_rate_type`.
4. **Seller special (additive, not override):** If source seller’s `shops.commission_percentage > 0`, add shop commission (using `shops.commission_type`) to category commission in **rupee/minor units**, then apply downstream reseller split from category’s `seller_commission_rate` where lineage differs.
5. **Legacy product fields:** If additive totals are zero, fall back to `products.admin_commission_*`, then `vendor_commission` global %.
6. **Per-product manual commission:** Optional when global product-wise mode ON; may remain as admin override on product edit.

## Storefront behaviour (dual surface)

| Entry | Expected UX |
|-------|-------------|
| Main site `/product/{slug}` (no store SKIN) | Canonical story; **B2B quantity inquiry**, not default retail cart for brand-led offers |
| Store / SKIN `/product/{slug}/{e_skin}` or `/store/{slug}` | Store partner commercial price, stock, delivery; **B2C cart/checkout** |
| QR | One QR per store + per imported offer URL; package installed, **not wired in app yet** |

## Settlement (escrow)

- Customer pays → hold until delivery + paid gates (existing wallet credit path).
- Split order line using `CommissionResolverService` + `ProductSellerMap` lineage; extend for **store margin** and 3-tier wallets (partial: `PlatformLedger`, `upstream_merchandise_paisa` / `store_merchandise_paisa`).

## Subscriptions

- Brand / Seller / Store **subscription packages** gate features (`seller_subscription` addon); **selling commission is separate** per sale (voice note 3).

## Out of scope Phase-1

Shopify/WordPress sync, ERP/CRM, full patent claim litigation text, automatic payout to external rails without provider activation.

## Conflicts resolved in documentation

| Earlier idea | Locked rule |
|--------------|-------------|
| Seller commission overrides category | **Additive sum** of category + seller shop rate |
| Category commission “priority 1” blocks seller special | Seller shop rate only applies when configured; both amounts **add** |
| Auto-live without any admin touch | **Quality approval required**; auto = no manual *commission* on each product in category mode |
| Patent full SKIN formula in production | **Partial:** serial + SKU + encrypted hash; not full PLT-ENT-STR-PRD-SHA256 pipeline |

## Code anchors

- `App\Services\CommissionResolverService`
- `App\Http\Controllers\OrderController` (checkout split)
- `resources/views/backend/product/products/index.blade.php` (approval gate)
- `resources/views/backend/sellers/seller_commission/index.blade.php` (global switch copy)
- `tests/Feature/CommissionResolverTest.php`, `SellerMapCommercialTest.php`, `PlatformLedgerSettlementTest.php`