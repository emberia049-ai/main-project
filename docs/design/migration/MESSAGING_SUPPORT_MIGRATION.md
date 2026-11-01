# Real-Time Support & Messaging Domain Architecture & Migration Plan

**Mission ID**: `32aab214aeed`  
**Active Task**: `full-vue-inertia-migration`  
**Phase**: **Phase 7 — Real-Time Support & Messaging Cutover**  
**Design Baseline**: Industrial Precision (`#0f172a`, `#2563eb`, `#16a34a`, `#f8fafc`)  
**Status**: **100% COMPLETE & CERTIFIED**

---

## 1. Domain Architecture & Functional Scope

The Real-Time Support & Messaging domain encompasses customer-seller chat threads, buyer support ticket progression, administrative ticket adjudication, and live notification delivery.

### 1.1 Legacy Defect Resolution & Modernization
Prior to Phase 7 cutover:
- `ConversationController@refresh` returned raw Blade HTML (`view('frontend.partials.messages')`), causing single-page Vue applications to reload the whole window or fail JSON parsing.
- `Seller/ConversationController@refresh` similarly returned Blade HTML.
- Message store actions forced full HTTP redirects back without providing immediate serialized JSON payloads.
- Layouts lacked a reactive notification drawer for live unread updates across buyer, seller, and delivery portals.

### 1.2 Vue 3 Inertia Components & Widgets
Phase 7 upgrades the real-time communications layer:

| Component Path | Purpose | Key Capabilities |
|---|---|---|
| `resources/js/Components/NotificationDrawer.vue` | Universal Notification Widget | Live badge counter, accessible slide-out region, automatic polling (30s), one-click mark all read, direct link navigation |
| `resources/js/Pages/Customer/Conversations/Show.vue` | Buyer Real-Time Chat | 4-second JSON polling, auto-scroll to latest message, optimistic UI send, no full-page reload |
| `resources/js/Pages/Seller/Conversations/Show.vue` | Seller Real-Time Console | Live polling, auto-scroll, real-time message append, responsive chat bubbles |
| `resources/js/Layouts/StorefrontLayout.vue` | Customer Layout Mount | Mounted `NotificationDrawer` with `/notifications/drawer` endpoint |
| `resources/js/Layouts/SellerLayout.vue` | Merchant Layout Mount | Mounted `NotificationDrawer` with `/seller/notifications/drawer` endpoint |
| `resources/js/Layouts/DeliveryLayout.vue` | Carrier Layout Mount | Mounted `NotificationDrawer` with carrier notification endpoint |

---

## 2. API & Controller Infrastructure

### 2.1 Content-Negotiated Conversation Refresh
Both `ConversationController@refresh` and `Seller\ConversationController@refresh` now support content negotiation:
- **JSON Requests (`wantsJson()`)**: Returns `{ "status": "success", "messages": [...] }` with ISO timestamps, sender avatars, and mine/other flags.
- **Legacy Requests**: Fallbacks to `view('frontend.partials.messages')` for backwards compatibility.

### 2.2 Live Notification Drawer Endpoints
- `GET /notifications/drawer` & `GET /seller/notifications/drawer`: Returns `unreadCount` and top 10 latest notifications formatted with relative timestamps.
- `POST /notifications/mark-all-read` & `POST /seller/notifications/mark-all-read`: Atomically marks unread notifications as read and resets the counter to 0.

---

## 3. Verification Receipts

### 3.1 Isolated Test Suite
- **Test File**: `tests/Isolated/RealTimeSupportMessagingTest.php`
- **Results**: **8 / 8 tests passing (100% green, 36 assertions)**:
  - `testCustomerConversationRefreshReturnsJsonMessages`
  - `testCustomerMessageStoreReturnsJsonMessage`
  - `testSellerConversationRefreshReturnsJsonMessages`
  - `testSellerMessageStoreReturnsJsonMessage`
  - `testCustomerNotificationDrawerReturnsUnreadListAndCount`
  - `testCustomerMarkAllNotificationsAsRead`
  - `testSellerNotificationDrawerReturnsUnreadListAndCount`
  - `testSellerMarkAllNotificationsAsRead`

### 3.2 Full Regression Test Runner
- **Command**: `php -d allow_url_fopen=0 -d disable_functions=... tests/Isolated/run.php --configuration phpunit.isolated.xml`
- **Total Tests**: **426 / 426 passing (100% green, 2,011 assertions)**.

### 3.3 Production Vite Compilation
- **Command**: `npm run build`
- **Output**: **293 modules transformed, 0 errors, 4.74s build time**.
- **Chunks Verified**:
  - `NotificationDrawer-CmGXWkzi.js` (3.50 kB)
  - `NotificationDrawer-CweLd5ST.css` (3.31 kB)
  - `Show-CpI2QOF3.js` (23.30 kB)
  - `Show-nsywzJ3I.js` (3.44 kB)

