<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class AddonsCreateController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:manage_addons']);
    }

    public function create()
    {
        return Inertia::render('Admin/Addons/Create', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Install / update addon',
            'demoMode' => env('DEMO_MODE') === 'On',
            'routes' => [
                'index' => route('addons.index'),
                'store' => route('addons.store'),
            ],
        ]));
    }
}