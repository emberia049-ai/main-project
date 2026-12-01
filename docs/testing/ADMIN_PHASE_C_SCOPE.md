# Admin Phase C — POS, addons, and legacy finance (kickoff scope)

**Status:** **Slice 2 done** (Phase 23). Slice 1 (Phase 22) + settings/addons/brand partners on `AdminLayout`. Phase D mega-menu/POS index shipped (Phase 24). Phase C does **not** bulk-migrate Blade CRUD.

## Slice 1 (done)

| Screen | Route | Inertia page |
|--------|-------|--------------|
| All products (list) | `products.all` | `Admin/Legacy/ProductsIndex.vue` |
| All orders (list) | `all_orders.index` | `Admin/Legacy/OrdersIndex.vue` |
| Reports hub | `admin.reports.index` | `Admin/Legacy/ReportsHub.vue` |
| Stock report | `stock_report.index` | `Admin/Legacy/StockReport.vue` |

Create/edit, order show, and other report slices remain Blade.

## Slice 2 (done)

| Screen | Route | Inertia page |
|--------|-------|--------------|
| Setup hub | `admin.settings.index` | `Admin/Settings/Hub.vue` |
| General settings | `general_setting.index` | `Admin/Settings/General.vue` |
| Feature activation (overview) | `activation.index` | `Admin/Settings/Activation.vue` |
| Payment methods (overview) | `payment_method.index` | `Admin/Settings/PaymentMethods.vue` |
| Shipping configuration (overview) | `shipping_configuration.index` | `Admin/Settings/Shipping.vue` |
| Order configuration (overview) | `order_configuration.index` | `Admin/Settings/Order.vue` |
| SMTP settings (overview) | `smtp_settings.index` | `Admin/Settings/Smtp.vue` |
| File system & cache (overview) | `file_system.index` | `Admin/Settings/FileSystem.vue` |
| Social login (overview) | `social_login.index` | `Admin/Settings/SocialLogin.vue` |
| Analytics tools (overview) | `google_analytics.index` | `Admin/Settings/Analytics.vue` |
| Google reCAPTCHA (overview) | `google_recaptcha.index` | `Admin/Settings/Recaptcha.vue` |
| Google Maps (overview) | `google-map.index` | `Admin/Settings/Maps.vue` |
| Google Firebase (overview) | `google-firebase.index` | `Admin/Settings/Firebase.vue` |
| Facebook chat (overview) | `facebook_chat.index` | `Admin/Settings/FacebookChat.vue` |
| Facebook comment (overview) | `facebook-comment` | `Admin/Settings/FacebookComment.vue` |
| Currency setup (list) | `currency.index` | `Admin/Legacy/CurrenciesIndex.vue` |
| VAT & tax setup (list) | `tax.index` | `Admin/Legacy/TaxesIndex.vue` |
| Language setup (list) | `languages.index` | `Admin/Legacy/LanguagesIndex.vue` |
| Addon manager | `addons.index` | `Admin/Addons/Index.vue` |
| Brand partner activity | `admin.brand_partners.index` | `Admin/BrandPartners/Activity.vue` |
| Brand inquiries | `admin.brand_inquiries.index` | `Admin/BrandPartners/Inquiries.vue` |

Addon install (`addons.create`) on `Admin/Addons/Create.vue` (Run 4). `AddonController::store` remains legacy zip installer. Logo uploads on general settings link to `general_setting.legacy` for the media picker; Inertia page keeps read-only previews (Run 6). Feature activation overview on `Admin/Settings/Activation.vue` with toggles on `activation.legacy` (Run 6). Payment methods, shipping, and order configuration are read-only Inertia overviews; credential and rate forms stay on `payment_method.legacy`, `shipping_configuration.legacy`, and `order_configuration.legacy` (Run 7). SMTP, file system, and social login overviews report configured/not set only; secrets stay on `smtp_settings.legacy`, `file_system.legacy`, and `social_login.legacy` (Run 8). Analytics, reCAPTCHA, and Maps overviews do the same; ids and API keys stay on `google_analytics.legacy`, `google_recaptcha.legacy`, and `google-map.legacy` (Run 9). Firebase push overview on `Admin/Settings/Firebase.vue`; FCM key stays on `google-firebase.legacy` (Run 10). Facebook chat and comment overviews hide page/app ids; legacy forms at `facebook_chat.legacy` and `facebook-comment.legacy` (Run 11). General settings logo empty state on `Admin/Settings/General.vue` (Run 11). Inertia multipart logo upload at `general_setting.logos.store`; legacy media picker at `general_setting.legacy` (Run 12). Currency list on Inertia; create/edit at `currency.legacy` (Run 12). Addon marketplace external link + zip install CTA on `Admin/Addons/Index.vue` (Run 12). Tax list on Inertia; CRUD at `tax.legacy` (`/tax-configuration`) (Run 13). Logo clear at `general_setting.logos.clear` (Run 13). Setup hub links for currency and tax (Run 13). Language list on Inertia; manager at `languages.legacy` (`/language-configuration`) (Run 14). Setup hub language link and hub lead copy (Run 14). Setup hub + general settings use shared admin chrome navigation (Run 5 polish).

## Phase D slice (done)

| Screen | Route | Inertia page |
|--------|-------|--------------|
| Legacy mega-menu index | `admin.legacy.hub` | `Admin/Legacy/MegaMenuHub.vue` |
| POS manager (thin) | `poin-of-sales.index` | `Admin/Legacy/PosManager.vue` |
| POS configuration | `poin-of-sales.activation` | `Admin/Legacy/PosConfiguration.vue` |

POS cashier UI is **not** in-repo; routes restore sidenav parity and addon-gated manager shell.

## First migration candidates (remaining)

| Area | Examples | Approach | Notes |
|------|----------|----------|-------|
| POS admin | POS dashboard, cashier sessions | Addon package / external terminal | Inertia shell only in MVP |
| Addon marketplace admin | Available-addon marketplace tab | External script | Installed list on Inertia |
| Legacy seller withdraw | `money_withdraw_requests` Blade | Keep Blade; commission **minimum withdraw** now on Inertia commission settings | Settlement-free config |
| Long-tail CRUD | `admin_sidenav` remainder | Migrate only when a feature slice ships | See `ADMIN_MIGRATION_PHASES.md` Phase D |

## Phase C acceptance (per screen)

1. No new wallet, payout, or fulfillment writers unless the slice explicitly requires them.  
2. Feature test: admin authorized, non-admin blocked.  
3. `ADMIN_NAV_PARITY.md` updated when a link moves from Blade-only to Inertia.

## Out of scope for Phase C

KYC live S3 staging execution (ops gate — `KYC_STAGING_VALIDATION.md`), per-worker Playwright fixture users (`E2E_FIXTURE_ISOLATION.md`), and API v2 removal beyond existing guards.