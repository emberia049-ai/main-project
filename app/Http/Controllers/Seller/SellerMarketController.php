<?php

namespace App\Http\Controllers\Seller;

use App\Models\Product;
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
        foreach ($pending as $row) {
            $product = $row['product'];
            $skin = $row['skin'];
            $encrypted = Crypt::encryptString($skin);
            $encryptedHash = Str::limit(base64_encode(hash('sha256', $encrypted)), 10, '');
            $lineage = ProductSellerMap::lineageFromImport($seller_id, $row['parent_id']);
            $map = ProductSellerMap::create([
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
            Log::info('seller_map.commercial_recorded', [
                'map_id' => $map->id,
                'product_id' => $product->id,
                'seller_id' => $seller_id,
                'parent_map_id' => $row['parent_id'],
                'upstream_merchandise_paisa' => $row['upstream'],
                'store_merchandise_paisa' => $row['store'],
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

    public function commercialShow(Request $request, int $id)
    {
        $user = $request->user();
        abort_unless($user && $user->user_type === 'seller', 403);

        $map = ProductSellerMap::whereKey($id)
            ->where('seller_id', $user->id)
            ->where('imported', 1)
            ->firstOrFail();

        return response()->json(['success' => true, 'map' => [
            'id' => $map->id,
            'upstream' => $map->upstreamUnitPriceRupees(),
            'store' => $map->customerUnitPriceRupees(),
            'commercial_stock' => $map->commercial_stock,
            'est_shipping_days' => $map->est_shipping_days,
            'is_live' => (bool) $map->is_live,
        ]]);
    }

    public function updateCommercial(Request $request, int $id)
    {
        $user = $request->user();
        abort_unless($user && $user->user_type === 'seller', 403);

        $map = ProductSellerMap::whereKey($id)->where('seller_id', $user->id)->where('imported', 1)->firstOrFail();

        $validated = $request->validate([
            'upstream' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'store' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'commercial_stock' => 'nullable|integer|min:0|max:999999',
            'est_shipping_days' => 'nullable|integer|min:0|max:365',
            'is_live' => 'nullable|boolean',
        ]);

        if (array_key_exists('upstream', $validated) && $validated['upstream'] !== null) {
            $map->upstream_merchandise_paisa = $this->merchandisePaisa($validated['upstream']);
        }
        if (array_key_exists('store', $validated) && $validated['store'] !== null) {
            $map->store_merchandise_paisa = $this->merchandisePaisa($validated['store']);
        }
        if (array_key_exists('commercial_stock', $validated)) {
            $map->commercial_stock = $validated['commercial_stock'];
        }
        if (array_key_exists('est_shipping_days', $validated)) {
            $map->est_shipping_days = $validated['est_shipping_days'];
        }
        if (array_key_exists('is_live', $validated)) {
            $map->is_live = (bool) $validated['is_live'];
        }

        $map->save();

        return response()->json(['success' => true, 'map' => [
            'id' => $map->id,
            'upstream' => $map->upstreamUnitPriceRupees(),
            'store' => $map->customerUnitPriceRupees(),
            'commercial_stock' => $map->commercial_stock,
            'est_shipping_days' => $map->est_shipping_days,
            'is_live' => (bool) $map->is_live,
        ]]);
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
