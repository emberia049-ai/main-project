<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminGoogleConfigSnapshot;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class GoogleRecaptchaOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:google_recaptcha_configuration']);
    }

    public function index(AdminGoogleConfigSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/Recaptcha', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Google reCAPTCHA',
            'overview' => $snapshot->recaptcha(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('google_recaptcha.legacy'),
            ],
        ]));
    }
}
