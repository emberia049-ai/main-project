<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAddonList;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class AddonsIndexController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:manage_addons']);
    }

    public function index(AdminAddonList $list)
    {
        return Inertia::render('Admin/Addons/Index', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Addon manager',
            'addons' => $list->installed(),
            'demoMode' => env('DEMO_MODE') === 'On',
            'marketplace' => [
                'externalUrl' => route('addons.marketplace'),
                'installRoute' => route('addons.create'),
            ],
            'routes' => [
                'index' => route('addons.index'),
                'create' => route('addons.create'),
                'activation' => route('addons.activation'),
                'hub' => route('admin.settings.index'),
                'legacyHub' => route('admin.legacy.hub'),
            ],
        ]));
    }

    public function marketplace()
    {
        return response()->json([
            [
                'name' => 'Bighouz Addon Marketplace',
                'link' => null,
                'image' => static_asset('assets/img/placeholder.jpg'),
                'short_description' => 'Official Bighouz addons will be listed here.',
                'price' => null,
                'purchase' => null,
            ],
        ]);
    }
}
