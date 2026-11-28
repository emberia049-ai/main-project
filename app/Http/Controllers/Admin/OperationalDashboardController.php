<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminOperationalReport;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OperationalDashboardController extends Controller
{
    public function index(Request $request, AdminOperationalReport $report)
    {
        $filters = $report->filters($request);

        return Inertia::render('Admin/Operations/Dashboard', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Operational dashboard',
            'filters' => $filters,
            'metrics' => $report->lines(),
            'results' => $report->search($filters),
            'emptyLabel' => 'No matching records.',
            'links' => [
                ['label' => 'Seller approvals', 'href' => route('admin.moderation.sellers')],
                ['label' => 'Seller KYC', 'href' => route('admin.seller_kyc.index')],
                ['label' => 'Product moderation', 'href' => route('admin.moderation.products')],
                ['label' => 'Commission settings', 'href' => route('business_settings.vendor_commission')],
                ['label' => 'Order fulfillment', 'href' => route('admin.fulfillment.orders')],
                ['label' => 'Seller payouts', 'href' => route('admin.seller_payouts.index')],
                ['label' => 'Courier payouts', 'href' => route('admin.courier_payouts.index')],
                ['label' => 'Customer refunds', 'href' => route('admin.refund_requests.index')],
                ['label' => 'COD remittances', 'href' => route('admin.cod_remittances.index')],
            ],
            'routes' => [
                'dashboard' => route('admin.operations.dashboard'),
                'operationsDashboard' => route('admin.operations.dashboard'),
            ],
        ]));
    }
}
