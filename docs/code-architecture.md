# Bighouz code architecture

Working-tree snapshot against `master` at `a0eaa74d`, captured on 2026-12-02. The snapshot includes local changes. Start here when resuming work, then use the [searchable file, symbol, and dependency index](code-index.json) to locate the implementation. The [system map](system-map.md) provides the broader project blueprint, and the [locked business rules](BIGHOUZ_LOCKED_BUSINESS_RULES.md) describe the intended commerce model.

## Request and commerce graph

Arrows show entry points, request flow, or source dependencies. The machine-readable index preserves file and line evidence for the references its static scan resolves.

```mermaid
flowchart TD
    Client["Browser and API clients"] --> Entry["Laravel bootstrap and HTTP kernel"]
    Entry --> Router["RouteServiceProvider and route middleware"]
    Router --> Web["Storefront and customer routes"]
    Router --> Seller["Seller and courier routes"]
    Router --> Admin["Admin and POS routes"]
    Router --> Api["API v2 and provider callbacks"]

    Web --> Browse["HomeController and product detail"]
    Browse --> Canonical["Product and B2B inquiry"]
    Seller --> Import["CatalogImport and moderation gates"]
    Admin --> Moderation["CatalogModeration and commission settings"]
    Moderation --> Canonical
    Import --> Canonical
    Import --> Listing["ProductSellerMap commercial terms and SKIN lineage"]
    Browse --> Listing

    Web --> Checkout["CustomerCheckout and parallel legacy checkout"]
    Checkout --> Listing
    Checkout --> Orders["Combined order, orders, order details and stock"]
    Seller --> Cashier["Admin and seller POS cashiers"]
    Admin --> Cashier
    Cashier --> Pos["PosUtility, cashier catalog and cart pricing"]
    Pos --> Orders

    Web --> Payments["Customer payment intents and hosted gateway return"]
    Api --> Confirm["PaymentConfirmation"]
    Payments --> Confirm
    Confirm --> Intent["PaymentIntentRecorder"]
    Payments --> Intent
    Intent --> Orders
    Orders --> Fulfillment["Admin, seller and courier fulfillment"]
    Fulfillment --> Earnings["DeliveryEarning"]
    Intent --> Earnings
    Earnings --> Commission["CommissionResolverService and PlatformLedger"]
    Earnings --> Wallets["Wallet entries"]
    Fulfillment --> COD["Courier COD collection and remittance"]
    Seller --> Payouts["Seller and courier payout ledgers"]
    Admin --> Payouts
    Payouts --> Wallets
    Web --> Refunds["Order refund workflow and line claim intake"]

    Web -. "controller responses" .-> UI["Inertia Vue pages and legacy Blade"]
    Seller -. "controller responses" .-> UI
    Admin -. "controller responses" .-> UI
```

## Where to start

| Area | Entry points and ownership |
| --- | --- |
| HTTP and frontend | [RouteServiceProvider](../app/Providers/RouteServiceProvider.php) mounts route files. [HTTP Kernel](../app/Http/Kernel.php) defines the web and API middleware stacks. [HandleInertiaRequests](../app/Http/Middleware/HandleInertiaRequests.php) supplies the root view and shared props. [inertia.js](../resources/js/inertia.js) resolves `Inertia::render('A/B')` to `resources/js/Pages/A/B.vue`. Blade templates live under [resources/views](../resources/views). |
| Storefront and B2B | Start in [web routes](../routes/web.php) and [HomeController](../app/Http/Controllers/HomeController.php). The home page renders `Storefront/Home/Index`. The canonical product supplies the public product story and inquiry path. A store offer uses its listing's commercial terms. [BrandPartnerPortal](../app/Services/BrandPartnerPortal.php) owns brand product and inquiry actions. |
| Seller, catalog and commission | [Seller routes](../routes/seller.php) lead to onboarding, KYC, catalog import, fulfillment, and payouts. [CatalogImport](../app/Services/CatalogImport.php) validates imports and creates seller listings. [ProductSellerMap](../app/Models/ProductSellerMap.php) resolves cart tokens and stores lineage and commercial snapshots. [CatalogModeration](../app/Services/CatalogModeration.php) and [CommissionResolverService](../app/Services/CommissionResolverService.php) own approval and commission logic respectively. |
| Checkout and stock | The customer checkout controller delegates to [CustomerCheckout](../app/Services/CustomerCheckout.php), which validates exact SKIN lineage, snapshots order lines and consumes stock in a transaction. The parallel [CheckoutController](../app/Http/Controllers/CheckoutController.php) serves older flows. Trace the route before choosing the implementation to edit. |
| Payments and fulfillment | [CustomerGatewayPaymentController](../app/Http/Controllers/CustomerGatewayPaymentController.php) starts hosted Stripe or Razorpay checkout and handles returns. [PaymentGatewayWebhookController](../app/Http/Controllers/PaymentGatewayWebhookController.php) feeds [PaymentConfirmation](../app/Services/PaymentConfirmation.php), which delegates status changes to [PaymentIntentRecorder](../app/Services/PaymentIntentRecorder.php). [DeliveryEarning](../app/Services/DeliveryEarning.php) manages release on delivered, paid lines and uses [PlatformLedger](../app/Services/PlatformLedger.php) for split calculations. [CourierCodCollection](../app/Services/CourierCodCollection.php) records courier cash and remittance separately. |
| POS | [Admin POS routes](../routes/admin.php) and [seller POS routes](../routes/pos.php) reach separate cashier controllers. The pages share [CashierPanel.vue](../resources/js/components/Pos/CashierPanel.vue). [PosCashierPresenter](../app/Services/PosCashierPresenter.php), [PosCashierCatalog](../app/Services/PosCashierCatalog.php), [PosCartPricing](../app/Services/PosCartPricing.php), and [PosUtility](../app/Utility/PosUtility.php) cover presentation, product and barcode lookup, pricing, and checkout. |
| Refunds, support and payouts | [CustomerRefundWorkflow](../app/Services/CustomerRefundWorkflow.php) handles order-level requests. [RefundIntake](../app/Services/RefundIntake.php) and [RefundAllowance](../app/Services/RefundAllowance.php) handle line-level claims and entitlement. [SupportCaseWorkflow](../app/Services/SupportCaseWorkflow.php) handles case transitions. [SellerPayoutLedger](../app/Services/SellerPayoutLedger.php) and [CourierPayoutLedger](../app/Services/CourierPayoutLedger.php) use [PayoutSettlement](../app/Services/PayoutSettlement.php) in their paid paths. |
| Persistence and checks | Eloquent models live under [app/Models](../app/Models), incremental schemas under [database/migrations](../database/migrations), and historical SQL under [sqlupdates](../sqlupdates). PHP checks live in [tests](../tests), with Playwright scenarios in [e2e](../e2e) and historical receipts in [docs/testing](testing). |

## Reading the index

- `files` is the manifest for the roots and entry points listed in `scope`. It includes local source paths, test files, documentation and selected static assets. SQL files are indexed by path.
- `symbolsByFile` contains PHP declarations and named functions with one-based line numbers. `routeNameLiteralsByFile` includes literal route names and group prefixes.
- `edges` links route files, controllers, PHP classes, Blade views and Vue modules. Edges describe references and imports. Runtime route expansion, dynamic targets, grouped PHP imports, and full method or database dependency resolution need separate inspection.
- `unresolvedReferences` records literals the scanner could not map within this snapshot. Use the referenced line as the starting point for verification.
- The index excludes dependency directories, generated build outputs and caches, uploads and storage, environment files, and tool internals. Runtime configuration, database schema state, route registration, and test results were outside this static pass.
