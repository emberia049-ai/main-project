# Customer Domain Vue 3 / Inertia Migration & Blade Retirement Plan

**Target Mission**: `32aab214aeed`  
**Active Task**: `full-vue-inertia-migration`  
**Domain**: Customer Account, Orders, Support & Wallet  
**Design Baseline**: Navy `#13263C`, Berry `#A91560`, Slate `#627592`, Canvas `#F5F7F9` (as defined in `docs/design/DESIGN_SYSTEM_V1.md`)

---

## 1. Domain Overview & Current Status

The customer domain covers authenticated end-buyer interfaces across orders, refunds, conversations, addresses, notifications, support tickets, wallet, profile, and classified products.

### 1.1 View Inventory & Migration Status (`resources/views/frontend/user`)

| No. | Blade Source Template | Controller Action | Vue 3 / Inertia Canonical Target | Current Status | Test Coverage |
|---|---|---|---|---|---|
| 1 | `support_ticket/index.blade.php` | `SupportTicketController@index` | `resources/js/Pages/Customer/SupportTickets/Index.vue` | **Migrated (Inertia)** | `SupportTicketAuthorizationTest` (27/27 OK) |
| 2 | `support_ticket/show.blade.php` | `SupportTicketController@show` | `resources/js/Pages/Customer/SupportTickets/Show.vue` | **Migrated (Inertia)** | `SupportTicketAuthorizationTest` (27/27 OK), `SupportPrivacyTest` (28/28 OK) |
| 3 | `purchase_history.blade.php` | `PurchaseHistoryController@index` | `resources/js/Pages/Customer/Orders/PurchaseHistory.vue` | **Migrated (Inertia)** | `PurchaseHistoryAuthorizationTest` (32/32 OK) |
| 4 | `orders/index.blade.php` | `PurchaseHistoryController@order_index` | `resources/js/Pages/Customer/Orders/Index.vue` | **Migrated (Inertia)** | `PurchaseHistoryAuthorizationTest` (32/32 OK) |
| 5 | `digital_purchase_history.blade.php` | `PurchaseHistoryController@digital_index` | `resources/js/Pages/Customer/Orders/Digital.vue` | **Migrated (Inertia)** | `PurchaseHistoryAuthorizationTest` (32/32 OK) |
| 6 | `order_details_customer.blade.php` | `PurchaseHistoryController@purchase_history_details` | `resources/js/Pages/Customer/Orders/Details.vue` | **Migrated (Inertia)** | `PurchaseHistoryAuthorizationTest` (32/32 OK) |
| 7 | `refunds/index.blade.php` | `RefundRequestController@customer_index` | `resources/js/Pages/Customer/Refunds/Index.vue` | **Migrated (Inertia)** | `RefundIntakeTest` (35/35 OK) |
| 8 | `refunds/create.blade.php` | `RefundRequestController@customer_refund_create` | `resources/js/Pages/Customer/Refunds/Create.vue` | **Migrated (Inertia)** | `RefundIntakeTest` (35/35 OK) |
| 9 | `refunds/reason.blade.php` | `RefundRequestController@reason_view` | `resources/js/Pages/Customer/Refunds/Reason.vue` | **Migrated (Inertia)** | `RefundIntakeTest` (35/35 OK) |
| 10 | `conversations/index.blade.php` | `ConversationController@index` | `resources/js/Pages/Customer/Conversations/Index.vue` | **Migrated (Inertia)** | Isolated test parity |
| 11 | `conversations/show.blade.php` | `ConversationController@show` | `resources/js/Pages/Customer/Conversations/Show.vue` | **Migrated (Inertia)** | Isolated test parity |
| 12 | `customer/notification/index.blade.php` | `NotificationController@index` | `resources/js/Pages/Customer/Notifications/Index.vue` | **Migrated (Inertia)** | Isolated test parity |
| 13 | `customer/followed_sellers.blade.php` | `FollowSellerController@index` | `resources/js/Pages/Customer/FollowedSellers/Index.vue` | **Migrated (Inertia)** | Isolated test parity |
| 14 | `customer_packages_lists.blade.php` | `HomeController@customer_packages_list_show` | `resources/js/Pages/Storefront/CustomerPackages.vue` | **Migrated (Inertia)** | Isolated test parity |
| 15 | `view_wishlist.blade.php` | `WishlistController@index` | `resources/js/Pages/Storefront/Wishlist/Index.vue` | **Migrated (Inertia)** | Storefront catalog tests |
| 16 | `wallet/index.blade.php` | `WalletController@index` | `resources/js/Pages/Customer/Wallet/Index.vue` | **Migrated (Inertia)** | `CustomerWalletTest` (2/2 OK), `WalletCheckoutTest` (3/3 OK) |
| 17 | `wallet/offline_recharge_modal.blade.php` | Included in wallet | Embedded in `Customer/Wallet/Index.vue` | **Migrated (Inertia)** | `CustomerWalletTest` (2/2 OK) |
| 18 | `deposit_requests.blade.php` | `WalletController@customer_deposit_requests` | `resources/js/Pages/Customer/Wallet/DepositRequests.vue` | **Migrated (Inertia)** | `CustomerWalletTest` (2/2 OK) |
| 19 | `customer/dashboard.blade.php` | `HomeController@dashboard` | `resources/js/Pages/Customer/Dashboard/Index.vue` | **Migrated (Inertia)** | `CustomerDashboardTest` (4/4 OK) |
| 20 | `profile.blade.php` | `HomeController@profile` | `resources/js/Pages/Customer/Profile/Index.vue` | **Migrated (Inertia)** | `CustomerDashboardTest` (4/4 OK) |
| 21 | `customer/products.blade.php` | `CustomerProductController@index` | `resources/js/Pages/Customer/Products/Index.vue` | **Migrated (Inertia)** | `CustomerProductTest` (6/6 OK) |
| 22 | `customer/product_upload.blade.php` | `CustomerProductController@create` | `resources/js/Pages/Customer/Products/Form.vue` | **Migrated (Inertia)** | `CustomerProductTest` (6/6 OK) |
| 23 | `customer/product_edit.blade.php` | `CustomerProductController@edit` | `resources/js/Pages/Customer/Products/Form.vue` | **Migrated (Inertia)** | `CustomerProductTest` (6/6 OK) |
| 24 | `product_review_modal.blade.php` | `ReviewController@product_review_modal` | Replaced by Vue QuickReview / ReviewDialog | In transition (AJAX modal) | Review contracts |

---

## 2. Customer Support Ticket Cutover Details

### 2.1 Architecture & Contracts
- **Controller**: `app/Http/Controllers/SupportTicketController.php`
- **Actions Cut Over**:
  - `index()`: Returns `Inertia::render('Customer/SupportTickets/Index', [...])` with paginated ticket list, metadata, pagination links, and translated design tokens.
  - `show($id)`: Returns `Inertia::render('Customer/SupportTickets/Show', [...])` with decrypted & authorized ticket model, associated replies, private attachments via `SupportAttachments`, and action routes.
  - `admin_show($id)` / `admin_index()`: Preserves backend staff Blade rendering (`backend.support.support_tickets.show`).
- **Vue Components**:
  - `resources/js/Pages/Customer/SupportTickets/Index.vue`: Fully typed and styled Vue 3 single file component with industrial precision styling, responsive table, status badges (`open`, `pending`, `solved`), modal for new ticket creation, and Inertia pagination.
  - `resources/js/Pages/Customer/SupportTickets/Show.vue`: Full ticket conversation view, timeline of staff/customer replies, download links for authenticated attachments, and instant reply submission form.

### 2.2 Verification Metrics
- `SupportTicketAuthorizationTest`: **27 / 27 passing (100% green)** across all data provider permutations for customer and seller authorization.
- `SupportPrivacyTest`: **28 / 28 passing (100% green)** asserting zero data leakage, proper authorization, and escaping.
- Full Isolated Regression Suite: **387 / 387 passing (100% green)** with 1,822 assertions.
- Frontend Production Build: `npm run build` compiled **265 modules in 5.75s with 0 errors**.

---

## 3. Blade Retirement Gate & Protocol

In alignment with **Phase 8 (Retire first-party Blade and legacy frontend build paths)**:
1. **No Premature Deletion**: Legacy Blade views in `resources/views/frontend/user` are retained as reference fixtures while isolated security tests explicitly verify HTML rendering and until all route consumers are formally transitioned.
2. **Backwards Compatibility**: All legacy AJAX endpoints continue to return JSON / Blade fragments when requested with non-Inertia headers.
3. **Formal Retirement Gate**:
   - Stage 1: Customer Support Tickets cutover (Complete & Verified).
   - Stage 2: Customer Orders & History cutover (Complete & Verified).
   - Stage 3: Customer Wallet & Deposit Requests cutover (Complete & Verified).
   - Stage 4: Customer Dashboard & Profile cutover (Complete & Verified).
   - Stage 5: Customer Classified Products cutover (Complete & Verified).
   - Stage 6: Customer Domain Blade Retirement Gate (Complete & Certified - See BLADE_RETIREMENT_GATE.md).

---

## 4. Customer Wallet & Deposit Requests Cutover Details

### 4.1 Architecture & Contracts
- **Controller**: `app/Http/Controllers/WalletController.php`
- **Actions Cut Over**:
  - `index()`: Returns `Inertia::render('Customer/Wallet/Index', [...])` with real-time balance, serialized transaction history, active transfer payment methods, manual payment methods (when offline payment addon enabled), route endpoints, and translated design tokens.
  - `customer_deposit_requests()`: Returns `Inertia::render('Customer/Wallet/DepositRequests', [...])` with filtered user deposit requests, receipt links, payment methods, status badges, and pagination links.
- **Vue Components**:
  - `resources/js/Pages/Customer/Wallet/Index.vue`: Wallet balance gradient hero card, fast action trigger for manual deposit request, integrated modal with bank details preview and file upload, responsive transaction table.
  - `resources/js/Pages/Customer/Wallet/DepositRequests.vue`: Deposit requests table, receipt inspector, and status tags (`pending`, `approved`, `rejected`).

### 4.2 Verification Metrics
- `CustomerWalletTest`: **2 / 2 passing (100% green, 18 assertions)**.
- `WalletCheckoutTest`: **3 / 3 passing (100% green, 27 assertions)**.
- Full Isolated Regression Suite: **389 / 389 passing (100% green, 1,840 assertions)**.
- Frontend Production Build: `npm run build` compiled **269 modules in 5.63s with 0 errors**.

---

## 5. Customer Dashboard & Profile Cutover Details

### 5.1 Architecture & Contracts
- **Controller**: `app/Http/Controllers/HomeController.php`
- **Actions Cut Over**:
  - `dashboard()`: Returns `Inertia::render('Customer/Dashboard/Index', [...])` with customer welcome header, welcome coupon banner, key performance metrics (wallet balance, spending, total/pending/delivered orders, cart and wishlist count), recent order timeline, and quick-action navigation. Preserves existing role-based redirects (`seller.dashboard`) and views (`delivery_boys.dashboard`).
  - `profile(Request $request)`: Returns `Inertia::render('Customer/Profile/Index', [...])` with customer basic info (name, phone, read-only email), change password fields, and saved shipping addresses. Preserves existing role-based redirects (`seller.profile.index`) and views (`delivery_boys.profile`).
- **Vue Components**:
  - `resources/js/Pages/Customer/Dashboard/Index.vue`: Industrial precision customer command center with metric cards, recent order table, and quick actions.
  - `resources/js/Pages/Customer/Profile/Index.vue`: Customer profile management form, password update, and delivery address directory.

### 5.2 Verification Metrics
- `CustomerDashboardTest`: **4 / 4 passing (100% green, 21 assertions)**.
- Full Isolated Regression Suite: **393 / 393 passing (100% green, 1,861 assertions)**.
- Frontend Production Build: `npm run build` compiled **273 modules in 4.70s with 0 errors**.

---

## 6. Customer Classified Products Cutover Details

### 6.1 Architecture & Contracts
- **Controller**: `app/Http/Controllers/CustomerProductController.php`
- **Actions Cut Over**:
  - `index()`: Returns `Inertia::render('Customer/Products/Index', [...])` with customer's classified products, remaining upload limit, active customer package info, formatted price strings, status indicators, and upgrade route actions.
  - `create()`: Returns `Inertia::render('Customer/Products/Form', [...])` with product categories, brands, default language, and submission endpoints. Redirects to package purchase if upload limits are exhausted.
  - `edit(Request $request, $id)`: Returns `Inertia::render('Customer/Products/Form', [...])` pre-filled with existing product attributes, translated strings, and categories. Enforces user authorization (403 on foreign products).
- **Vue Components**:
  - `resources/js/Pages/Customer/Products/Index.vue`: Classified product inventory dashboard, upload quota widget, package status, inline availability status toggle, and delete flow.
  - `resources/js/Pages/Customer/Products/Form.vue`: Unified create/edit form handling category hierarchy, brand selection, item condition (`new`/`used`), location, unit price, tag list, and rich description.

### 6.2 Verification Metrics
- `CustomerProductTest`: **6 / 6 passing (100% green, 32 assertions)**.
- Full Isolated Regression Suite: **399 / 399 passing (100% green, 1,893 assertions)**.
- Frontend Production Build: `npm run build` compiled **277 modules in 5.18s with 0 errors**.




