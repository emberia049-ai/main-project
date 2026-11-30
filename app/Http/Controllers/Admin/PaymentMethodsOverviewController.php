<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminPaymentMethodsSnapshot;
use Inertia\Inertia;

class PaymentMethodsOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:payment_methods_configurations']);
    }

    public function index(AdminPaymentMethodsSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/PaymentMethods', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Payment methods',
            'overview' => $snapshot->forPage(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('payment_method.legacy'),
            ],
        ]));
    }
}
