<?php

namespace App\Http\Controllers\Seller;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\Wallet;
use Auth;
use Carbon\Carbon;
use DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        if (!auth()->user()->shop) {
            return redirect()->route('seller.onboarding.store');
        }

        $authUserId = auth()->user()->id;
        $data['this_month_pending_orders'] = OrderDetail::whereSellerId($authUserId)
                                    ->whereDeliveryStatus('pending')
                                    ->whereYear('created_at', Carbon::now()->year)
                                    ->whereMonth('created_at', Carbon::now()->month)
                                    ->count();
        $data['this_month_cancelled_orders'] = OrderDetail::whereSellerId($authUserId)
                                    ->whereDeliveryStatus('cancelled')
                                    ->whereYear('created_at', Carbon::now()->year)
                                    ->whereMonth('created_at', Carbon::now()->month)
                                    ->count();
        $data['this_month_on_the_way_orders'] = OrderDetail::whereSellerId($authUserId)
                                    ->whereDeliveryStatus('on_the_way')
                                    ->whereYear('created_at', Carbon::now()->year)
                                    ->whereMonth('created_at', Carbon::now()->month)
                                    ->count();
        $data['this_month_delivered_orders'] = OrderDetail::whereSellerId($authUserId)
                                    ->whereDeliveryStatus('delivered')
                                    ->whereYear('created_at', Carbon::now()->year)
                                    ->whereMonth('created_at', Carbon::now()->month)
                                    ->count();
                                    
        $data['this_month_sold_amount'] = Order::where('seller_id', Auth::user()->id)
                                    ->wherePaymentStatus('paid')
                                    ->whereYear('created_at', Carbon::now()->year)
                                    ->whereMonth('created_at', Carbon::now()->month)
                                    ->sum('grand_total');
        $data['previous_month_sold_amount'] = Order::where('seller_id', Auth::user()->id)
                                    ->wherePaymentStatus('paid')
                                    ->whereYear('created_at', Carbon::now()->year)
                                    ->whereMonth('created_at', (Carbon::now()->month-1))
                                    ->sum('grand_total');
        
        $data['products'] = filter_products(Product::where('user_id', Auth::user()->id)->orderBy('num_of_sale', 'desc'))->limit(12)->get();
        $data['last_7_days_sales'] = Order::where('created_at', '>=', Carbon::now()->subDays(7))
                                ->where('seller_id', '=', Auth::user()->id)
                                ->where('delivery_status', '=', 'delivered')
                                ->select(DB::raw("sum(grand_total) as total, DATE_FORMAT(created_at, '%d %b') as date"))
                                ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d')"))
                                ->get()->pluck('total', 'date');  

        $authUser = auth()->user();
        $wallet = Wallet::where('user_id', $authUser->id)->first();
        $sellerType = $authUser->seller_type;
        $data['wallet_amount'] = $wallet?->amount ?? 0;
        $data['wallet_amount_formatted'] = single_price($data['wallet_amount']);
        $data['available_balance_formatted'] = single_price($authUser->balance ?? 0);
        $data['pending_balance_formatted'] = single_price($this->pendingBalance());
        $data['upcoming_profit_formatted'] = single_price($this->upcomingProfit());
        $data['upcoming_sale_formatted'] = single_price($this->upcomingSale());
        $data['marketplace_imports'] = ProductSellerMap::where('seller_id', $authUser->id)->where('imported', 1)->count();
        $data['pending_market_orders'] = $data['marketplace_imports'];
        $data['this_month_sold_amount_formatted'] = single_price($data['this_month_sold_amount']);
        $data['previous_month_sold_amount_formatted'] = single_price($data['previous_month_sold_amount']);
        $data['seller_type'] = $sellerType;
        $data['products'] = $data['products']->map(static fn ($product): array => [
            'id' => $product->id,
            'name' => $product->getTranslation('name'),
            'thumbnail' => uploaded_asset($product->thumbnail_img),
            'price' => single_price($product->unit_price),
            'sales' => $product->num_of_sale,
            'rating' => $product->rating,
            'editUrl' => route('seller.products.edit', encrypt($product->id)),
        ])->values()->all();
        $data['last_7_days_sales'] = $data['last_7_days_sales']->map(static fn ($total, $date): array => ['date' => $date, 'total' => (float) $total, 'totalFormatted' => single_price($total)])->values()->all();
        return Inertia::render('Seller/Dashboard/Index', [
            'pageTitle' => translate('Dashboard'),
            'metrics' => $data,
            'routes' => [
                'products' => route('seller.products'),
                'orders' => route('seller.orders.index'),
                'withdrawRequests' => route('seller.money_withdraw_requests.index'),
            ],
            'labels' => array_map(static fn ($v): string => translate($v), [
                'earnings' => 'Earnings & Finances', 'availableBalance' => 'Available Balance', 'pendingBalance' => 'Pending Balance',
                'upcomingProfit' => 'Upcoming Profit', 'upcomingSale' => 'Upcoming Sale', 'withdraw' => 'Withdraw',
                'marketplaceStats' => 'Marketplace Stats', 'amountForWithdraw' => 'Amount available for Withdraw',
                'upcomingProfits' => 'Upcoming Profits', 'marketplaceCommission' => 'Total Commission earned from Marketplace',
                'commissionEarned' => 'Commission Earned', 'commissionFromMarketplace' => 'Commission earned from Marketplace',
                'totalWithdrawn' => 'Total Withdrawn', 'withdrawnAmount' => 'The amount withdrawn',
                'marketplaceImports' => 'Marketplace Imports', 'pendingMarketOrders' => 'Pending Market Orders',
                'topProducts' => 'Top Selling Products', 'salesLast7Days' => 'Last 7 Days Sales', 'product' => 'Product',
                'price' => 'Price', 'sales' => 'Sales', 'rating' => 'Rating', 'emptyProducts' => 'No products found.',
            ]),
        ]);
    }

    private function pendingBalance(): float
    {
        $total = 0.0;
        $combinedOrders = \App\Models\CombinedOrder::with('orders.orderDetails')
            ->where('payment_status', '!=', 'paid')
            ->whereHas('orders.orderDetails', function ($query) {
                $query->where('seller_id', Auth::id());
            })
            ->get();
        foreach ($combinedOrders as $combinedOrder) {
            if (! ($combinedOrder->delivery_status == 'delivered' && $combinedOrder->payment_status != 'unpaid' && $combinedOrder->payment_method == 'cash_on_delivery')) { continue; }
            foreach ($combinedOrder->orders as $order) {
                foreach ($order->orderDetails as $detail) {
                    if ($detail->seller_id == Auth::id() && $detail->seller_id != $detail->source_seller_id) {
                        $total += (float) $detail->seller_profit_amount;
                    }
                }
            }
        }
        return $total;
    }

    private function upcomingProfit(): float
    {
        $total = 0.0;
        $combinedOrders = \App\Models\CombinedOrder::with('orders.orderDetails')
            ->where('payment_status', '!=', 'paid')
            ->whereHas('orders.orderDetails', function ($query) {
                $query->where('seller_id', Auth::id());
            })
            ->get();
        foreach ($combinedOrders as $combinedOrder) {
            if (! ($combinedOrder->delivery_status != 'delivered' && $combinedOrder->payment_method == 'cash_on_delivery')) { continue; }
            foreach ($combinedOrder->orders as $order) {
                foreach ($order->orderDetails as $detail) {
                    if ($detail->seller_id == Auth::id() && $detail->seller_id != $detail->source_seller_id) {
                        $total += (float) $detail->seller_profit_amount;
                    }
                }
            }
        }
        return $total;
    }

    private function upcomingSale(): float
    {
        $total = 0.0;
        $combinedOrders = \App\Models\CombinedOrder::with('orders.orderDetails')
            ->where('payment_status', '!=', 'paid')
            ->whereHas('orders.orderDetails', function ($query) {
                $query->where('source_seller_id', Auth::id());
            })
            ->get();
        foreach ($combinedOrders as $combinedOrder) {
            foreach ($combinedOrder->orders as $order) {
                foreach ($order->orderDetails as $detail) {
                    if ($detail->source_seller_id == Auth::id()) {
                        $total += (float) $detail->source_seller_profit_amount;
                    }
                }
            }
        }
        return $total;
    }
}
