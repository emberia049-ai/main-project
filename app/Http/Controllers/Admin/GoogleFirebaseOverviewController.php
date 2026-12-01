<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminGoogleConfigSnapshot;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class GoogleFirebaseOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:google_firebase_setting']);
    }

    public function index(AdminGoogleConfigSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/Firebase', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Google Firebase',
            'overview' => $snapshot->firebase(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('google-firebase.legacy'),
            ],
        ]));
    }
}