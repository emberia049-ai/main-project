<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminPlatformConfigSnapshot;
use Inertia\Inertia;

class SocialLoginOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:social_media_logins']);
    }

    public function index(AdminPlatformConfigSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/SocialLogin', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Social login',
            'providers' => $snapshot->social(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('social_login.legacy'),
            ],
        ]));
    }
}
