<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminLegacyLanguageList;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LegacyLanguagesIndexController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:language_setup']);
    }

    public function index(Request $request, AdminLegacyLanguageList $list)
    {
        $page = $list->paginate($request);
        $defaultCode = trim((string) env('DEFAULT_LANGUAGE', ''));

        return Inertia::render('Admin/Legacy/LanguagesIndex', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Language setup',
            'filters' => ['search' => trim((string) $request->input('search', ''))],
            'languages' => $list->mapPage($page, $defaultCode),
            'routes' => [
                'index' => route('languages.index'),
                'legacy' => route('languages.legacy'),
                'create' => route('languages.create'),
                'hub' => route('admin.settings.index'),
            ],
        ]));
    }
}