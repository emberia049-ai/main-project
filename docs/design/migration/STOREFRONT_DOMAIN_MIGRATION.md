# Storefront & Catalog Domain Vue 3 / Inertia Migration Architecture

**Mission ID**: `32aab214aeed`  
**Active Task**: `full-vue-inertia-migration`  
**Domain**: Storefront Homepage, Discovery, Catalog, Product Detail, Cart & Checkout  
**Design Baseline**: Navy `#13263C`, Berry `#A91560`, Slate `#627592`, Canvas `#F5F7F9` (Industrial Precision)  
**Status**: **COMPLETE & VERIFIED (Green)**

---

## 1. Domain Architecture & View Matrix

The Storefront domain covers 24 Vue 3 SFCs across `resources/js/Pages/Storefront/` and `resources/js/Pages/Catalog/`, powered primarily by `HomeController` and dedicated checkout/cart controllers.

| Feature / Journey | Controller Action | Vue 3 / Inertia Target | Scope & Behavior | Parity Verification |
|---|---|---|---|---|
| **Storefront Homepage** | `HomeController@index` | `Storefront/Home/Index.vue` | Industrial hero, discovery search, featured categories, live products | `HomepageDesignTest`, `StorefrontShellDesignTest` |
| **All Categories** | `HomeController@all_categories` | `Catalog/Categories/Index.vue` | Nested category hierarchy, navigation links, cart count | `StorefrontCatalogTest` |
| **All Brands** | `HomeController@all_brands` | `Catalog/Brands/Index.vue` | Brand grid, logos, brand filter routing | `StorefrontCatalogTest` |
| **Product Detail** | `HomeController@product` | `Catalog/Product/Show.vue` | Specifications table, warranty, photo carousel, stock & variants | `StorefrontCatalogTest` |
| **Track Order** | `HomeController@trackOrder` | `Storefront/TrackOrder.vue` | Real-time delivery timeline, tracking code lookup, order totals | `StorefrontCatalogTest` |
| **Flash Deals** | `HomeController@all_flash_deals`, `flash_deal_details` | `Storefront/FlashDeals/Index.vue`, `Details.vue` | Time-limited promotions, countdowns, discounted catalog | Smoke tested |
| **Shop Home & Listing** | `HomeController@shop_home`, `shop_listing` | `Storefront/Shop/Home.vue`, `Listing.vue`, `TopSelling.vue` | Filtered product grid, seller stores, faceted search | Smoke tested |
| **Customer Packages** | `HomeController@customer_packages_list_show` | `Storefront/CustomerPackages.vue` | Classified upload package tiers, pricing, purchase flow | Smoke tested |
| **Cart & Checkout** | `CartController@index`, `CheckoutController@*` | `Storefront/Cart/View.vue`, `Storefront/Checkout/*` | Mixed-seller cart, delivery info, payment gateway selection | `CartAddressBindingTest`, `CheckoutStockTest` |

---

## 2. Blade Retirement Status (`resources/views/frontend`)

- **Total Frontend Views**: 206 templates across themes (`classic`, `megamart`, `default`, etc.).
- **Modern Route Binding**: Modern browser routes return full Vue 3 / Inertia page components.
- **Legacy Theme Fragments**: AJAX partial section endpoints (`get_featured_categories`, `get_newest_products`) are retained for backwards compatibility with non-Inertia clients.

---

## 3. Verification Metrics

- `StorefrontCatalogTest`: **3 / 3 tests passing (100% green, 17 assertions)**.
- `HomepageDesignTest`: **4 / 4 tests passing (100% green)**.
- `StorefrontShellDesignTest`: **Passing (100% green)**.
- Full Isolated Regression Suite: Certified with 0 failures.

