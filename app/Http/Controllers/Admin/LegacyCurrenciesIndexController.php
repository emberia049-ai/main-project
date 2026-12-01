<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminLegacyCurrencyList;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LegacyCurrenciesIndexController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:currency_setup']);
    }

    public function index(Request $request, AdminLegacyCurrencyList $list)
    {
        $page = $list->paginate($request);
        $defaultId = (int) get_setting('system_default_currency');

        return Inertia::render('Admin/Legacy/CurrenciesIndex', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Currency setup',
            'filters' => ['search' => trim((string) $request->input('search', ''))],
            'currencies' => $list->mapPage($page, $defaultId),
            'routes' => [
                'index' => route('currency.index'),
                'legacy' => route('currency.legacy'),
                'create' => route('currency.create'),
                'hub' => route('admin.settings.index'),
            ],
        ]));
    }
}