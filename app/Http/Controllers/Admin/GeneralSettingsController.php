<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminGeneralSettingsSnapshot;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class GeneralSettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:general_settings']);
    }

    public function index(AdminGeneralSettingsSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/General', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'General settings',
            'settings' => $snapshot->forPage(),
            'routes' => [
                'index' => route('general_setting.index'),
                'hub' => route('admin.settings.index'),
                'update' => route('business_settings.update'),
                'legacyLogos' => route('general_setting.legacy'),
                'logoUpload' => route('general_setting.logos.store'),
                'logoClear' => route('general_setting.logos.clear'),
            ],
        ]));
    }
}