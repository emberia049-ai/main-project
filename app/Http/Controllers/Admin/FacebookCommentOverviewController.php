<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminFacebookConfigSnapshot;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class FacebookCommentOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:facebook_comment']);
    }

    public function index(AdminFacebookConfigSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/FacebookComment', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Facebook comment',
            'overview' => $snapshot->comment(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('facebook-comment.legacy'),
            ],
        ]));
    }
}