<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\AdminLegacyProductList;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LegacyProductsIndexController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:show_all_products');
    }

    public function index(Request $request, AdminLegacyProductList $list)
    {
        $page = $list->paginate($request);

        return Inertia::render('Admin/Legacy/ProductsIndex', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'All products',
            'filters' => ['search' => trim((string) $request->input('search', ''))],
            'products' => $list->mapPage($page),
            'routes' => [
                'index' => route('products.all'),
                'create' => route('products.create'),
            ],
        ]));
    }
}
