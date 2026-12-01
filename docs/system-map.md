# Bighouz System Map (Authoritative Blueprint)

**Generated:** 2026-11-28  
**Method:** Static analysis of routes, controllers, services, models, frontend pages, migrations snapshot, and tests inventory. No runtime verification in this pass.

---

## One direction (target state)

Bighouz should be a **single marketplace spine** for store-partner commerce:

1. **Canonical storefront** — Inertia/Vue for home, catalog, cart, **customer checkout** (`CustomerCheckout` + SKIN lineage), order history.
2. **Commission & catalog** — `CommissionResolverService`, seller-map commercial attributes, catalog import/moderation.
3. **Order lifecycle** — COD default + optional manual transfer + gated online gateways; `payment_intents`; fulfillment (seller/courier/admin); `DeliveryEarning` on delivered+paid paths.
4. **Money out** — Seller/courier payout requests → admin approve → **paid** debits wallet via `PayoutSettlement` + `settlement_entries`.
5. **Legacy containment** — Legacy `CheckoutController`, multi-gateway blades, and API v2 mobile surfaces remain **read-only or behind feature flags** until explicitly retired; new behavior lives in named services and Feature tests.

**Non-goals for “complete”:** Full replacement of every admin blade, every API v2 controller, or every third-party gateway in one pass.

---

## Architecture overview

| Layer | Pattern |
|--------|---------|
| Framework | Laravel 10, PHP 8.2 |
| Web UI (new) | Inertia.js + Vue 3 (`resources/js/Pages/*`) |
| Web UI (legacy) | Blade under `resources/views/*` (admin, many payment callbacks) |
| API | `routes/api.php` — REST **v2** (`App\Http\Controllers\Api\V2\*`), Sanctum auth |
| Domain logic | `app/Services/*` (preferred for MVP slices) |
| Persistence | Eloquent `app/Models/*` + query builder in services; **runtime `ensureTable()`** on some MVP tables |
| Tests | `tests/Feature/*` (integration), `tests/Isolated/*` (SQLite/schema stubs), `tests/Unit/*` |

**Route loading** (`RouteServiceProvider::map`): `api`, `api_seller`, `admin`, `seller`, conditional addon routes, `refund`, `club_points`, `otp`, `offline_payment`, payment addon routes, `delivery_boy`, `auction`, `wholesale`, **`web`**.

Approximate route density (static count of `Route::` entries): **web ~301**, **admin ~407**, **seller ~143**, **api ~288** (plus addon route files).

---

## 1. Routes inventory (by domain)

### Storefront & catalog (`routes/web.php`)

| Area | Named routes (examples) | Controllers |
|------|-------------------------|-------------|
| Home & CMS | `home`, policies, `skin.explain`, flash deals | `HomeController`, `PageController`, `PolicyController` |
| Catalog | `product`, `shop.visit`, `search`, categories/brands | `HomeController`, `SearchController`, `ProductController` |
| **MVP cart** | `/cart/add`, `/cart/update`, `/cart/remove`, `ajax/cart` | `CustomCartController` |
| Legacy cart | `cart.*` | `CartController` |
| **MVP checkout** | `customer.checkout`, `customer.checkout.store` | `CustomerCheckoutController` → `CustomerCheckout` |
| Legacy checkout | `checkout.*`, `finalize_order_checkout`, `payment.checkout` | `CheckoutController` |
| Payment intent (MVP) | `customer.payment.show/store/status` | `CustomerPaymentIntentController` → `PaymentIntentRecorder` |
| Orders (customer) | `customerorders.*`, `purchase_history.*` | `PurchaseHistoryController` |
| Refunds (MVP) | `customer.refunds.*` | `CustomerRefundWorkflowController` |
| Brand B2B | brand inquiry routes | `CustomerBrandInquiryController` |
| Wallet (customer) | `wallet.index`, recharge, deposits | `WalletController` |
| Auth | `user.login`, `seller.login`, `admin.login`, registration | `Auth\*` |
| **Webhooks (MVP)** | (see `api.php`) also gateway return URLs | `PaymentGatewayWebhookController`, many `Payment\*` |

### Admin (`routes/admin.php`)

| Area | Examples | Controllers |
|------|----------|-------------|
| Operations dashboard | `admin.operations.dashboard` | `Admin\OperationalDashboardController` → `AdminOperationalReport` |
| Fulfillment | seller payout CRUD transitions | `Admin\OrderFulfillmentController` |
| Payouts | `admin.seller_payouts.*`, courier analog in `delivery_boy.php` | `Admin\SellerPayoutController`, `Admin\CourierPayoutController` |
| Moderation | sellers/products | `Admin\ModerationController` → `CatalogModeration` |
| Commission config | category/seller/global mode | `CommissionController` → `CommissionResolverService` |
| Brand partners | activity, inquiries | `Admin\BrandPartnerPortalController` |
| Refunds (MVP) | `admin.refund_requests.*` | `Admin\CustomerRefundWorkflowController` |
| Legacy admin | products, orders, reports, settings, addons | `AdminController`, `ReportController`, `BusinessSettingsController`, … (~400 routes) |

### Seller (`routes/seller.php`)

| Area | Examples | Controllers / services |
|------|----------|----------------------|
| Onboarding & shop | store setup | `Seller\OnboardingController`, `Seller\ShopController` → `SellerOnboarding` |
| Catalog import | marketplace import | `Seller\CatalogImportController` → `CatalogImport` |
| Products | CRUD, bulk | `Seller\ProductController` |
| Orders | fulfill transitions | `Seller\OrderController` |
| Payouts | `seller.payouts.*` | `Seller\SellerPayoutController` → `SellerPayoutLedger` |
| Brand partner | products, inquiries | `Seller\BrandPartnerPortalController` |
| Legacy seller | coupons, digital, POS hooks | various `Seller\*` |

### Courier / delivery (`routes/delivery_boy.php`)

| Area | Controllers / services |
|------|------------------------|
| Assignments, one-step delivery | `DeliveryBoyController` |
| COD collection / remittance (MVP) | `CourierCodCollection` (via controllers) |
| Payouts | `CourierPayoutController`, `Admin\CourierPayoutController` → `CourierPayoutLedger` |

### API v2 (`routes/api.php` + `api_seller.php`)

| Surface | Purpose |
|---------|---------|
| Auth, profile, addresses | Mobile customer |
| Catalog, cart, checkout (legacy API) | `Api\V2\CheckoutController`, `OrderController` |
| Wallets, club points | `Api\V2\WalletController` |
| Refunds (legacy table) | `Api\V2\RefundRequestController` |
| Seller submodule | `Api\V2\Seller\*` |
| **MVP webhook** | `POST /api/v2/webhooks/payment/gateway` → `PaymentGatewayWebhookController` |
| Many PSP tokens/callbacks | Stripe, Razorpay, bKash, PayPal, etc. |

### Addon / legacy route files (loaded conditionally)

`affiliate.php`, `auction.php`, `wholesale.php`, `pos.php`, `club_points.php`, `offline_payment.php`, `paytm.php`, `african_pg.php`, `seller_package.php`, `refund_request.php`, `otp.php`, `install.php`, `update.php`.

---

## 2. Controllers (responsibilities & service wiring)

**248 controller classes** under `app/Http/Controllers`. Below: **MVP spine** (service-backed) vs **legacy bulk**.

### MVP spine (prefer these for new work)

| Controller | Responsibility | Primary services |
|------------|----------------|------------------|
| `CustomCartController` | SKIN-bound cart mutations | `CheckoutStock`, validation via `ProductSellerMap` |
| `CustomerCheckoutController` | Inertia checkout UI + place order | `CustomerCheckout` |
| `CustomerPaymentIntentController` | Per-order payment method & status | `PaymentIntentRecorder` |
| `CustomerGatewayPaymentController` | Online pay handoff | `PaymentGateway\*`, `PaymentConfirmation` |
| `PaymentGatewayWebhookController` | Verified webhook → paid | `PaymentConfirmation` |
| `PurchaseHistoryController` | Inertia order list/detail | (queries; payment intent joins) |
| `Admin\OrderFulfillmentController` | Admin order ops | fulfillment rules, `DeliveryEarning` |
| `Seller\OrderController` | Seller transitions | shared status map |
| `Seller\SellerPayoutController` | Request payout | `SellerPayoutLedger` |
| `Admin\SellerPayoutController` | Approve/reject/paid | `SellerPayoutLedger` → `PayoutSettlement` |
| `CourierPayoutController` / `Admin\CourierPayoutController` | Courier payouts | `CourierPayoutLedger` → `PayoutSettlement` |
| `Admin\OperationalDashboardController` | Read-only metrics | `AdminOperationalReport` |
| `Admin\ModerationController` | Seller/product approval | `CatalogModeration`, `CommissionResolverService` |
| `CommissionController` | Global/category/seller commission | `CommissionResolverService` |
| `Seller\CatalogImportController` | Import listings | `CatalogImport` |
| `Seller\OnboardingController` / `SellerOnboardingController` | Registration funnel | `SellerOnboarding` |
| `CustomerRefundWorkflowController` | Customer refund MVP | `CustomerRefundWorkflow` |
| `Admin\CustomerRefundWorkflowController` | Admin refund MVP | `CustomerRefundWorkflow` |
| `Admin\BrandPartnerPortalController` / `Seller\BrandPartnerPortalController` | Brand catalog + inquiries | `BrandPartnerPortal` |

### Legacy / parallel (contain until retired)

| Controller | Notes |
|------------|-------|
| `CheckoutController` | Full legacy multi-step checkout, coupons, club points, many gateways |
| `CartController` | Legacy cart endpoints |
| `OrderController` | Admin/customer order blades |
| `Payment\*` (30+ classes) | Per-PSP return/capture |
| `Api\V2\*` (~90+ classes) | Mobile API, often duplicates web behavior |
| Most `Admin\*` resource controllers | Classic marketplace admin CRUD |

**Inertia adoption:** ~50+ controllers call `Inertia::render` (storefront, seller dashboard slices, admin MVP pages). Majority of admin still Blade.

---

## 3. Services catalog

**64 classes** in `app/Services`. Grouped by domain:

### Commerce & checkout

| Service | Owns |
|---------|------|
| `CustomerCheckout` | SKIN validation, `CombinedOrder` + `Order` + `OrderDetail` snapshot, stock decrement, COD default |
| `CheckoutStock` | Stock checks for cart/checkout |
| `CommissionResolverService` | Commission mode, splits, order detail snapshot, product approval rates |
| `CatalogImport` | Marketplace import, commercial attributes |
| `CatalogModeration` | Admin approve/reject + `moderation_actions` |
| `SellerOnboarding` | Store profile, slug, moderation visibility |
| `BrandPartnerPortal` | Brand products, B2B inquiries |
| `ProductService` / `ProductStockService` / `ProductTaxService` | Legacy product helpers |

### Payments & ledger

| Service | Owns |
|---------|------|
| `PaymentIntentRecorder` | `payment_intents` lifecycle (pending/paid/failed/cancelled) |
| `PaymentConfirmation` | Webhook idempotency, order paid transition |
| `PaymentGateway\StripeGateway` / `RazorpayGateway` | Gateway contract impl |
| `WalletCheckout` | Wallet debit for combined orders (`wallet_payment_attempts`) |
| `PlatformLedger` | Settlement/snapshot reads for tests |
| `TransactionService` | Legacy transaction rows |

### Fulfillment & courier

| Service | Owns |
|---------|------|
| `DeliveryEarning` | Seller/courier wallet **credit** on delivered+paid rules |
| `CourierCodCollection` | COD collection rows |
| (remittance) | Admin remit open collections (controller-backed) |

### Payouts

| Service | Owns |
|---------|------|
| `SellerPayoutLedger` | Earnings ledger, request, status transitions |
| `CourierPayoutLedger` | Courier commission ledger + requests |
| `PayoutSettlement` | Wallet **debit** + `settlement_entries` on paid |

### Refunds & support (extended stack)

| Service | Notes |
|---------|-------|
| `CustomerRefundWorkflow` | MVP `customer_refund_requests` |
| `RefundIntake`, `RefundAllowance`, `RefundPolicy`, `RefundAuthority`, `Safepay*` | Deeper refund/safepay stack (mostly isolated tests) |
| `SupportCaseWorkflow`, `SupportAttachments`, `SupportTicketAccess` | Support privacy/workflow |

### Reporting

| Service | Owns |
|---------|------|
| `AdminOperationalReport` | Dashboard counts/filters |

### OTP / misc

`SendSmsService`, `OTP\*`, social revoke helpers, `InvoicePdfRenderer`, `OrderDocumentAccess`, etc.

**Dependency pattern:** Controllers → 1–3 services → DB/Eloquent; MVP tables sometimes created via `ensureTable()` loading migration files at runtime (important for ops: **migrations must still be applied on real DBs**).

---

## 4. Models & database

### Eloquent models

**144 models** in `app/Models`. Core commerce graph:

```
User ── Shop
User ── Product (seller)
Product ── ProductSellerMap (lineage / SKIN)
Cart (skin_code) ── customer
CombinedOrder ── Order(s) ── OrderDetail (seller_id, lineage, profit snapshots)
PaymentIntent ── Order
Wallet ── WalletTransaction
seller_payout_requests / courier_payout_requests
settlement_entries
customer_refund_requests
courier_cod_collections / courier_cod_remittances
payment_intents
moderation_actions
```

### Repo migrations folder

**39 migration files** tracked in `database/migrations/` (legacy base schema largely pre-exists in DB dumps).

### Migration status snapshot (`migrate-status-output.txt` on disk — verify live)

| Status | Migrations |
|--------|------------|
| **Pending (representative)** | `create_wallets_table`, `create_wallet_transactions_table`, `create_addons_table`, `add_user_type_columns_to_users`, `add_order_type_to_combined_orders`, duplicate `add_status_to_combined_orders` variants |
| **Ran (MVP commerce)** | seller-map commercial, courier COD, payment_intents, payout request tables, settlement_entries, customer_refund_requests, skin_code on carts, etc. |

**Risk:** Dev/test DB may have tables created manually or via `ensureTable()` while migration table says Pending — **drift**. Failed `RefreshDatabase` / `migrate:fresh` (FK `settlement_entries.user_id` vs `users.id` type mismatch) blocks clean CI DB from scratch.

### Key columns (MVP)

| Table | Columns |
|-------|---------|
| `product_seller_map` | commercial price, margin, lineage, `imported`, live flags |
| `order_details` | `seller_profit_amount`, commission snapshot fields, `delivery_status` |
| `combined_orders` | `shipping_address`, `order_type`, `status`, `payment_method`, `grand_total` |
| `payment_intents` | `method`, `status`, `amount`, JSON `history`, `gateway_reference` |
| `wallets` / `wallet_transactions` | canonical balance + audit |
| `settlement_entries` | payout debit references (`seller_payout:{id}`) |

---

## 5. Frontend map

### Inertia pages (`resources/js/Pages` — 122 Vue files)

| Namespace | Serves |
|-----------|--------|
| `Storefront/*` | Home, shop, cart, checkout listing, payment select, track order |
| `Customer/*` | Dashboard, orders, refunds, wallet, conversations |
| `Seller/*` | Dashboard, products, orders, payouts, onboarding, brand portal |
| `Admin/*` | Operations dashboard, fulfillment, payouts, moderation, refunds, brand partners |
| `Delivery/*` | Courier orders, payouts, earnings |
| `Auth/*` | Login/register flows (customer, seller, admin) |
| `Catalog/*` | Shared catalog shells |

**Layout:** `StorefrontLayout`, `SellerLayout`, delivery layouts; design tokens in `public/assets/css/bighouz-design-tokens.css` + Vite build (`public/build`).

### Blade (legacy)

Large `resources/views` tree: **backend admin**, **frontend** payment return pages, **seller** panels, emails. Payment PSP templates under `resources/views/payment`, `frontend/razorpay`, etc.

**Dual checkout UX:** Legacy `/checkout/*` blades vs Inertia `/customer/checkout`.

---

## 6. Payment flow (end-to-end)

```mermaid
sequenceDiagram
    participant C as Customer
    participant Cart as CustomCartController
    participant CH as CustomerCheckout
    participant CO as CombinedOrder/Order
    participant PI as PaymentIntentRecorder
    participant GW as PaymentGateway
    participant WH as PaymentGatewayWebhook
    participant PC as PaymentConfirmation
    participant DE as DeliveryEarning

    C->>Cart: add/update SKIN cart
    C->>CH: POST customer.checkout.store
    CH->>CO: place() COD or manual default
  CH->>PI: create intent if method selected
  Note over CO: payment_status unpaid (COD)
    alt Online gateway enabled
        C->>GW: CustomerGatewayPaymentController
        GW-->>WH: webhook signed event
        WH->>PC: processWebhook
        PC->>CO: mark paid (idempotent)
    else Manual / admin mark paid
        Admin->>PI: transition paid
        PI->>CO: payment_status paid
    end
    Seller->>CO: deliver line
    CO->>DE: credit wallet on paid+delivered rules
```

**Config:** `config/payments.php` — Stripe/Razorpay **disabled by default** (`enabled` env flags).

**Legacy parallel path:** `CheckoutController::finalizeOrderCheckout` + dozens of `Payment\*` controllers + API v2 payment controllers.

---

## 7. Payout flow (end-to-end)

```mermaid
sequenceDiagram
    participant S as Seller
    participant SPL as SellerPayoutLedger
    participant A as Admin
    participant PS as PayoutSettlement
    participant W as Wallet
    participant SE as settlement_entries

    Note over S: Earnings from delivered order_details.seller_profit_amount
    S->>SPL: request() eligible total
    SPL-->>S: pending payout request
    A->>SPL: transition(approved)
    A->>SPL: transition(paid)
    SPL->>PS: debitPaidPayout
    PS->>W: lock wallet, debit amount
    PS->>SE: insert debit entry
```

**Invariant (MVP):** Paid without sufficient wallet → **409** and status should remain `approved` (see known gaps).

**Courier:** `CourierPayoutLedger` + commission from `business_settings.delivery_boy_commission` + delivered assigned orders.

---

## 8. API endpoints (summary)

| Prefix | Auth | Purpose |
|--------|------|---------|
| `/api/v2/*` | Often `auth:sanctum` | Mobile app parity: catalog, cart, checkout, wallet, refunds |
| `/api/v2/seller/*` | Seller sanctum | Seller mobile |
| `/api/v2/webhooks/payment/gateway` | Signature | MVP online payment confirmation |
| Legacy named routes | Mixed | Razorpay capture, bKash, etc. |

**Internal JSON:** Inertia uses server-driven props; limited separate JSON except cart ajax (`CustomCartController`), uploaders, and API v2.

---

## 9. Known gaps & risks (consolidated)

### P1 — Correctness / test failures

| Gap | Detail |
|-----|--------|
| **Payout paid + insufficient wallet** | `PayoutSettlementTest::test_paid_payout_rejects_an_insufficient_wallet` — status stays `paid` after 409; service-level repro confirms bug |
| **Nested `DB::transaction` + `DatabaseTransactions`** | Micro-repro: rollback never restores row inside Feature tests; confounds payout tests |
| **Legacy vs MVP checkout** | Two checkout stacks; customers may hit wrong path |
| **`bighouz_test` integrity** | Partial/failed `migrate:fresh`; missing `addons` table; FK mismatch on full refresh |

### P2 — Operations / schema

| Gap | Detail |
|-----|--------|
| Pending wallet migrations vs live `wallets` table | Migration drift |
| `ensureTable()` at runtime | Hides missing migrations in dev |
| `SellerPayoutController::change` catches only `ValidationException` | `HttpException` from settlement propagates oddly in HTTP tests |
| Commission test precision | Fixed (`10.00` expectation) |
| Safepay/refund provider stack | Disabled flags; large isolated test surface not in main Feature suite |

### P3 — Strangulation / UX

| Gap | Detail |
|-----|--------|
| Admin Blade vs Inertia | ~400 admin routes mostly Blade |
| API v2 duplication | Parallel checkout/payment/refund |
| 30+ legacy Payment controllers | Maintenance burden |
| Route cache / duplicate names | Fixed in Route Cache Fix slice; verify on deploy |

---

## 10. Test coverage map

### Feature tests (`tests/Feature` — MVP guarded)

| Domain | Test class |
|--------|------------|
| Commission | `CommissionResolverTest` |
| Checkout | `CustomerCheckoutTest` |
| Storefront | `StorefrontPolishTest` |
| Payment intents | `PaymentIntegrationTest`, `GatewayPaymentIntegrationTest` |
| Fulfillment | `OrderFulfillmentTest`, `FulfillmentTransitionTest`, `OrderLifecycleTest` |
| Courier ops / COD | `CourierOperationsTest`, `CourierCashReconciliationTest` |
| Payouts | `SellerPayoutTest`, `CourierPayoutTest`, `PayoutSettlementTest` |
| KYC | `SellerKycTest` |
| COD remittance UX | `AdminCodRemittanceTest` |
| API v2 removal | `ApiV2CommerceRemovalTest` |
| Deposit admin (Inertia) | `AdminDepositRequestInertiaTest` |
| HTTP smoke | `CommerceSmokeTest` |
| Refunds MVP | `CustomerRefundWorkflowTest` |
| Admin | `AdminOperationalDashboardTest`, `AdminCommissionConfigurationTest`, `AdminCatalogModerationTest` |
| Catalog | `CatalogImportTest`, `SellerOnboardingTest`, `ThreeTierLineageTest`, `SellerMapCommercialTest`, `PasteSkinImportTest` |
| Brand | `BrandPartnerPortalTest` |
| Platform ledger | `PlatformLedgerSettlementTest` |
| Auth/UI | `LoginSubmissionTest`, `AdminDashboardRefactorTest` |

### Isolated tests (`tests/Isolated` — 24 files)

Heavy refund/support/wallet/checkout authorization suites using **custom schema** — not always run in default `phpunit.xml` Feature suite.

### Gaps (no dedicated Feature test found)

- End-to-end browser/Inertia regressions (manual only per AGENTS.md)
- Most legacy `CheckoutController` paths
- Bulk of `Api\V2` controllers
- Admin Blade CRUD
- Addon systems (affiliate, auction, POS) unless covered indirectly

---

## Priority work queue (P1 → P3)

| # | Priority | Item | Status |
|---|----------|------|--------|
| 1–8 | **P1/P2** | Payout wallet preflight, test DB, nested TX docs, legacy checkout containment, wallets, full PHPUnit green, gateway hardening, `combined_orders` dedupe | **Done** (Phases 1–2) |
| 9 | **P3** | Operational dashboard KPIs + deep links; seller KYC; partial payouts; COD remittance list | **Done** (Phases 3–4) |
| 10 | **P3** | API v2 deprecation **plan** | **Done** (`docs/api-v2-deprecation-plan.md`) |
| 11 | **P3** | API v2 Phase **B** guards (`COMMERCE_API_LEGACY_ENABLED`) | **Done** (Phase 5) |
| 12 | **P3** | Seller KYC nav + admin dashboard link + shop verify on full KYC | **Done** (Phase 5) |

### Next backlog (prioritized)

| Rank | Item | Notes |
|------|------|-------|
| 1 | **P3** | Hallmark `admin.dashboard` Inertia migration | **Done** (Phase 7) — `Admin/Dashboard/Index.vue` + `AdminHallmarkDashboard` |
| 2 | **P3** | KYC `KYC_FILESYSTEM_DISK=s3` in production + CDN hardening | **Done** (Phase 25) — `KycStagingPreflight`, `kyc:staging-preflight`, `KYC_CDN_HARDENING.md`; prod env flip — `KYC_PRODUCTION_DISK.md` |
| 3 | **P4** | Playwright browser E2E on top of `CommerceSmokeTest` | **Done** (Phase 7) — `e2e/commerce-smoke.spec.ts` |
| 4 | **P4** | Seller commission/KYC gates on catalog import (optional) | **Done** (Phase 9) — `importPolicy` + `COMMERCE_IMPORT_REQUIRES_KYC` optional gate |
| 5 | **P4** | Signed-in browser smoke (KYC upload + partial payout) | **Done** (Phase 8) — `e2e/signed-in-commerce.spec.ts` + `commerce:e2e-prepare` |
| 6 | **P4** | Admin Inertia layout + legacy sidenav parity | **Done** (Phase 9) — `AdminLayout.vue` + `AdminInertiaChrome`; Blade mega-menu remains for unmigrated screens |
| 7 | **P4** | Admin signed-in Playwright (layout chrome) | **Done** (Phase 9) — `e2e/admin-inertia.spec.ts` |
| 8 | **P4** | Playwright re-run / verification ledger | **Done** (Run 5) — `E2E_VERIFICATION.md`; `e2e-verify.ps1` primes route cache + `:8000` — `BACKLOG_RUN_5.md` |
| 9 | **P5** | Legacy admin mega-menu / POS / addon Inertia | **Partial** (Run 9) — analytics, reCAPTCHA, and Maps overviews hide secrets; SMTP/storage/social overviews; POS shells — `ADMIN_PHASE_C_SCOPE.md`, `BACKLOG_RUN_9.md` |
| 10 | **P5** | KYC S3 production hardening | **Done** (Phase 25) — `SellerKycS3DiskTest`, `KycStagingPreflightTest`, CDN runbook — `KYC_CDN_HARDENING.md` |
| 11 | **P5** | Signed-in customer checkout (browser) | **Done** (Phase 11) — `e2e/signed-in-customer-checkout.spec.ts` + fixture cart |
| 12 | **P5** | Admin Blade migration phases | **Done** (Phase 12 doc) — `docs/testing/ADMIN_MIGRATION_PHASES.md` |
| 13 | **P5** | KYC S3 staging validation | **Done** (Phase 25) — `kyc:staging-preflight`, `--live` ops gate — `KYC_STAGING_VALIDATION.md` |
| 14 | **P5** | Signed-in E2E fixture isolation | **Done** (Phase 26) — per-worker fixtures + parallel `signed-in` — `E2E_FIXTURE_ISOLATION.md` |
| 15 | **P6** | Admin Phase B catalog Inertia | **Done** (Phase 20) — commission settings on `AdminLayout`; legacy withdraw min field remains Blade-adjacent only |
| 16 | **P6** | KYC staging execution (live S3) | **Ops gate** (Phase 25) — `COMMERCE_KYC_LIVE_S3_VALIDATE=1` + `kyc:staging-preflight --live`; not in CI |
| 17 | **P6** | Per-worker E2E fixture users | **Done** (Phase 26) — `CommerceE2eFixtureService::prepareAllWorkers`, `COMMERCE_E2E_WORKERS` |
| 18 | **P7** | Admin Phase C (POS / addons / long-tail) | **Done** (Run 15–16) — admin POS cashier (`Admin/Pos/Cashier.vue`) + seller web POS (`Seller/Pos/Cashier.vue`, `poin-of-sales.seller_index`, `routes/pos.php`); API seller POS catalog still admin-only via `PosUtility::product_search` — `ADMIN_PHASE_C_SCOPE.md` |

---

## Appendix A — Service → table quick reference

| Service | Tables touched |
|---------|----------------|
| `CustomerCheckout` | `carts`, `combined_orders`, `orders`, `order_details`, `products`, `product_seller_map` |
| `PaymentIntentRecorder` | `payment_intents`, `orders` |
| `DeliveryEarning` | `wallets`, `wallet_transactions`, `order_details`, `delivery_earning_operations` |
| `PayoutSettlement` | `wallets`, `wallet_transactions`, `settlement_entries` |
| `SellerPayoutLedger` | `seller_payout_requests`, `order_details` |
| `CustomerRefundWorkflow` | `customer_refund_requests` |

---

## Appendix B — Key named routes (MVP spine)

| Route name | Method | Handler |
|------------|--------|---------|
| `customer.checkout` | GET | Customer checkout form |
| `customer.checkout.store` | POST | Place order |
| `customer.payment.*` | * | Payment intent |
| `customerorders.index` | GET | Order history (Inertia) |
| `seller.payouts.store` | POST | Request payout |
| `admin.seller_payouts.paid` | POST | Mark paid |
| `api` webhook | POST | `PaymentGatewayWebhookController` |

---

*This document is the single blueprint for sequencing work. Update it when routes, services, or MVP boundaries change.*