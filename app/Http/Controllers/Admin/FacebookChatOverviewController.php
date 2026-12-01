<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminFacebookConfigSnapshot;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class FacebookChatOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:facebook_chat']);
    }

    public function index(AdminFacebookConfigSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/FacebookChat', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Facebook chat',
            'overview' => $snapshot->chat(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('facebook_chat.legacy'),
            ],
        ]));
    }
}