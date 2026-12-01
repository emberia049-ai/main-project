<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminGoogleConfigSnapshot;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class GoogleMapOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:google_map_setting']);
    }

    public function index(AdminGoogleConfigSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/Maps', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Google Maps',
            'overview' => $snapshot->maps(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('google-map.legacy'),
            ],
        ]));
    }
}
