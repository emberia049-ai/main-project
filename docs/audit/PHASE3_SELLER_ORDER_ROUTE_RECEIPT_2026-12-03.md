# Seller order route registration receipt

Date: 3 Dec 2026 (Asia/Karachi)

Command (PowerShell):

```powershell
php -r 'require getcwd()."/vendor/autoload.php"; $app=require getcwd()."/bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); foreach (Illuminate\Support\Facades\Route::getRoutes() as $route) { if (str_starts_with($route->uri(), "seller/orders")) { echo implode("|", $route->methods())."\t".$route->uri()."\t".($route->getName() ?? "")."\t".$route->getActionName().PHP_EOL; } }'
```

Observed registered seller order routes:

```text
GET|HEAD    seller/orders    seller.orders.index    App\Http\Controllers\Seller\OrderController@index
GET|HEAD    seller/orders/{order}    seller.orders.show    App\Http\Controllers\Seller\OrderController@show
POST    seller/orders/update_delivery_status    seller.orders.update_delivery_status    App\Http\Controllers\Seller\OrderController@update_delivery_status
POST    seller/orders/update_payment_status    seller.orders.update_payment_status    App\Http\Controllers\Seller\OrderController@update_payment_status
```

A second route check used `php artisan route:list --path=seller/orders -vv` against the disposable MySQL harness described in [route receipts](PHASE3_DB_ROUTE_RECEIPTS_2026-12-03.md). It resolved the four web routes and their middleware; API seller order routes are separate under `api/v2/seller/orders`. This still does not verify HTTP business behavior. The direct route collection command above does not resolve controllers.
