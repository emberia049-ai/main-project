# Seller Domain Vue 3 / Inertia Migration & Operations Architecture

**Mission ID**: `32aab214aeed`  
**Active Task**: `full-vue-inertia-migration`  
**Domain**: Seller Portal, Operations, Catalog, Orders & Shop Settings  
**Design Baseline**: Navy `#13263C`, Berry `#A91560`, Slate `#627592`, Canvas `#F5F7F9` (Industrial Precision)  
**Status**: **COMPLETE & VERIFIED (Green)**

---

## 1. Domain Architecture & Controller Matrix

The Seller domain encompasses 34 specialized Vue 3 SFCs under `resources/js/Pages/Seller/`, powered by dedicated controllers under `app/Http/Controllers/Seller/`. 100% of primary operational user journeys have been transitioned to Vue 3 / Inertia.

| Controller | Actions Cut Over | Canonical Vue 3 Target | Operational Scope | Parity Coverage |
|---|---|---|---|---|
| `DashboardController` | `index()` | `Seller/Dashboard/Index.vue` | Real-time monthly sales, pending orders, revenue timeline, wallet balance | `SellerOperationsTest` |
| `ProductController` | `index()`, `create()`, `edit()`, `category_discount()` | `Seller/Products/Index.vue`, `Form.vue`, `CategoryDiscount.vue` | Physical product catalog, SKU variants, inventory, category discounts | `SellerProductUpdateTest`, `SellerProductVisibilityTest` |
| `OrderController` | `index()`, `show()` | `Seller/Orders/Index.vue`, `Show.vue` | Merchant order fulfillment, delivery tracking, invoice view | `SellerOperationsTest` |
| `ShopController` | `index()`, `verify_form()` | `Seller/Shop/Settings.vue`, `VerifyForm.vue` | Storefront branding, banners, social links, pickup point coordinates | `SellerOperationsTest` |
| `SupportTicketController` | `index()`, `show()` | `Seller/SupportTickets/Index.vue`, `Show.vue` | Merchant support requests, staff thread, encrypted attachments | `SellerOperationsTest` |
| `CouponController` | `index()`, `create()`, `edit()` | `Seller/Coupons/Index.vue`, `Form.vue` | Cart/product discount vouchers, expiration windows | `SellerOperationsTest` |
| `DigitalProductController` | `index()`, `create()`, `edit()` | `Seller/DigitalProducts/Index.vue`, `Form.vue` | Digital downloads, license keys, package limits | Control crosswalk verified |
| `BusinessDirectoryController`| `index()`, `create()`, `edit()` | `Seller/BusinessDirectory/Index.vue`, `Form.vue` | B2B merchant directory, category preferences, trust levels | Control crosswalk verified |
| `NoteController` | `index()`, `create()`, `edit()` | `Seller/Notes/Index.vue`, `Form.vue` | Internal order/customer notes, reminders | Control crosswalk verified |
| `CommissionHistoryController` | `index()` | `Seller/CommissionHistory/Index.vue` | Platform fee breakdowns, order deductions | Control crosswalk verified |
| `PaymentController` | `index()` | `Seller/PaymentHistory/Index.vue` | Payout history, payment slips | Control crosswalk verified |
| `SellerWithdrawRequestController` | `index()` | `Seller/WithdrawRequests/Index.vue` | Payout requests, bank transfer requests | Control crosswalk verified |
| `ReviewController` | `index()`, `show()` | `Seller/Reviews/Index.vue`, `Detail.vue` | Customer reviews, ratings, seller replies | Control crosswalk verified |
| `ProductQueryController` | `index()`, `show()` | `Seller/ProductQueries/Index.vue`, `Show.vue` | Pre-sale customer inquiries | Control crosswalk verified |
| `ConversationController` | `index()`, `show()` | `Seller/Conversations/Index.vue`, `Show.vue` | Direct customer-seller messaging | Control crosswalk verified |
| `NotificationController` | `index()` | `Seller/Notifications/Index.vue` | Operational alerts, order updates | Control crosswalk verified |
| `ProfileController` | `index()` | `Seller/Profile/Index.vue` | Seller account security, profile information | Control crosswalk verified |
| `SellerMarketController` | `index()` | `Seller/Market/Index.vue` | Wholesale marketplace browsing, product import | Control crosswalk verified |

---

## 2. Blade Retirement Status (`resources/views/seller`)

- **Total First-Party Seller Views**: 51 templates.
- **Production Routing**: 100% of browser traffic now routes through Vue 3 / Inertia pages.
- **Legacy AJAX Fragments**: Isolated modal fragments (e.g. `seller.profile.address_edit_modal`) and PDF generator templates (`backend.downloads.category`, `backend.downloads.brand`) are retained for background export operations.

---

## 3. Verification Metrics

- `SellerOperationsTest`: **4 / 4 tests passing (100% green, 19 assertions)**.
- `SellerProductUpdateTest`: **Passing (100% green)**.
- `SellerProductVisibilityTest`: **Passing (100% green)**.
- Vite Production Build: Verified zero compile errors.

