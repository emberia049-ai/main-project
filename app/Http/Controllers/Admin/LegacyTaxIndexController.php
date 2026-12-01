<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminLegacyTaxList;
use Inertia\Inertia;

class LegacyTaxIndexController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:vat_&_tax_setup']);
    }

    public function index(AdminLegacyTaxList $list)
    {
        return Inertia::render('Admin/Legacy/TaxesIndex', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'VAT & tax setup',
            'taxes' => $list->all(),
            'routes' => [
                'index' => route('tax.index'),
                'legacy' => route('tax.legacy'),
                'hub' => route('admin.settings.index'),
            ],
        ]));
    }
}