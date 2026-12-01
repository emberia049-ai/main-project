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
                'externalUrl' => 'https://activeitzone.com/activation/addon',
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
}