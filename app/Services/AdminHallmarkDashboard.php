<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\Shop;
use App\Models\User;
use Carbon\Carbon;
use DB;
use Illuminate\Support\Facades\Cache;

class AdminHallmarkDashboard
{
    public function smtpAlertVisible(): bool
    {
        return auth()->user()?->can('smtp_settings')
            && env('MAIL_USERNAME') === null
            && env('MAIL_PASSWORD') === null;
    }

    public function inertiaProps(): array
    {
        $root_categories = Category::where('level', 0)->get();

        $cached_graph_data = Cache::remember('cached_graph_data', 86400, function () use ($root_categories) {
            $num_of_sale_data = null;
            $qty_data = null;
            foreach ($root_categories as $category) {
                $category_ids = \App\Utility\CategoryUtility::children_ids($category->id);
                $category_ids[] = $category->id;

                $products = Product::with('stocks')->whereIn('category_id', $category_ids)->get();
                $qty = 0;
                $sale = 0;
                foreach ($products as $product) {
                    $sale += $product->num_of_sale;
                    foreach ($product->stocks as $stock) {
                        $qty += $stock->qty;
                    }
                }
                $qty_data .= $qty.',';
                $num_of_sale_data .= $sale.',';
            }

            return [
                'num_of_sale_data' => $num_of_sale_data,
                'qty_data' => $qty_data,
            ];
        });

        $total_customers = User::where('user_type', 'customer')->where('email_verified_at', '!=', null)->count();
        $total_products = Product::where('approved', 1)->where('published', 1)->count();
        $total_inhouse_products = Product::where('approved', 1)->where('published', 1)->where('added_by', 'admin')->count();
        $total_sellers_products = Product::where('approved', 1)->where('published', 1)->where('added_by', '!=', 'admin')->count();
        $total_categories = Category::count();
        $total_sale = Order::where('delivery_status', 'delivered')->sum('grand_total');
        $sale_this_month = Order::whereYear('created_at', Carbon::now()->year)
            ->whereMonth('created_at', Carbon::now()->month)
            ->sum('grand_total');

        $admin_sale_this_month = Order::select(DB::raw('COALESCE(users.user_type, "admin") as user_type'), DB::raw('COALESCE(SUM(grand_total), 0) as total_sale'))
            ->leftJoin('users', 'orders.seller_id', '=', 'users.id')
            ->whereRaw('users.user_type = "admin"')
            ->whereYear('orders.created_at', Carbon::now()->year)
            ->whereMonth('orders.created_at', Carbon::now()->month)
            ->first();
        $seller_sale_this_month = Order::select(DB::raw('COALESCE(users.user_type, "seller") as user_type'), DB::raw('COALESCE(SUM(grand_total), 0) as total_sale'))
            ->leftJoin('users', 'orders.seller_id', '=', 'users.id')
            ->whereRaw('users.user_type = "seller"')
            ->whereYear('orders.created_at', Carbon::now()->year)
            ->whereMonth('orders.created_at', Carbon::now()->month)
            ->first();

        $sales_stat = Order::select('orders.user_id', 'users.name', 'users.user_type', 'users.avatar_original', DB::raw('SUM(grand_total) as total'), DB::raw('DATE_FORMAT(orders.created_at, "%M") AS month'))
            ->leftJoin('users', 'orders.seller_id', '=', 'users.id')
            ->whereRaw('users.user_type = "admin"')
            ->whereYear('orders.created_at', '=', date('Y'))
            ->groupBy('month')
            ->orderBy(DB::raw('MONTH(orders.created_at)'), 'asc')
            ->get();

        $chartLabels = [];
        $chartValues = [];
        foreach ($sales_stat as $row) {
            $chartLabels[] = $row->month;
            $chartValues[] = (float) $row->total;
        }

        $total_sellers = User::where('user_type', 'seller')->where('email_verified_at', '!=', null)->count();
        $status_wise_sellers = Shop::select('verification_status', DB::raw('COUNT(*) as total'))
            ->whereIn('user_id', function ($q) {
                $q->select('id')
                    ->from(with(new User)->getTable())
                    ->where('user_type', 'seller')
                    ->where('email_verified_at', '!=', null);
            })
            ->groupBy('verification_status')
            ->get();

        $approved_sellers_count = optional($status_wise_sellers->where('verification_status', 1)->first())->total ?? 0;
        $pending_sellers_count = optional($status_wise_sellers->where('verification_status', 0)->first())->total ?? 0;

        $total_order = Order::count();
        $total_placed_order = Order::where('delivery_status', '!=', 'cancelled')->count();
        $total_pending_order = Order::where('delivery_status', 'pending')->count();
        $total_confirmed_order = Order::where('delivery_status', 'confirmed')->count();
        $total_shipped_order = Order::where('delivery_status', 'on_the_way')->count();
        $total_delivered_orders = Order::where('delivery_status', 'delivered')->count();

        $adminUser = User::where('email', 'admin@bighouz.com')->first();
        $adminRow = User::select('id')->where('user_type', 'admin')->first();
        $admin_id = $adminRow?->id;
        $total_inhouse_sale = $admin_id ? Order::where('seller_id', $admin_id)->sum('grand_total') : 0;
        $inhouse_product_rating = Product::where('added_by', 'admin')->where('rating', '!=', 0)->avg('rating');
        $total_inhouse_order = $admin_id ? Order::where('seller_id', $admin_id)->count() : 0;

        $imports_count = ProductSellerMap::where('imported', 1)->count();
        $total_brands = Brand::count();

        $canView = auth()->user()?->can('admin_dashboard') ?? false;

        $sections = [
            'platformGmv' => translate('Platform GMV'),
            'walletBalance' => translate('Wallet Balance'),
            'totalOrders' => translate('Total Orders'),
            'marketplaceCatalog' => translate('Marketplace Catalog'),
            'revenueTelemetry' => translate('Revenue Telemetry'),
            'orderFulfillmentPipeline' => translate('Order Fulfillment Pipeline'),
            'merchantEcosystem' => translate('Merchant Ecosystem'),
            'inhouseRetailPulse' => translate('In-House Retail Pulse'),
            'inhouseTopCategories' => translate('In-house Top Categories'),
            'inhouseTopBrands' => translate('In-house Top Brands'),
            'operationsDashboard' => translate('Operational dashboard'),
        ];

        return [
            'pageTitle' => translate('Dashboard'),
            'sections' => $sections,
            'canViewDashboard' => $canView,
            'smtpAlert' => $this->smtpAlertVisible(),
            'vendorSystemEnabled' => (int) get_setting('vendor_system_activation') === 1,
            'graphCache' => $cached_graph_data,
            'rootCategoryCount' => $root_categories->count(),
            'kpis' => [
                'platformGmv' => single_price($total_sale),
                'saleThisMonth' => single_price($sale_this_month),
                'walletBalance' => $adminUser ? single_price($adminUser->balance) : '-',
                'totalCustomers' => $total_customers,
                'totalOrders' => $total_order,
                'pendingOrders' => $total_pending_order,
                'catalogSkus' => $total_products,
                'totalCategories' => $total_categories,
                'totalBrands' => $total_brands,
                'importsCount' => $imports_count,
            ],
            'revenue' => [
                'saleThisMonth' => single_price($sale_this_month),
                'inhouseThisMonth' => single_price($admin_sale_this_month->total_sale ?? 0),
                'sellerThisMonth' => single_price($seller_sale_this_month->total_sale ?? 0),
                'chartLabels' => $chartLabels,
                'chartValues' => $chartValues,
                'yearlyChartId' => 'admin-revenue-yearly-chart',
                'yearlySeriesLabel' => translate('Yearly Sales'),
            ],
            'funnel' => [
                'placed' => $total_placed_order,
                'confirmed' => $total_confirmed_order,
                'pending' => $total_pending_order,
                'shipped' => $total_shipped_order,
                'delivered' => $total_delivered_orders,
            ],
            'merchant' => [
                'totalSellers' => $total_sellers,
                'approved' => (int) $approved_sellers_count,
                'pending' => (int) $pending_sellers_count,
            ],
            'inhouse' => [
                'totalSale' => single_price($total_inhouse_sale),
                'productCount' => $total_inhouse_products,
                'sellerProductCount' => $total_sellers_products,
                'avgRating' => number_format((float) ($inhouse_product_rating ?? 0), 2),
                'orderCount' => $total_inhouse_order,
            ],
            'routes' => [
                'smtpSettings' => route('smtp_settings.index'),
                'walletHistory' => route('wallet-history.index'),
                'allOrders' => route('all_orders.index'),
                'sellers' => route('sellers.index'),
                'inhouseOrders' => route('inhouse_orders.index'),
                'operationsDashboard' => route('admin.operations.dashboard'),
                'inhouseTopCategories' => route('dashboard.inhouse_top_categories'),
                'inhouseTopBrands' => route('dashboard.inhouse_top_brands'),
                'topSellersProducts' => route('dashboard.top_sellers_products_section'),
            ],
        ];
    }
}