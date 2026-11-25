# AGENTS.md — HAQ Core Protocol

## Rhythms
- **DRAFT (default):** Explore and edit without `haq start` unless the human asked to ship a deliverable. Read `skills/haq-core/reference/session-ship.md` when installed.
- **SHIP:** Human says deliver → tight scope mission → receipts → close.
- **RESEARCH:** `haq start --task "research:…" --scope …` — hook blocks writes; mutate task prefix to implement.

## Lead Orchestration (haq-orchestrator)
- Black-box CLI: `haq` is a native binary on PATH. No MCP. Never inspect or read `haq-engine-core` or `.haq/` internals.
- Ship ritual: 1. `haq status` -> 2. `haq start --task <id> --scope <dir-or-files>` -> 3. `haq run <check>` -> 4. `haq close` (verifies first when ACTIVE).
- Run only the check you need; use `haq run --tier fast` for quick feedback; `haq verify` checks receipts, not re-runs.
- Karpathy Invariants: Simplicity first (no speculative code); surgical changes (clean up only own changes, leave legacy code alone).
- If the clean place for this change is a refactor outside the mission, stop before editing and tell the human. Do not bolt it on, and do not start that refactor in the same turn.
- Shell: On Windows PowerShell, never pipe to unix utilities (`| head`, `| wc`, `| grep`).
- Broad intents: enumerate the manifest inside the mission scope, then stop.
- Finish: `haq run <required>` then `haq close`. Do not run `haq intent` or `haq obligations` unless this mission has a slice. Do not abort; ask the human.
- Recovery: If verification fails, STOP and report to the human. Do not run `haq abort` automatically. Exit code 127 means command not on PATH.


## Commission (naveed-bhi)
- Seller-map commercial implementation is already on local `master` (commit `0f9fa50e`). Do not start or re-implement `ship-seller-map-commercial`.
- The tracked migration is `database/migrations/2026_11_11_140000_add_seller_map_commercial_prices.php`.
- Remaining work:
  Completed:
  1. Confirmed seller-map commercial schema; applied repair migration `2026_11_24_000000_add_missing_seller_map_commercial_lineage_columns`.
  2. Ran the named commerce test subset: 34 tests, 164 assertions, 0 failures.
  3. Implemented no-SKIN products as B2B inquiry-only; no cart price or Add to Cart; inquiry captures product, quantity, contact, and required date.

  Ongoing guardrail:
  4. Do not rewrite the committed implementation unless a test proves a defect.
- HAQ: check `haq status` before any SHIP. Do not run `haq abort`. Do not start a mission from this file. Stale ABORTED missions are a human ledger task.
- Daily DRAFT: no `haq start` until the human says ship.

## Order Fulfillment (naveed-bhi)
- Order Fulfillment MVP is on local `master` (commit `8ead3e7c`, `feat: implement guarded order fulfillment flow`). Do not re-implement it.
- Scope: guarded seller and courier one-step transitions; admin operational delivered override; shared `DeliveryEarning::deliver()` path; customer tracking status, tracking code, and existing delivery history; seller order next-step UI; courier pending confirmation before pickup.
- Invariants: unpaid deliveries create no wallet credit; delivered is credited once per seller line; multi-seller parent becomes delivered only when every line is delivered; customer cancel remains pending and unpaid only.
- Validation: full PHPUnit suite passed with 49 tests, 229 assertions, exit 0; one pre-existing PHPUnit deprecation. No migration was required.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Payments & Refunds (naveed-bhi)
- Payments & Refunds MVP is on local `master` (commit `af0f5343`, `feat: implement payments and refunds mvp`). Do not re-implement it.
- Scope: storefront cash-on-delivery default and wallet checkout choice; seller unpaid-to-paid release for already-delivered lines; refund intake reservation only when entitlement exists; buyer and seller claim-state visibility; advisory seller refund review.
- Invariants: Safepay and legacy providers remain disabled; no refund funding or payout in this slice; `wallets.amount` is canonical wallet balance; `users.balance` remains legacy display only; seller refund approval does not fund or pay a refund; existing delivery earning reference prevents duplicate credit.
- Validation: full PHPUnit suite passed with 50 tests, 234 assertions, exit 0; one pre-existing PHPUnit deprecation. No migration was required.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Courier Operations (naveed-bhi)
- Courier Operations MVP is on local `master` (commit `ffbd5309`, `feat: implement courier operations mvp`). Do not re-implement it.
- Scope: admin-only courier assignment storage; assigned-courier-only order detail and cancel request; existing one-step courier transitions; courier cannot mark an order paid; idempotent COD collection on delivered unpaid orders.
- Invariants: COD collection does not change payment status and does not credit any wallet; courier payout, cancel-request schema, delivery proof, Safepay, and legacy API COD payment writer remain out of scope; `DeliveryEarning` remains the only seller earning path.
- Database: migrations `2026_11_24_150000_add_courier_assignment_storage` and `2026_11_24_150100_create_courier_cod_collections` were applied to the app database in batch 7.
- Validation: full PHPUnit suite passed with 54 tests, 255 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Courier Cash Reconciliation (naveed-bhi)
- Courier Cash Reconciliation MVP is on local `master` (commit `804bc9db`, `feat: implement courier cash reconciliation mvp`). Do not re-implement it.
- Scope: admin remittance for one open COD collection; idempotent remit reference; courier collection history and remitted/open visibility; courier collection total from `courier_cod_collections`.
- Invariants: remittance does not change order payment status; remittance does not credit any wallet or create seller earning; remittance targets one collection row by `collection_id`; courier payout, partial cash, legacy counters, and legacy API COD payment writer remain out of scope.
- Database: migration `2026_11_24_160000_create_courier_cod_remittances` was applied to the app database in batch 8.
- Validation: full PHPUnit suite passed with 56 tests, 269 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Admin Seller & Catalog Moderation (naveed-bhi)
- Admin Seller & Catalog Moderation is on local `master` (commit `770b325a`, `feat: add admin seller and catalog moderation`). Do not re-implement it.
- Scope: admin seller approval/rejection with required rejection reason; admin product approval/rejection with required rejection reason; approved-product publish/unpublish; seller-facing pending, approved, and rejected status.
- Invariants: existing 0/1 verification and approval flags remain authoritative; rejection is the existing zero state plus a reason; every decision is appended to `moderation_actions`; Category/Seller mode uses `CommissionResolverService` and does not require `admin_commission_rate`; Product-Wise mode still requires a valid product commission rate.
- Database: migration `2026_11_24_170000_add_catalog_moderation_reasons` was applied to the app database. It adds nullable `shops.profile_rejection_reason` and `products.catalog_rejection_reason`, plus `moderation_actions`.
- Validation: targeted Admin Catalog Moderation suite passed with 7 tests, 50 assertions; full PHPUnit suite passed with 63 tests, 319 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: admin seller and product moderation screens, approval/rejection controls, required rejection reasons, publish/unpublish, commission-mode behavior, and seller status visibility were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Admin Commission Configuration (naveed-bhi)
- Admin Commission Configuration is on local `master` (commit `e8b4ab64`, `feat: add admin commission configuration controls`). Do not re-implement it.
- Scope: admin global commission mode switching between Product-Wise and Category/Seller Additive mode; category commission percentage/flat configuration; category downstream seller share percentage/flat configuration; seller profile commission percentage/flat configuration; commission validation and non-admin access protection.
- Invariants: `CommissionResolverService` resolution math remains unchanged; Category/Seller mode continues to use `CommissionResolverService` and does not require `admin_commission_rate`; Product-Wise mode continues to require a valid product commission rate before approval; no wallet credits, seller earnings, payouts, or order settlement changes were introduced.
- Database: no migration and no new table; existing settings, category, and seller/shop commission fields were reused.
- Validation: targeted AdminCommissionConfiguration suite passed with 5 tests, 53 assertions; full PHPUnit suite passed with 68 tests, 372 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: global mode switch, category percentage/flat commission, category seller share percentage/flat, seller profile percentage/flat commission, invalid-value validation, non-admin access blocking, and both approval-mode behaviors were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Seller Onboarding (naveed-bhi)
- Seller Onboarding is on local `master` (commit `d5af800d`, `feat: add seller onboarding and store setup`). Do not re-implement it.
- Scope: guest seller registration with seller role/type; store setup guidance; seller-owned store profile creation and update; store URL slug generation and uniqueness validation; profile completion status; seller moderation status visibility including rejection reason; read-only seller commission view.
- Invariants: a newly registered seller remains pending until admin moderation; seller cannot self-approve or change moderation or commission fields; seller can update only their own store; commission view is read-only; `CommissionResolverService` resolution math remains unchanged; no wallet credits, seller earnings, payouts, or order settlement changes were introduced.
- Database: no migration and no new table; existing users, shops, moderation, and commission fields were reused.
- Validation: targeted SellerOnboarding suite passed with 6 tests, 75 assertions; full PHPUnit suite passed with 74 tests, 447 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: seller registration, role/type, store setup guidance, store profile update, slug generation, profile completion, moderation status, rejection reason visibility, read-only commission view, self-approval prevention, admin commission access prevention, and non-seller access prevention were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Catalog Import (naveed-bhi)
- Catalog Import is on local `master` (commit `9ee4f9db`, `feat: add catalog import and commercial attributes`). Do not re-implement it.
- Scope: approved Seller Partner and Store Partner marketplace browsing; marketplace product import; direct SKIN/D-SKIN import; derivative token, parent linkage, and lineage depth; seller-owned commercial attribute creation and update for price, margin, stock, shipping days, and discount; read-only canonical attributes.
- Invariants: only approved and published upstream products can be imported; invalid, unpublished, unapproved, duplicate, and unauthorized imports are rejected; sellers can update only their own listings; canonical product attributes remain read-only; `CommissionResolverService` resolution math remains unchanged; no wallet credits, seller earnings, payouts, or order settlement changes were introduced.
- Database: migration `2026_11_24_180000_add_catalog_import_margin_discount` was applied to the app database. It adds nullable `product_seller_map.margin_amount`, `margin_type`, and `commercial_discount`.
- Validation: targeted CatalogImport suite passed with 6 tests, 75 assertions; existing paste-import and seller-map commercial tests also passed; full PHPUnit suite passed with 80 tests, 522 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: marketplace catalog, marketplace import, direct SKIN import, imported listing visibility, lineage depth and parent linkage, commercial attribute form and save, canonical read-only behavior, invalid SKIN rejection, duplicate import rejection, invalid commercial value rejection, and non-seller access prevention were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Customer Checkout & Order History (naveed-bhi)
- Customer Checkout & Order History is on local `master` (commit `81d47223`, `feat: add customer checkout and order history`). Do not re-implement it.
- Scope: customer add-to-cart for an imported store listing; cart quantity update and item removal; checkout form; pending cash-on-delivery order creation with unpaid payment status; customer order history and order detail; stock decrement on order placement.
- Invariants: order creation validates the transacted SKIN against the exact ProductSellerMap lineage chain; order details snapshot product, seller map, lineage token, price, and quantity; invalid SKIN, unpublished or unapproved listing, invalid quantity, and out-of-stock quantity are rejected; customers can view and modify only their own cart and orders; no real payment gateway call, automatic paid status, wallet credit, seller earning, payout, or settlement entry is created; `CommissionResolverService` resolution math remains unchanged.
- Database: no migration and no new table; existing cart, order, order-details, product-seller-map, and stock fields were reused.
- Validation: targeted CustomerCheckout suite passed with 4 tests, 48 assertions; full PHPUnit suite passed with 84 tests, 570 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: add-to-cart, cart display, quantity update, item removal, checkout form, order creation, order history, order detail, invalid quantity rejection, invalid SKIN/listing rejection, and cross-customer access prevention were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Order Fulfillment MVP (naveed-bhi)
- Order Fulfillment MVP is on local `master` (commit `86ec1059`, `feat: add order fulfillment management`). Do not re-implement it.
- Scope: seller order visibility and authorization; seller pending-to-confirmed and confirmed-to-delivered transitions; admin fulfillment order list and detail; admin paid, delivered, and cancel actions; invalid transition and unauthorized action rejection; compatibility with existing courier assignment and delivery status map.
- Invariants: sellers can view and manage only orders containing their own listings; customers cannot access admin fulfillment screens; a pending order cannot be marked delivered; an already-delivered order cannot be delivered again; admin paid and delivered actions do not create wallet credits, seller earnings, payouts, or commission history; admin cancellation is allowed only through the existing fulfillment rules; courier transitions continue using the shared status map; `CommissionResolverService` resolution math remains unchanged.
- Database: no migration and no new table; existing order, order-details, delivery status, and courier assignment fields were reused.
- Validation: targeted OrderFulfillment suite passed with 6 tests, 50 assertions; existing FulfillmentTransition and CourierOperations tests also passed; full PHPUnit suite passed with 90 tests, 620 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: seller order list, seller authorization, pending-to-confirmed, confirmed-to-delivered, pending delivered rejection, admin order list, admin order detail, admin paid transition, admin delivered transition, no settlement side effects, admin cancellation, invalid transition rejection, and unauthorized action blocking were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Payment Integration MVP (naveed-bhi)
- Payment Integration MVP is on local `master` (commit `8c12ece6`, `feat: add payment integration and intent tracking`). Do not re-implement it.
- Scope: checkout payment method selection with cash on delivery and manual transfer; per-order payment intent creation; payment intent status tracking with pending, paid, failed, and cancelled states; customer payment page and controlled status transition; admin fulfillment payment intent and history visibility; admin paid, failed, and cancelled payment actions.
- Invariants: checkout defaults to cash on delivery when no method is posted; a customer can create and update only their own payment intent; a pending intent can move to paid, failed, or cancelled; a paid intent cannot move to failed; duplicate paid updates and duplicate admin paid actions are rejected; only the paid transition sets the order payment status to paid; failed and cancelled intents leave the order unpaid; no real payment gateway call, wallet credit, seller earning, payout, or settlement entry is created; courier COD collection and remittance behavior remains unchanged; `CommissionResolverService` resolution math remains unchanged.
- Database: created the `payment_intents` table with one row per order storing method, status, amount, and JSON history; no destructive migration.
- Validation: targeted PaymentIntegration, CustomerCheckout, OrderFulfillment, and FulfillmentTransition suites passed with 18 tests and 184 assertions; full PHPUnit suite passed with 94 tests, 689 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: checkout payment method selection, payment intent creation, ownership authorization, status transitions, invalid transition rejection, duplicate paid rejection, admin payment intent visibility, admin payment history visibility, admin paid transition, admin failed and cancelled transitions, no settlement side effects, and unauthorized action blocking were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Admin Reporting MVP (naveed-bhi)
- Admin Reporting MVP is on local `master` (commit `3102cf6a`, `feat: add admin operational dashboard`). Do not re-implement it.
- Scope: read-only admin operational dashboard at `/admin/operations/dashboard`; seller, product, order, payment, moderation, commission, and fulfillment metrics; filters and search; links to existing admin screens.
- Invariants: dashboard is admin-only; metrics are read-only counts of existing records; no new tables, wallet credits, earnings, payouts, or settlement rows are created; commission mode is read through the existing resolver and is not recalculated; missing payment-intent storage reports zeros instead of creating the table; invalid filters return to the dashboard with a clear error; non-admin users cannot access the dashboard; `CommissionResolverService` resolution math remains unchanged.
- Database: no migration and no new table; existing seller, product, order, payment-intent, moderation, commission, fulfillment, and courier assignment fields were reused.
- Validation: targeted AdminOperationalDashboard suite passed with 10 tests and 62 assertions; full PHPUnit suite passed with 104 tests, 751 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: admin dashboard access, seller metrics, product metrics, order metrics, payment metrics, moderation metrics, commission metrics, fulfillment metrics, filters and search, dashboard links, and unauthorized access blocking were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Courier Payout MVP (naveed-bhi)
- Courier Payout MVP is on local `master` (commit `65301e8c`, `feat: add courier payout requests and ledger`). Do not re-implement it.
- Scope: courier commission ledger; courier pending payouts; full eligible payout request; admin payout request list, filters, search, and detail; admin approve, reject, and paid transitions; payout history and status visibility.
- Invariants: couriers can view and request payouts only for their own delivered-order commission; pending, approved, and paid amounts remain reserved; a rejected amount becomes eligible again; only one pending or approved payout request can be open at a time; duplicate payout requests are rejected; a pending request cannot be marked paid; an approved request cannot be rejected; an already-paid request cannot be paid again; only admin can approve, reject, or mark paid; no real payout gateway call, wallet credit, seller earning, payout, or settlement entry is created; courier COD collection and remittance behavior remains unchanged; `CommissionResolverService` resolution math remains unchanged.
- Database: created the `courier_payout_requests` table with id, delivery_boy_id, amount, status, history, and timestamps; no destructive migration.
- Validation: targeted CourierPayout suite passed with 5 tests and 89 assertions; full PHPUnit suite passed with 109 tests, 840 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: courier commission ledger, courier pending payouts, payout request creation, duplicate payout rejection, admin payout list, admin payout detail, admin approve transition, admin reject transition, admin paid transition, no settlement side effects, invalid transition rejection, and unauthorized action blocking were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Seller Payout MVP (naveed-bhi)
- Seller Payout MVP is on local `master` (commit `35ac2377`, `feat: add seller payout requests and ledger`). Do not re-implement it.
- Scope: seller earnings ledger; seller pending payouts; full eligible payout request; admin payout request list, filters, search, and detail; admin approve, reject, and paid transitions; payout history and status visibility.
- Invariants: sellers can view and request payouts only for their own delivered-order profit; a ledger line is one delivered `order_details` row and its amount is the existing `seller_profit_amount`; pending, approved, and paid amounts remain reserved; a rejected amount becomes eligible again; only one pending or approved payout request can be open at a time; duplicate payout requests are rejected; a pending request cannot be marked paid; an approved request cannot be rejected; an already-paid request cannot be paid again; only admin can approve, reject, or mark paid; no real payout gateway call, wallet credit, seller earning, payout, or settlement entry is created; existing seller withdraw writer, wallets, delivery earnings, payments, and courier COD tables are not written by this flow; `CommissionResolverService` resolution math remains unchanged.
- Database: created the `seller_payout_requests` table with id, seller_id, amount, status, history, and timestamps; no destructive migration.
- Validation: targeted SellerPayout suite passed with 5 tests and 86 assertions; full PHPUnit suite passed with 114 tests, 926 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: seller earnings ledger, seller pending payouts, payout request creation, duplicate payout rejection, admin payout list, admin payout detail, admin approve transition, admin reject transition, admin paid transition, no settlement side effects, invalid transition rejection, and unauthorized action blocking were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Storefront Polish MVP (naveed-bhi)
- Storefront Polish MVP is on local `master` (commit `6003adf2`, `style: polish storefront cart, checkout, and order views`). Do not re-implement it.
- Scope: store partner pages and product listing retained their existing design-system layout; cart, checkout, and customer order screens now share the same card layout; customer order detail shows payment status; order status remains visible in history and detail.
- Invariants: no new payment or fulfillment logic was added; checkout posts the same fields to the existing order action; no wallet credits, seller earnings, payouts, or settlement entries are created; courier COD collection and remittance behavior are unchanged; commission resolution math is unchanged; admin seller/product moderation, catalog import, customer checkout, order fulfillment, payment integration, admin reporting, courier payout, and seller payout behavior are unchanged; no database or route changes.
- Database: none.
- Validation: targeted StorefrontPolish suite passed with 4 tests and 50 assertions; full PHPUnit suite passed with 118 tests, 976 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: store partner pages, product listing page, cart page, checkout page, customer order history, customer order detail, order status visibility, payment status visibility, existing functionality preservation, and unauthorized access blocking were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Refund Workflow MVP (naveed-bhi)
- Refund Workflow MVP is on local `master` (commit `ccb9d50d`, `feat: add customer refund requests and admin review`). Do not re-implement it.
- Scope: customer refund request for a delivered order; customer refund history and status; admin refund request list, filters, search, and detail; admin approve, reject, and processed transitions; refund history and status visibility.
- Invariants: a request covers one delivered order owned by the customer; it is not a partial line amount and does not write the legacy `refund_requests` table; pending, approved, and processed requests block a duplicate; a rejected request can be requested again; pending cannot be processed before approval; rejected cannot be processed; already processed cannot be processed again; only admin can approve, reject, or mark processed; no automatic wallet credit, seller earning, payout, or settlement entry is created; existing order, fulfillment, payment, wallet, delivery earning, courier COD, and payout flows are not written by this flow.
- Database: created the `customer_refund_requests` table with id, customer_id, order_id, reason, note, status, history, and timestamps; additive migration, no destructive change.
- Validation: targeted CustomerRefundWorkflow suite passed with 4 tests and 63 assertions; full PHPUnit suite passed with 122 tests, 1039 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: customer refund request creation, duplicate refund request rejection, customer refund history, admin refund request list, admin refund request detail, admin approve transition, admin reject transition, admin processed transition, invalid transition rejection, unauthorized access blocking, and no settlement side effects were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Documentation Cleanup (naveed-bhi)
- Documentation Cleanup is on local `master` (commit `183a619b`, `docs: correct home audit and migration scorecard`). Do not re-implement it.
- Scope: reviewed six pre-existing modified docs files; reverted four files to their committed text; corrected stale home-page audit facts and clarified the migration scorecard's historical status.
- Invariants: home audit now reflects the current 165-line marketplace home; removed stale 157-line count and incorrect `precisionImages`/`inverterUrl` claims; clarified that `show_industrial_depth` remains configured but the current home page does not read it; migration scorecard no longer presents the historical 100% Vue cutover claim as current; home route is documented as rendering the M7 marketplace home; no application code, tests, migrations, routes, or configuration were changed; `AGENTS.md` was not modified in this commit.
- Database: none.
- Validation: no test run was required because this was a documentation-only cleanup; full suite remains at 122 tests, 1039 assertions, exit 0 from the prior Refund Workflow verification.
- Visual verification: not applicable; documentation-only cleanup.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Brand Partner Portal MVP (naveed-bhi)
- Brand Partner Portal MVP is on local `master` (commit `343713de`, `feat: add brand partner portal and b2b inquiries`). Do not re-implement it.
- Scope: brand partner product management; canonical attributes; customer B2B inquiries; brand inquiry response; admin brand partner activity and inquiry visibility.
- Invariants: a brand product belongs to a seller whose `seller_type` is `brand_partner`; canonical fields are name, unit, description, and optional category; creating or editing a brand product sets it back to unapproved and unpublished with price 0; only an approved, published brand product can receive a B2B inquiry; a brand can reply only once; admin pages allow only `user_type` admin; product edits remain subject to existing moderation rules; no payment, wallet, earning, payout, or settlement path is created; existing order, fulfillment, payment, wallet, delivery earning, courier COD, and payout flows are not written by this flow.
- Database: none; existing `products`, `product_translations`, and `product_queries` tables are reused; no migration and no new table.
- Validation: targeted Brand Partner Portal suite passed with 4 tests and 67 assertions; full PHPUnit suite passed with 126 tests, 1106 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: brand partner product management, canonical attributes, B2B inquiries, inquiry creation, inquiry response, admin brand partner activity, admin inquiry visibility, moderation rules preservation, unauthorized access blocking, and existing functionality preservation were manually verified.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Production Readiness MVP (naveed-bhi)
- Production Readiness MVP is on local `master` (commit `84bc88d8`, `chore: add production build and deployment guide`). Do not re-implement it.
- Scope: production Vite build; updated `public/build` manifest and hashed assets; added `docs/deployment/DEPLOYMENT.md`; verified config and view caching; verified built assets across core surfaces.
- Invariants: no application code, tests, migrations, or routes were changed; no new payment/fulfillment logic was added; no destructive migration was run; the app database was not migrated; `.env.example` and `.gitignore` already had required keys and exclusions and were not edited; `route:cache` remains unavailable because `api/v2/razorpay/payment` reuses the route name `api.razorpay.payment`; that route was left unchanged for a separate change.
- Database: none.
- Validation: npm install passed; `npm run build` passed in 5.96 seconds with no errors; `config:cache` and `view:cache` passed; `optimize:clear` passed; full PHPUnit suite passed with 126 tests, 1106 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: homepage, store page, product page, cart page, checkout page, customer order history, admin dashboard, and seller store-setup page were verified against the built assets; existing functionality remained preserved.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Route Cache Fix (naveed-bhi)
- Route Cache Fix is on local `master` (commit `c8f1e88d`, `fix: resolve duplicate route names and enable route caching`). Do not re-implement it.
- Scope: removed the global `.prior` route-name workaround from `RouteServiceProvider`; explicitly renamed earlier duplicate registrations in `routes/api.php`, `routes/admin.php`, `routes/web.php`, `routes/seller.php`, `routes/seller_package.php`, and `routes/offline_payment.php`; `api/v2/razorpay/pay-with-razorpay` is named `api.razorpay.pay` while `api.razorpay.payment` stays on the capture route; `Auth::routes()` password reset and email verification are explicit routes with the same URIs; `docs/deployment/DEPLOYMENT.md` documents `route:cache`.
- Invariants: no application logic, controllers, models, services, or migrations were changed; no destructive migration was run; the app database was not migrated; public URLs and `route()` resolutions stayed the same, including `api.razorpay.payment`, `admin.login`, `categories.edit`, and `password.update`; no new business feature was added.
- Database: none.
- Validation: `php artisan route:clear` passed; `php artisan route:cache` passed without a runtime rename workaround; full PHPUnit suite passed with 126 tests, 1106 assertions, exit 0, run with `-d memory_limit=512M` while the route cache was loaded; one pre-existing PHPUnit deprecation.
- Visual verification: homepage, store page, product page, cart page, checkout page, order history, admin dashboard, and seller dashboard rendered correctly; existing functionality remained preserved; temporary check users were deleted.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Wallet Credit + Settlement Entries (naveed-bhi)
- Wallet Credit + Settlement Entries is on local `master` (commit `25f96df0`, `feat: add wallet debit and settlement entries for payouts`). Do not re-implement it.
- Scope: seller and courier payout requests marked paid now debit the beneficiary wallet and create a settlement entry in one atomic transaction; `PayoutSettlement` service added; `settlement_entries` table created; existing seller/courier payout tables converted to InnoDB for transactional rollback; delivery earning credit remains unchanged.
- Invariants: payout paid is a wallet debit (money out), not a second credit; insufficient wallet balance or missing wallet returns 409 and leaves the request approved; approval and rejection remain bookkeeping-only; repeated paid marks are idempotent via settlement reference; `users.balance` is not changed; no new payment gateway integration or fulfillment logic was added; no destructive migration was run beyond the InnoDB conversion.
- Database: `settlement_entries` table created; `seller_payout_requests`, `courier_payout_requests`, and `settlement_entries` converted to InnoDB; migration applied on the app database and `bighouz_test`.
- Validation: full PHPUnit suite passed with 129 tests, 1137 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: seller payout and courier payout flows verified; wallet debit entry and settlement entry created correctly; wallet balance decreased by payout amount; existing functionality preserved; temporary test rows removed.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## End-to-End Order Lifecycle + Storefront UI/UX Overhaul (naveed-bhi)
- End-to-End Order Lifecycle + Storefront UI/UX Overhaul is on local `master` (commit `850a41df`, `feat: wire paid delivery credits and restore listing cart buttons`). Do not re-implement it.
- Scope: wired missing lifecycle links (payment confirmation releases already-delivered earnings; seller confirmed-to-delivered now credits earning; admin fulfillment delivery stays settlement-free per existing test); removed the inline theme override from `resources/views/app.php`; restored Add to cart on `ProductCard.vue`; rebuilt `public/build` assets; design-system stylesheets now load cleanly.
- Invariants: refund approval remains bookkeeping-only (no wallet reversal, per the committed refund workflow); seller payout requests remain manual; `users.balance` is untouched; no new payment gateway integration; no destructive migration.
- Database: none.
- Validation: `npm run build` passed; full PHPUnit suite passed with 131 tests, 1181 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: homepage, store, product, cart, checkout (guest redirect), order history (guest redirect), and auth pages were verified; Add to cart is visible on listing cards; CSS loading is fixed; signed-in checkout, order history, seller dashboard, and admin dashboard were not clicked in the browser (the HTTP-level lifecycle test covered the flow).
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.

## Custom Style 404 Fix (naveed-bhi)
- Custom Style 404 Fix is on local `master` (commit `d2f2abe8`, `fix: remove custom-style.css links to prevent 404`). Do not re-implement it.
- Scope: removed `custom-style.css` link tags from five Blade files (`frontend/layouts/app`, `m_custom_page`, `payment/bkash_app`, `razorpay/order_payment`, `razorpay/wallet_payment`); the file remains gitignored and empty; no Blade view links it anymore.
- Invariants: no backend logic changed; no new feature added; comments in `aiz-core.css`, `aiz-seller.css`, and `vendors.css` that mention `custom-style.css` are not stylesheet links and were left unchanged.
- Database: none.
- Validation: `npm run build` passed in 8.21s; full PHPUnit suite passed with 131 tests, 1181 assertions, exit 0; one pre-existing PHPUnit deprecation.
- Visual verification: homepage, store, product, cart, checkout (guest redirect), order history (guest redirect), and auth pages were verified; Add to cart is still visible; no page references `custom-style.css`.
- Ongoing guardrail: Do not rewrite the committed implementation unless a test proves a defect.
