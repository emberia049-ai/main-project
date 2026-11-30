<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminFulfillmentConfigSnapshot;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class OrderConfigurationOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:order_configuration']);
    }

    public function index(AdminFulfillmentConfigSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/Order', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Order configuration',
            'overview' => $snapshot->orders(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('order_configuration.legacy'),
            ],
        ]));
    }
}
