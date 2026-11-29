<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminLegacyOrderList;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LegacyOrdersIndexController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:view_all_orders|view_inhouse_orders|view_seller_orders|view_pickup_point_orders|view_all_offline_payment_orders']);
    }

    public function index(Request $request, AdminLegacyOrderList $list)
    {
        $page = $list->paginate($request);

        return Inertia::render('Admin/Legacy/OrdersIndex', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'All orders',
            'filters' => ['search' => trim((string) $request->input('search', ''))],
            'orders' => $list->mapPage($page),
            'routes' => [
                'index' => route('all_orders.index'),
                'fulfillment' => route('admin.fulfillment.orders'),
            ],
        ]));
    }
}