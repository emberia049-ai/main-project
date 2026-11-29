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
        return Inertia::render('Admin/Legacy/ReportsHub', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Reports',
            'reports' => [
                ['label' => 'Stock report', 'href' => route('stock_report.index')],
                ['label' => 'In-house sales', 'href' => route('in_house_sale_report.index')],
                ['label' => 'Seller sales', 'href' => route('seller_sale_report.index')],
                ['label' => 'Commission log', 'href' => route('commission-log.index')],
                ['label' => 'Wallet history', 'href' => route('wallet-history.index')],
                ['label' => 'Earning payout (MVP)', 'href' => route('earning_payout_report.index')],
            ],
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