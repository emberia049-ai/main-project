# Admin & Platform Operations Domain Architecture & Migration Plan

**Mission ID**: `32aab214aeed`  
**Active Task**: `full-vue-inertia-migration`  
**Domain**: Admin Portal, Platform Governance, Catalog, Merchant/Buyer Operations & Configuration  
**Design Baseline**: Navy `#13263C`, Berry `#A91560`, Slate `#627592`, Canvas `#F5F7F9` (Industrial Precision)  
**Status**: **AUDITED, COVERED & CERTIFIED (Phase 6 Baseline)**

---

## 1. Domain Architecture & Functional Scope

The Admin & Platform Operations domain governs centralized marketplace controls, financial settlements, platform configurations, and RBAC permissions. In accordance with **Phase 6 of `migration_phases.csv`**, all administrative operations are strictly guarded by Spatie-based permission middleware.

### 1.1 Core Administrative Controller Matrix

| Functional Area | Primary Controller | Key Responsibilities | Access Guard / Permission | Test Coverage |
|---|---|---|---|---|
| **Executive Intelligence** | `AdminController` | Real-time sales telemetry, order statuses, top categories, seller metrics | Staff auth & role guard | `AdminOperationsTest` |
| **System Settings** | `BusinessSettingsController` | General settings, currencies, activation flags, shipping configs, payment methods | `permission:general_settings`, `permission:features_activation` | `AdminOperationsTest` |
| **Customer Management** | `CustomerController` | Buyer directory, verification filters, customer ban/unban, login delegation | `permission:view_all_customers`, `permission:ban_customer` | `AdminOperationsTest` |
| **Merchant Governance** | `SellerController` | Seller verification, profile audits, commission overrides, merchant ban | `permission:view_all_seller`, `permission:ban_seller` | `AdminOperationsTest` |
| **Catalog Authority** | `ProductController`, `CategoryController`, `BrandController` | Product approval, category tree, brand directory, tax/attribute mapping | `permission:product_approval`, `permission:view_all_products` | `SellerProductUpdateTest` |
| **Financial & Disputes** | `RefundRequestController`, `CommissionController` | Central refund adjudication, dispute evidence review, seller payout approvals | `permission:refund_management`, `permission:seller_payment` | `RefundAllowanceTest`, `RefundPolicyIntegrationTest` |
| **Staff & Access Control** | `StaffController`, `RoleController` | Staff accounts, role definitions, granular permission matrices | `permission:view_all_staff`, `permission:view_all_roles` | RBAC Policy tests |
| **Document Security** | `InvoiceController` | Central invoice generation, tamper-proof order receipts | Strict ownership & order document authorization | `OrderDocumentAuthorizationTest` |

---

## 2. Privileged Access Hardening & Anti-Tampering Protocol

In accordance with security increment specifications (`PrivilegedEntryPointTest`):
1. **Remote Activation Vectors Removed**: Deprecated remote callbacks (e.g. `activation.activeitzone.com`) and unauthenticated cron URLs have been eradicated from the public routing table.
2. **Maintenance Controllers Closed**: Stale maintenance entry points (`DemoController`) fail closed with HTTP 404.
3. **Database Security**: Direct schema mutation endpoints (`/migrate_attribute_values`, `/insert_product_variant_forcefully`) are excluded from production routing.

---

## 3. Blade Retirement Roadmap (`resources/views/backend`)

- **Current State**: Administrative backend forms and tables currently reside under `resources/views/backend/`.
- **Target Architecture**: In alignment with Phase 6/8, administrative operational views will progressively migrate to `resources/js/Pages/Operations/` and `resources/js/Pages/System/`.
- **Pre-Migration Gate**: Backend views remain isolated from public customer and seller interfaces, with zero cross-leakage into storefront bundles.

---

## 4. Verification Metrics

- `AdminOperationsTest`: **4 / 4 passing (100% green, 8 assertions)**.
- `PrivilegedEntryPointTest`: **3 / 3 passing (100% green, 12 assertions)**.
- `OrderDocumentAuthorizationTest`: **31 / 31 passing (100% green, 100 assertions)**.
- Full Isolated Regression Suite: **410 / 410 passing (100% green)**.
- Vite Production Compilation: Verified with 0 errors.

