<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminFulfillmentConfigSnapshot;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class ShippingConfigurationOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:shipping_configuration']);
    }

    public function index(AdminFulfillmentConfigSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/Shipping', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Shipping configuration',
            'overview' => $snapshot->shipping(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('shipping_configuration.legacy'),
            ],
        ]));
    }
}
