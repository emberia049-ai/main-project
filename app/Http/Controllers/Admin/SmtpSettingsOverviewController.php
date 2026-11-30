<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminPlatformConfigSnapshot;
use Inertia\Inertia;

class SmtpSettingsOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:smtp_settings']);
    }

    public function index(AdminPlatformConfigSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/Smtp', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'SMTP settings',
            'overview' => $snapshot->smtp(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('smtp_settings.legacy'),
            ],
        ]));
    }
}
