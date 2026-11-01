<?php

namespace App\Http\Controllers\Seller;

use Illuminate\Http\Request;
use App\Models\CommissionHistory;
use App\Models\WalletTransaction;
use Auth;
use Inertia\Inertia;

class CommissionHistoryController extends Controller
{
    public function index(Request $request) {
        $seller_id = Auth::user()->id;
        $date_range = null;
    
        // Fetch wallet transactions for the seller
        $commission_history = WalletTransaction::where('user_id', $seller_id)
            ->orderBy('created_at', 'desc');
    
        // Filter by date range
        if ($request->date_range) {
            $date_range = $request->date_range;
            $date_range1 = explode(" / ", $request->date_range);
            $commission_history = $commission_history->whereBetween('created_at', [$date_range1[0], $date_range1[1]]);
        }
    
        $commission_history = $commission_history->paginate(10);
    
        // Calculate admin profit for each transaction
        foreach ($commission_history as $transaction) {
            $order = $transaction->order;
            $total_admin_profit = 0;
    
            if ($order) {
                foreach ($order->orderDetails as $detail) {
                    $product = $detail->product;
                    if ($product) {
                        $product_price = $product->price;
                        $admin_profit = $product_price - $transaction->amount;
                        $total_admin_profit += max($admin_profit, 0); // Ensure no negative values
                    }
                }
            }
    
            $transaction->admin_profit = $total_admin_profit;
        }
    
        return Inertia::render('Seller/CommissionHistory/Index', [
            'pageTitle' => translate('Commission History'), 'dateRange' => $date_range,
            'transactions' => $commission_history->getCollection()->map(fn ($transaction, $index) => [
                'id' => $transaction->id, 'number' => $index + 1,
                'orderCodeCell' => date('d-m-Y', strtotime($transaction->created_at)),
                'commission' => single_price($transaction->amount),
                'earning' => '-' . single_price($transaction->admin_profit ?? 0),
                'createdAtCell' => translate($transaction->status == 1 ? 'Completed' : 'Pending'),
                'status' => $transaction->status == 1 ? 'completed' : 'pending',
            ])->values(),
            'pagination' => ['currentPage' => $commission_history->currentPage(), 'lastPage' => $commission_history->lastPage(), 'links' => collect($commission_history->linkCollection())->map(fn ($link) => ['url' => $link['url'], 'label' => html_entity_decode(strip_tags($link['label'])), 'active' => $link['active']])->values()],
            'routes' => ['index' => route('seller.commission-history.index')],
            'labels' => array_map(fn ($label) => translate($label), ['dateRange' => 'Daterange', 'filter' => 'Filter', 'number' => '#', 'orderCode' => 'Order Code', 'adminCommission' => 'Admin Commission', 'earning' => 'Earning', 'createdAt' => 'Created At', 'completed' => 'Completed', 'pending' => 'Pending', 'empty' => 'No commission history found.', 'pagination' => 'Commission history pages']),
        ]);
    }
    
}
