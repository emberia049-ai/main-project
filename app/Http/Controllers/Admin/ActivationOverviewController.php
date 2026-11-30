<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminActivationSnapshot;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class ActivationOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:features_activation']);
    }

    public function index(AdminActivationSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/Activation', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Feature activation',
            'groups' => $snapshot->forPage(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('activation.legacy'),
            ],
        ]));
    }
}