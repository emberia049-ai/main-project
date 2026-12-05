<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminLegacyStockReport;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LegacyReportsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:products_stock_report'])->only('stock');
    }

    public function hub()
    {
        $reports = [
            ['Stock report', 'stock_report.index', 'products_stock_report'],
            ['In-house sales', 'in_house_sale_report.index', 'in_house_product_sale_report'],
            ['Seller sales', 'seller_sale_report.index', 'seller_products_sale_report'],
            ['Commission log', 'commission-log.index', 'commission_history_report'],
            ['Wallet history', 'wallet-history.index', 'wallet_transaction_report'],
            ['Earning payout (MVP)', 'earning_payout_report.index', 'earning_report'],
        ];
        $links = [];
        foreach ($reports as [$label, $routeName, $permission]) {
            if (auth()->user()?->can($permission)) {
                $links[] = ['label' => $label, 'href' => route($routeName)];
            }
        }

        return Inertia::render('Admin/Legacy/ReportsHub', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Reports',
            'reports' => $links,
            'routes' => ['index' => route('admin.reports.index')],
        ]));
    }

    public function stock(Request $request, AdminLegacyStockReport $report)
    {
        $page = $report->paginate($request);

        return Inertia::render('Admin/Legacy/StockReport', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Stock report',
            'filters' => ['categoryId' => (string) ($request->category_id ?? '')],
            'products' => $report->mapPage($page),
            'routes' => [
                'index' => route('stock_report.index'),
                'hub' => route('admin.reports.index'),
            ],
        ]));
    }
}
