<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminPlatformConfigSnapshot;
use Inertia\Inertia;

class FileSystemOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:file_system_&_cache_configuration']);
    }

    public function index(AdminPlatformConfigSnapshot $snapshot)
    {
        return Inertia::render('Admin/Settings/FileSystem', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'File system & cache',
            'overview' => $snapshot->filesystem(),
            'routes' => [
                'hub' => route('admin.settings.index'),
                'legacy' => route('file_system.legacy'),
            ],
        ]));
    }
}
