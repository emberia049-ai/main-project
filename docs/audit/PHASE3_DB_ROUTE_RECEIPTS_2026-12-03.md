# Phase 3 route registration and middleware receipts

**Date:** 3 Dec 2026 (Asia/Karachi)

## Isolated database used

The repository `phpunit.xml` targets MySQL on 127.0.0.1:3306. The WAMP service was stopped and could not be started through Windows service control, so verification used a new disposable MySQL 9.1.0 data directory under the operating-system temp folder. For route checks, a new `bighouz_test` database, a minimal `business_settings` table, and the `sslcommerz_sandbox=0` row were created for controller construction. A later `artisan migrate` attempt created a migration table and several core tables in this disposable database before failing at the missing `categories` baseline. No WAMP/project database was connected to or changed.

Commands were run with process-local environment values `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=bighouz_test`, `DB_USERNAME=root`, and an empty password. Each route query used `php artisan route:list --path=<path> -vv` or `--name=<name> -vv`; all listed checks exited successfully.

## Route checks passed

| Filter | Result | Observed middleware/action highlights |
|---|---|---|
| `admin/orders/update_delivery_status` | 1 route | POST to `App\Http\Controllers\OrderController@update_delivery_status`, admin/auth middleware |
| `delivery-boy.orders.update_delivery_status` | 1 route | POST `orders/update_delivery_status`, `IsUser`, verified and unbanned middleware |
| `customer/checkout` | 2 routes | GET show and POST store, `IsCustomer`, verified and unbanned middleware |
| `admin/pos-manager/checkout` | 1 route | POST checkout, admin middleware and `permission:pos_manager` |
| `seller/catalog/import` | 2 routes | POST import and import-skin, seller/verified/user middleware |
| `seller/imported-products/map` | 2 routes | GET commercial show and PATCH commercial update, seller/verified/user middleware |
| `api/v2/auth/seller/import-products` | 1 route | POST, Sanctum auth, system key and payment-route middleware |
| `seller/store/imported/products` | 1 route | POST, seller/verified/user middleware |
| `product/import-to-seller` | 1 route | POST with broad auth middleware; handler has an explicit seller/banned/role guard |
| `seller/orders` | 4 web routes | GET index/show and POST delivery/payment status; absent CRUD resource actions are not registered |

These are registration and middleware-resolution receipts only. They do not prove authorization outcomes, stock changes, response behavior, rollback, MySQL concurrency, or successful payment.

## Database harness failure

`php artisan migrate --force` against the disposable empty database failed at `2025_01_23_182204_create_seller_category_preferences_table`: the foreign key references `categories`, but no earlier tracked migration creates that baseline table. The migration was not bypassed, and no project/WAMP data was touched. This confirms that a reproducible empty-database harness remains unavailable until the baseline schema/migration ordering is repaired.
