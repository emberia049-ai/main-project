<?php

namespace App\Http\Controllers\Seller;

use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Services\CatalogImport;
use App\Services\CatalogModeration;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CatalogImportController extends Controller
{
    public function index(Request $request, CatalogImport $catalog)
    {
        $seller = $request->user();
        $catalog->ensureSeller($seller);

        $importedIds = ProductSellerMap::query()
            ->where('seller_id', $seller->id)
            ->pluck('product_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $products = Product::query()
            ->where('approved', 1)
            ->where('published', 1)
            ->where('auction_product', 0)
            ->where('user_id', '!=', $seller->id)
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->input('search').'%');
            })
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Seller/Market/Index', [
            'pageTitle' => 'Marketplace',
            'importPolicy' => $catalog->importPolicyForSeller($seller),
            'notice' => session('success'),
            'search' => (string) $request->input('search', ''),
            'sellerContext' => $this->sellerContext($seller),
            'products' => collect($products->items())->map(function ($product) use ($importedIds) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'unitPrice' => number_format((float) $product->unit_price, 2, '.', ''),
                    'imported' => in_array((int) $product->id, $importedIds, true),
                ];
            })->values()->all(),
            'pagination' => [
                'links' => $products->hasPages()
                    ? collect($products->getUrlRange(1, $products->lastPage()))->map(fn ($url, $page) => [
                        'label' => (string) $page,
                        'url' => $url,
                        'active' => $page === $products->currentPage(),
                    ])->values()->all()
                    : [],
            ],
            'routes' => [
                'dashboard' => route('seller.dashboard'),
                'marketplace' => route('seller.market'),
                'products' => route('seller.products'),
                'imports' => route('seller.imported_products'),
                'orders' => route('seller.orders.index'),
                'shop' => route('seller.shop.index'),
                'logout' => route('logout'),
                'import' => route('seller.catalog.import'),
                'importSkin' => route('seller.catalog.import-skin'),
            ],
            'labels' => [
                'dashboard' => 'Dashboard',
                'marketplace' => 'Marketplace',
                'products' => 'Products',
                'imports' => 'My Imports',
                'orders' => 'Orders',
                'shopSettings' => 'Shop Settings',
                'menuSearch' => 'Search in menu',
                'sellerNavigation' => 'Seller navigation',
                'skipToContent' => 'Skip to main content',
                'logout' => 'Log out',
                'readOnly' => 'Canonical catalog details are read-only.',
                'searchPlaceholder' => 'Search products by name',
                'empty' => 'No products found',
                'pagination' => 'Pagination',
            ],
        ]);
    }

    public function import(Request $request, CatalogImport $catalog)
    {
        $seller = $request->user();
        $catalog->ensureSeller($seller);
        $commercial = $this->commercialInput($request);
        $productId = (int) $request->validate([
            'product_id' => 'required|integer',
        ])['product_id'];

        $catalog->importListing($seller, $productId, $commercial);

        return redirect()->route('seller.imported_products')->with('success', 'Product imported.');
    }

    public function importSkin(Request $request, CatalogImport $catalog)
    {
        $seller = $request->user();
        $catalog->ensureSeller($seller);
        $commercial = $this->commercialInput($request);
        $token = $request->validate([
            'token' => 'required|string|max:160',
        ], [
            'token.required' => 'Enter a SKIN or D-SKIN.',
        ])['token'];

        $catalog->importToken($seller, trim($token), $commercial);

        return redirect()->route('seller.imported_products')->with('success', 'Product imported from SKIN.');
    }

    private function commercialInput(Request $request): array
    {
        $data = $request->validate([
            'commercial_price' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'margin_amount' => 'required|numeric|min:0',
            'margin_type' => 'required|in:percentage,flat',
            'commercial_stock' => 'required|integer|min:0|max:999999',
            'est_shipping_days' => 'required|integer|min:0|max:365',
            'discount' => 'required|numeric|min:0|max:100',
        ], $this->commercialMessages());

        if ($data['margin_type'] === 'percentage' && (float) $data['margin_amount'] > 100) {
            throw ValidationException::withMessages([
                'margin_amount' => 'Percentage margin cannot be more than 100.',
            ]);
        }

        return $data;
    }

    private function commercialMessages(): array
    {
        return [
            'commercial_price.required' => 'Enter a commercial price in rupees, with up to 2 decimals.',
            'commercial_price.regex' => 'Enter a commercial price in rupees, with up to 2 decimals.',
            'margin_amount.required' => 'Enter a margin amount.',
            'margin_amount.numeric' => 'Enter a margin amount.',
            'margin_amount.min' => 'Margin cannot be negative.',
            'margin_type.required' => 'Choose a margin type of percentage or flat.',
            'margin_type.in' => 'Choose a margin type of percentage or flat.',
            'commercial_stock.required' => 'Enter a stock quantity.',
            'commercial_stock.integer' => 'Enter a stock quantity.',
            'commercial_stock.min' => 'Stock cannot be negative.',
            'est_shipping_days.required' => 'Enter estimated shipping days.',
            'est_shipping_days.min' => 'Estimated shipping days must be between 0 and 365.',
            'est_shipping_days.max' => 'Estimated shipping days must be between 0 and 365.',
            'discount.required' => 'Enter a discount.',
            'discount.numeric' => 'Enter a discount.',
            'discount.min' => 'Discount cannot be negative.',
            'discount.max' => 'Discount cannot be more than 100.',
        ];
    }

    private function sellerContext($seller): array
    {
        $shop = $seller->shop;
        $moderation = app(CatalogModeration::class);

        return [
            'name' => $shop?->name ?: $seller->name,
            'email' => $seller->email,
            'logoUrl' => static_asset('assets/img/placeholder.jpg'),
            'type' => $seller->seller_type,
            'verified' => (int) ($shop?->verification_status ?? 0) === 1,
            'profileState' => $shop ? $moderation->sellerState($shop) : 'pending',
            'profileRejectionReason' => $shop ? $moderation->sellerReason($shop) : null,
            'businessDirectoryEnabled' => false,
        ];
    }
}
