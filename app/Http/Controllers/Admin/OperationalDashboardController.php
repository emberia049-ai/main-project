<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminOperationalReport;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OperationalDashboardController extends Controller
{
    public function index(Request $request, AdminOperationalReport $report)
    {
        $filters = $report->filters($request);

        return Inertia::render('Admin/Operations/Dashboard', [
            'pageTitle' => 'Operational dashboard',
            'filters' => $filters,
            'metrics' => $report->lines(),
            'results' => $report->search($filters),
            'emptyLabel' => 'No matching records.',
            'links' => [
                ['label' => 'Seller approvals', 'href' => route('admin.moderation.sellers')],
                ['label' => 'Product moderation', 'href' => route('admin.moderation.products')],
                ['label' => 'Commission settings', 'href' => route('business_settings.vendor_commission')],
                ['label' => 'Order fulfillment', 'href' => route('admin.fulfillment.orders')],
            ],
            'routes' => [
                'dashboard' => route('admin.operations.dashboard'),
            ],
        ]);
    }
}
