<?php

namespace App\Http\Controllers\Seller;

use App\Models\Product;
use App\Services\CatalogImport;
use Illuminate\Http\Request;
use App\Models\SellerImportedProduct;
use Auth;
use App\Models\User;
use App\Models\ProductSellerMap;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use App\Models\Category;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class SellerMarketController extends Controller
{

    public function index(Request $request)
    {
        // Get the user's selected categories
        $selectedCategories = auth()->user()->categoryPreferences->pluck('category_id')->toArray();

        // Fetch all child categories recursively
        $allCategories = Category::whereIn('id', $selectedCategories)
            ->with('childrenCategories') // Load child categories
            ->get()
            ->flatMap(function ($category) {
                return collect([$category->id])->merge($category->childrenCategories->pluck('id'));
            })
            ->unique()
            ->toArray();

        // Filter products by name and category, and paginate them
        $query = Product::whereIn('category_id', $allCategories);

        if ($request->has('search') && $request->search != '') {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $products = $query->paginate(12); // Paginate the products (12 per page)
    
        // Get already imported product IDs for the user
        $importedProductIds = ProductSellerMap::where('seller_id', Auth::id())->pluck('product_id')->toArray();

        return Inertia::render('Seller/Market/Index', [
            'pageTitle' => translate('Marketplace'),
            'search' => (string) $request->input('search', ''),
            'products' => $this->serializeProducts($products, $importedProductIds),
            'pagination' => [
                'links' => $this->paginationLinks($products),
                'meta' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                ],
            ],
            'importedProductIds' => array_map('intval', $importedProductIds),
            'currencyCode' => optional(get_system_default_currency())->code,
            'routes' => [
                'index' => route('seller.market'),
                'import' => route('home.product.import'),
            ],
            'labels' => [
                'searchPlaceholder' => translate('Search products by name'),
                'importSelected' => translate('Import Selected'),
                'upstreamPrice' => translate('Upstream merchandise price'),
                'storePrice' => translate('Store merchandise price'),
                'parentSkin' => translate('Upstream parent SKIN (paste)'),
                'parentSkinHelp' => translate('Optional. Paste the upstream seller SKIN token or 10-character hash for lineage.'),
                'commercialStock' => translate('Your stock quantity'),
                'estShippingDays' => translate('Est. shipping (days)'),
                'profit' => translate('Profit'),
                'empty' => translate('No products found'),
                'pagination' => translate('Pagination'),
            ],
        ]);
    }

    private function paginationLinks($products): array
    {
        if (! $products->hasPages()) {
            return [];
        }

        $links = [];
        foreach ($products->getUrlRange(1, $products->lastPage()) as $page => $url) {
            $links[] = ['label' => (string) $page, 'url' => $url, 'active' => $page === $products->currentPage()];
        }

        return $links;
    }

    private function serializeProducts($products, array $importedProductIds): array
    {
        $admin = User::where('email', 'admin@bighouz.com')->first();
        $adminId = $admin?->id;

        return collect($products->items())->map(function ($product) use ($importedProductIds, $adminId) {
            $itemPrice = discount_in_percentage($product) > 0
                ? home_discounted_base_price($product, false)
                : home_base_price($product, false);

            $dummyMap = new ProductSellerMap([
                'source_seller_id' => $product->user_id,
                'seller_id' => Auth::id(),
            ]);
            $split = app(\App\Services\CommissionResolverService::class)->calculateOrderDetailSplit(
                $product,
                $dummyMap,
                (float) $itemPrice,
                1
            );
            $sellerProfit = (float) ($split['seller_profit_amount'] ?? 0);

            return [
                'id' => $product->id,
                'name' => $product->name,
                'thumbnail' => $product->thumbnail != null ? my_asset($product->thumbnail->file_name) : static_asset('assets/img/placeholder.jpg'),
                'basePrice' => home_base_price($product),
                'discountedPrice' => number_format(home_discounted_base_price($product, false)),
                'discountPercent' => discount_in_percentage($product),
                'imported' => in_array($product->id, $importedProductIds),
                'sellerProfit' => $sellerProfit > 0 ? number_format($sellerProfit) : null,
                'adminId' => $adminId,
            ];
        })->values()->all();
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->user_type === 'seller', 403);
        abort_if($user->seller_type === 'brand_partner', 403);
        abort_if((bool) $user->banned, 403);
        $validated = $request->validate([
            'product_ids' => 'required|array|min:1|max:25',
            'product_ids.*' => 'required|integer|distinct|exists:products,id',
            'prices' => 'required|array',
            'skin_codes' => 'nullable|array',
            'commercial' => 'nullable|array',
        ]);
        $productIds = $validated['product_ids'];
        $seller_id = $user->id;
        $pending = [];
        foreach ($productIds as $productId) {
            $product = Product::with(['user', 'stocks'])->whereKey($productId)
                ->where('approved', 1)
                ->where('published', 1)
                ->where('auction_product', 0)
                ->first();

            if (!$product || (int) $product->user_id === (int) $seller_id) {
                continue;
            }
            $skin = get_product_full_skin_no($user, $product);
            if (!$skin) {
                return response()->json(['success' => false, 'message' => translate('This offer is missing a seller SKU.')], 422);
            }

            $exists = ProductSellerMap::where([
                'product_id' => $product->id,
                'seller_id' => $seller_id,
                'source_seller_id' => $product->user_id,
                'original_skin' => $skin,
            ])->exists();
            if ($exists) {
                continue;
            }

            $quoted = $request->input('prices.'.$product->id);
            $upstream = $this->merchandisePaisa(is_array($quoted) ? ($quoted['upstream'] ?? null) : null);
            $store = $this->merchandisePaisa(is_array($quoted) ? ($quoted['store'] ?? null) : null);
            if ($upstream === null || $store === null) {
                return response()->json(['success' => false, 'message' => translate('Enter upstream and store merchandise prices in rupees, with up to 2 decimals.')], 422);
            }
            $commercial = $request->input('commercial.'.$product->id);
            $stock = is_array($commercial) ? $this->commercialStock($commercial['stock'] ?? null) : null;
            $shipDays = is_array($commercial) ? $this->shippingDays($commercial['est_shipping_days'] ?? null) : null;

            $pending[] = [
                'product' => $product,
                'skin' => $skin,
                'upstream' => $upstream,
                'store' => $store,
                'commercial_stock' => $stock,
                'est_shipping_days' => $shipDays,
                'parent_id' => $this->parentMapId(
                    $product->id,
                    $seller_id,
                    $this->normalizePastedParentSkin($request->input('skin_codes.'.$product->id))
                ),
            ];
        }
        $createdMaps = DB::transaction(function () use ($pending, $seller_id): array {
            $productIds = collect($pending)->pluck('product.id')->map(static fn ($id): int => (int) $id)->unique()->sort()->values();
            $products = Product::query()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $parentMapIds = collect($pending)->pluck('parent_id')->filter()->map(static fn ($id): int => (int) $id)->unique()->sort()->values();
            $parents = $parentMapIds->isNotEmpty()
                ? ProductSellerMap::query()->whereIn('id', $parentMapIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id')
                : collect();

            $created = [];
            foreach ($pending as $row) {
                $product = $products->get((int) $row['product']->id);
                if (!$product || (int) $product->approved !== 1 || (int) $product->published !== 1 || (int) $product->auction_product === 1 || (int) $product->user_id === $seller_id) {
                    throw ValidationException::withMessages(['product_ids' => 'A selected product is no longer available to import.']);
                }
                if ($row['parent_id'] !== null) {
                    $parent = $parents->get((int) $row['parent_id']);
                    if (!$parent || (int) $parent->product_id !== (int) $product->id || (int) $parent->seller_id === $seller_id) {
                        throw ValidationException::withMessages(['skin_codes' => 'The selected parent SKIN is no longer valid for this product.']);
                    }
                }
                $product->load('stocks');
                $skin = $row['skin'];
                $exists = ProductSellerMap::query()->where([
                    'product_id' => $product->id,
                    'seller_id' => $seller_id,
                    'source_seller_id' => $product->user_id,
                    'original_skin' => $skin,
                ])->exists();
                if ($exists) {
                    continue;
                }

                $encrypted = Crypt::encryptString($skin);
                $encryptedHash = Str::limit(base64_encode(hash('sha256', $encrypted)), 10, '');
                $lineage = ProductSellerMap::lineageFromImport($seller_id, $row['parent_id']);
                $created[] = ProductSellerMap::create([
                    'product_id' => $product->id,
                    'seller_id' => $seller_id,
                    'source_seller_id' => $product->user_id,
                    'parent_map_id' => $row['parent_id'],
                    'lineage_depth' => $lineage['lineage_depth'],
                    'store_partner_id' => $lineage['store_partner_id'],
                    'upstream_merchandise_paisa' => $row['upstream'],
                    'store_merchandise_paisa' => $row['store'],
                    'commercial_stock' => $row['commercial_stock'],
                    'est_shipping_days' => $row['est_shipping_days'],
                    'is_live' => true,
                    'original_skin' => $skin,
                    'encrypted_hash' => $encryptedHash,
                    'encrypted_value' => $encrypted,
                    'sku' => $product->stocks->first()?->sku,
                    'imported' => 1,
                ]);
            }

            return $created;
        }, 3);

        foreach ($createdMaps as $map) {
            Log::info('seller_map.commercial_recorded', [
                'map_id' => $map->id,
                'product_id' => $map->product_id,
                'seller_id' => $seller_id,
                'parent_map_id' => $map->parent_map_id,
                'upstream_merchandise_paisa' => $map->upstream_merchandise_paisa,
                'store_merchandise_paisa' => $map->store_merchandise_paisa,
                'actor_id' => $seller_id,
            ]);
        }
        $ret = ['success' => true, 'message' => 'Product(s) Imported Successfully'];
        
        if($request->ajax()){
            $ret['new_html'] = '<button class=" add_to_cart_small_btn rounded-circle p-2 d-flex align-items-center justify-content-center g-import-to-seller" style="aspect-ratio:1/1; background:#eee;color: #000 " data-id="'.$productIds[0].'" data-skin_code="" disabled><i class="las la-check fs-24"></i>  </button>';
        }
        return response()->json($ret);
    }

    private function merchandisePaisa($rupees): ?int
    {
        if (is_int($rupees)) {
            $text = (string) $rupees;
        } elseif (is_string($rupees)) {
            $text = trim($rupees);
        } else {
            return null;
        }
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $text)) {
            return null;
        }
        [$whole, $frac] = array_pad(explode('.', $text, 2), 2, '00');
        if (strlen($whole) > 12) {
            return null;
        }

        return ((int) $whole) * 100 + (int) str_pad($frac, 2, '0');
    }

    private function normalizePastedParentSkin($value): ?string
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return null;
        }
        $text = trim((string) $value);
        if ($text === '' || strlen($text) > 160 || preg_match('/[\x00-\x1F\x7F]/', $text)) {
            return null;
        }

        return $text;
    }

    public function commercialShow(Request $request, int $id, CatalogImport $catalog)
    {
        $user = $request->user();
        abort_unless($user && $user->user_type === 'seller', 403);

        $map = ProductSellerMap::whereKey($id)
            ->where('seller_id', $user->id)
            ->where('imported', 1)
            ->firstOrFail();

        return response()->json(['success' => true, 'map' => $catalog->present($map)]);
    }

    public function updateCommercial(Request $request, int $id, CatalogImport $catalog)
    {
        $user = $request->user();
        abort_unless($user && $user->user_type === 'seller', 403);
        if ($request->hasAny(CatalogImport::CANONICAL_FIELDS)) {
            abort(403);
        }

        $map = ProductSellerMap::whereKey($id)->where('seller_id', $user->id)->where('imported', 1)->firstOrFail();

        $validated = $request->validate([
            'upstream' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'store' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'commercial_price' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'margin_amount' => 'nullable|numeric|min:0',
            'margin_type' => 'nullable|in:percentage,flat',
            'commercial_stock' => 'nullable|integer|min:0|max:999999',
            'est_shipping_days' => 'nullable|integer|min:0|max:365',
            'discount' => 'nullable|numeric|min:0|max:100',
            'is_live' => 'nullable|boolean',
        ], [
            'commercial_price.regex' => 'Enter a commercial price in rupees, with up to 2 decimals.',
            'store.regex' => 'Enter a commercial price in rupees, with up to 2 decimals.',
            'margin_amount.min' => 'Margin cannot be negative.',
            'margin_amount.numeric' => 'Enter a margin amount.',
            'margin_type.in' => 'Choose a margin type of percentage or flat.',
            'commercial_stock.min' => 'Stock cannot be negative.',
            'est_shipping_days.min' => 'Estimated shipping days must be between 0 and 365.',
            'est_shipping_days.max' => 'Estimated shipping days must be between 0 and 365.',
            'discount.min' => 'Discount cannot be negative.',
            'discount.max' => 'Discount cannot be more than 100.',
        ]);

        if (($validated['margin_type'] ?? null) === 'percentage' && array_key_exists('margin_amount', $validated) && $validated['margin_amount'] !== null && (float) $validated['margin_amount'] > 100) {
            throw ValidationException::withMessages([
                'margin_amount' => 'Percentage margin cannot be more than 100.',
            ]);
        }

        $catalog->applyCommercial($map, $validated);

        return response()->json(['success' => true, 'map' => $catalog->present($map->fresh())]);
    }

    private function commercialStock($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }
        $stock = (int) $value;

        return $stock >= 0 ? $stock : null;
    }

    private function shippingDays($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }
        $days = (int) $value;

        return ($days >= 0 && $days <= 365) ? $days : null;
    }

    private function parentMapId(int $productId, int $sellerId, ?string $skin): ?int
    {
        if ($skin === null || $skin === '') {
            return null;
        }
        $parent = ProductSellerMap::query()
            ->where('product_id', $productId)
            ->where('seller_id', '!=', $sellerId)
            ->where(function ($query) use ($skin) {
                $query->where('original_skin', $skin)->orWhere('encrypted_hash', $skin);
            })
            ->first();

        return $parent?->id;
    }

}
