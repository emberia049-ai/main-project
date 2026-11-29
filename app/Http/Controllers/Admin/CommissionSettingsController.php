<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\CommissionResolverService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CommissionSettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:seller_commission_configuration']);
    }

    public function index()
    {
        $resolver = app(CommissionResolverService::class);
        $strategy = (string) (get_setting('seller_commission_type') ?? 'category_based');
        $retired = in_array($strategy, ['seller_based', 'fixed_rate'], true);

        return Inertia::render('Admin/Commission/Index', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Commission settings',
            'mode' => [
                'productWise' => $resolver->isProductWiseMode(),
                'label' => $resolver->isProductWiseMode() ? 'Product-Wise' : 'Category/Seller Additive',
            ],
            'settings' => [
                'activation' => (int) get_setting('vendor_commission_activation') === 1,
                'strategy' => $retired ? 'category_based' : $strategy,
                'fallback' => (string) (get_setting('vendor_commission') ?? '0'),
                'minimumWithdraw' => (string) (get_setting('minimum_seller_amount_withdraw') ?? '0'),
                'retiredStrategy' => $retired,
            ],
            'routes' => [
                'index' => route('business_settings.vendor_commission'),
                'update' => route('business_settings.update'),
                'categories' => route('categories.index'),
                'sellers' => route('sellers.index'),
            ],
        ]));
    }
}