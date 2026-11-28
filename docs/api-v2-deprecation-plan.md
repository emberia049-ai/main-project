# API v2 deprecation and parity plan

**Status:** Phase B guards implemented behind `COMMERCE_API_LEGACY_ENABLED` (default `true`).  
**Aligned with:** `docs/system-map.md` — MVP spine is web Inertia + named services; API v2 is legacy mobile surface.

## Goal

Move new commerce behavior to the **web MVP spine** (`CustomerCheckout`, `PaymentIntentRecorder`, `PaymentConfirmation`, `CustomerRefundWorkflow`, guarded payouts) and shrink API v2 to a documented, sunset-ready subset.

## Surfaces

| Area | MVP (keep / extend) | API v2 (legacy) | Action |
|------|---------------------|-----------------|--------|
| Checkout / place order | `customer.checkout.store`, legacy web checkout **contained** | `POST api/v2/order/store`, cart + shipping helpers | **Deprecate** mobile order creation; return `410` or documented sunset header once clients migrate |
| Payments | `customer.payment.gateway.*`, `webhooks.payment.gateway` | `payments/pay/cod`, `payments/pay/wallet`, `payments/pay/manual`, Stripe/Razorpay token routes | **Deprecate** direct pay writers; clients must use payment intents + gateway flow |
| Refunds | `customer_refund_requests` + admin workflow | `refund-request/send`, `refund-request/get-list` (legacy table) | **Deprecate** v2 refund intake after client cutover |
| Wallet | `wallets` + `wallet_transactions` (web) | `wallet/history`, `payments/pay/wallet` | **Read-only** on v2 until mobile uses web wallet UI or new thin API |
| Catalog / cart (read-mostly) | Inertia storefront | `carts`, `products`, `shops`, wishlists | **Retain** short term; no new business rules on v2 |
| Seller submodule | Inertia seller area | `api/v2/seller/*` | **Parity review** per screen; deprecate duplicate order/payment writers |

## Deprecation phases

### Phase A — Document (complete in Phase 3)

- Publish this plan; tag high-risk endpoints in code comments and OpenAPI (if added later).
- No mobile client changes required yet.

### Phase B — Guard (implemented)

- Middleware `legacy_api_commerce` on:
  - `POST api/v2/order/store`
  - `POST api/v2/payments/pay/*`
  - `POST api/v2/refund-request/send`
- When `COMMERCE_API_LEGACY_ENABLED=false` (default **true** until clients migrate), return **410 Gone** with JSON body pointing to web MVP URLs.

### Phase C — Remove (post mobile cutover)

- Delete or stub controllers after 90-day notice.
- Keep **read-only** catalog/cart endpoints one release longer for installed apps.

## Parity checklist (before Phase B guards)

| Capability | Web MVP | API v2 today | Gap |
|------------|---------|--------------|-----|
| SKIN lineage checkout | Yes (`ProductSellerMap`) | Unclear / legacy cart | v2 must not bypass lineage validation |
| Payment intent | Yes | No | v2 missing |
| Gateway webhook confirm | Yes | Partial PSP routes | Consolidate on `PaymentGatewayWebhookController` |
| Customer refund MVP | Yes | Legacy `refund_requests` | Different tables |
| Seller/courier payout | Admin + seller Inertia | Limited / none | v2 N/A |

## Client communication

1. Announce sunset of **order store** and **legacy payment pay** endpoints.
2. Provide web deep links for checkout and payment until a thin v3 API exists.
3. Track adoption via nginx/app logs on guarded routes.

## Non-goals

- Rewriting all ~288 API v2 routes in one pass.
- Changing Sanctum auth or seller API packaging in Phase 3.