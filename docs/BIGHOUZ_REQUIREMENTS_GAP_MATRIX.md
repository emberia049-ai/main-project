# Requirements ↔ codebase gap matrix

Maps client voices, patent intent, and existing docs to **this repo** (`main-project`).  
Legend: **OK** = meets intent for Phase-1 | **PARTIAL** | **MISSING** | **RISK** (works but wrong/legacy).

## A. Commission & approval

| Requirement | Status | Evidence / gap |
|-------------|--------|----------------|
| Global ON/OFF category vs product-wise | **OK** | `seller_commission/index.blade.php`, `CommissionResolverService::isProductWiseMode()` |
| 3-level category commission walk | **OK** | `resolveCategoryCommissionNode()` + tests |
| Category + seller **additive** | **OK** | `calculateOrderDetailSplit()` catMinor + shopMinor |
| % and flat on category | **PARTIAL** | DB columns + `CategoryController`; verify all admin category UI paths |
| Shop flat/percentage | **PARTIAL** | `shops.commission_type` + tests; seller modal updated |
| Unblock approve without product commission (category mode) | **OK** | `hasValidCommissionForApproval()` + Blade + `ProductController` guards |
| Admin quality approval always | **OK** | `approved` flag, `product_approve_by_admin` |
| Remove manual commission on every new product (category mode) | **PARTIAL** | Checkout uses resolver; **seller product list UI still uses old math** (`Seller/ProductController` ~L85 int cast bug) |
| Auto-fill `products.admin_commission_*` on create | **PARTIAL** | Some paths in `Seller/ProductController`; not unified resolver snapshot on save |
| `CommissionController` legacy paths | **RISK** | May still use old `seller_commission_type` fixed/seller_based without additive rules |

## B. SKIN, import, lineage

| Requirement | Status | Evidence / gap |
|-------------|--------|----------------|
| Marketplace import approved products | **OK** | `SellerMarketController`, Inertia `Seller/Market/Index` |
| Import by pasted SKIN | **PARTIAL** | Blade `nav.blade.php`; Inertia market props label only — **verify `store` API accepts paste** |
| D-SKIN / parent chain | **PARTIAL** | `parent_map_id`, tests (`PasteSkinImportTest`, `SellerMapCommercialTest`); **no `lineage_depth` / 3-tier store column set** |
| Patent deterministic SKIN | **MISSING** | Current: user serial + SKU + 10-char hash, not full patent segments |
| Canonical locked for downstream | **PARTIAL** | Policy in docs; **no Laravel policy enforcing read-only canonical on edit** |
| Commercial fields on map (price, stock, ship) | **PARTIAL** | Migration `upstream_merchandise_paisa`, `store_merchandise_paisa`; not full Form 2 surface in UI |

## C. Storefront & roles

| Requirement | Status | Evidence / gap |
|-------------|--------|----------------|
| Inertia marketplace home (spec) | **PARTIAL** | `components/home/*`, tokens; visual parity ongoing |
| Blade legacy shop shell | **RISK** | `frontend/layouts/app.blade.php` still used on many routes |
| Main B2B inquiry vs store B2C | **MISSING** | `HomeController::product` supports SKIN map; **no hard UX split inquiry vs cart** |
| Store QR download | **MISSING** | `simplesoftwareio/simple-qrcode` in composer; **no controller/routes** |
| 5-role partner registration | **PARTIAL** | `register_store_partner` route; brand/seller flows exist |

## D. Settlement & wallets

| Requirement | Status | Evidence / gap |
|-------------|--------|----------------|
| Escrow on paid + delivered | **OK** | `OrderController::update_payment_status` wallet credits |
| Resolver at checkout | **OK** | `OrderController` calls `calculateOrderDetailSplit` |
| Store partner margin wallet | **PARTIAL** | `PlatformLedger`, merchandise paisa fields; **not full 3-wallet store tier in all paths** |
| DAG traversal settlement (patent) | **PARTIAL** | 2-tier `source_seller_id` / `seller_id`; store tier incomplete |
| Lineage required for checkout | **PARTIAL** | Map + skin_code on cart lines; guardrails not as strict as patent “no SKIN no sale” |

## E. Subscriptions & revenue

| Requirement | Status | Evidence / gap |
|-------------|--------|----------------|
| Partner subscription packages | **PARTIAL** | `seller_subscription` addon, `seller_package_validity_check` on publish |
| Ads / AdSense / blogs revenue | **OUT OF SCOPE** | Not in Phase-1 build |

## F. Security & SEO

| Requirement | Status | Evidence / gap |
|-------------|--------|----------------|
| Japanese keyword / Merchant hack cleanup | **MISSING** | No audited remediation in repo; **runbook only** (see `BIGHOUZ_SECURITY_GOOGLE_HACK_RUNBOOK.md`) |
| SEO / JSON-LD homepage | **PARTIAL** | `app.php` WebSite schema; homepage meta via settings |

## G. Documentation alignment

| Doc | Role |
|-----|------|
| `docs/BIGHOUZ_LOCKED_BUSINESS_RULES.md` | Single source for business logic |
| `docs/BIGHOUZ_MASTER_REQUIREMENTS_EL5.md` | Visual QA checklist (EL5) |
| `docs/design/PATENT_TO_PRODUCT_UI.md` | UI mapping; updated to point to locked rules |
| `docs/homepage-spec-traceability.md` | Homepage S01–S15 only |
| `docs/implementation/TODO.md` | Security/commerce increments; **commerce patent track added below in COMMERCE_PATENT_ROADMAP** |
| External PDF (Downloads) | Master spec; **not in git** — use `docs/_spec_extract.txt` + locked rules for devs |

## H. Tests (automated signal)

| Area | Tests |
|------|--------|
| Commission resolver | `tests/Feature/CommissionResolverTest.php` |
| SKIN import / map commercial | `tests/Feature/PasteSkinImportTest.php`, `SellerMapCommercialTest.php` |
| Platform ledger settlement | `tests/Feature/PlatformLedgerSettlementTest.php` |
| Homepage / shell | `tests/Isolated/HomepageDesignTest.php`, `StorefrontShellDesignTest.php` |

Run: `npm test` (PHPUnit subset in `package.json`).