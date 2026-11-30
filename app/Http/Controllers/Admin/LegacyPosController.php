<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class LegacyPosController extends Controller
{
    public function manager()
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'admin' && $user->can('pos_manager'), 403);
        abort_unless(addon_is_activated('pos_system'), 404);

        return Inertia::render('Admin/Legacy/PosManager', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'POS manager',
            'routes' => [
                'index' => route('poin-of-sales.index'),
                'configuration' => route('poin-of-sales.activation'),
                'legacyHub' => route('admin.legacy.hub'),
                'addons' => route('addons.index'),
            ],
        ]));
    }

    public function configuration()
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'admin' && $user->can('pos_configuration'), 403);

        return Inertia::render('Admin/Legacy/PosConfiguration', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'POS configuration',
            'posActive' => addon_is_activated('pos_system'),
            'routes' => [
                'index' => route('poin-of-sales.activation'),
                'manager' => route('poin-of-sales.index'),
                'legacyHub' => route('admin.legacy.hub'),
                'addons' => route('addons.index'),
            ],
        ]));
    }
}