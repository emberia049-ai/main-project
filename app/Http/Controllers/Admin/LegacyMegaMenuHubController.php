<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminLegacyMegaMenuLinks;
use Inertia\Inertia;

class LegacyMegaMenuHubController extends Controller
{
    public function index(AdminLegacyMegaMenuLinks $links)
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'admin', 404);

        $posActive = addon_is_activated('pos_system');

        return Inertia::render('Admin/Legacy/MegaMenuHub', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Legacy admin index',
            'posActive' => $posActive,
            'sections' => $links->sections(),
            'routes' => [
                'index' => route('admin.legacy.hub'),
                'settingsHub' => route('admin.settings.index'),
                'addons' => route('addons.index'),
                'posManager' => route('poin-of-sales.index'),
                'posConfiguration' => route('poin-of-sales.activation'),
            ],
        ]));
    }
}