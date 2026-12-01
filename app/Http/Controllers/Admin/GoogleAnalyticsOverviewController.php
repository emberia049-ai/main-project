<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminGoogleConfigSnapshot;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class GoogleAnalyticsOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:analytics_tools_configuration']);
    }

    public function index(AdminGoogleConfigSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/Analytics', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Analytics tools',
            'overview' => $snapshot->analytics(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('google_analytics.legacy'),
            ],
        ]));
    }
}
