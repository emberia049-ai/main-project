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
                'import' => route('seller.imported.products.store'),
            ],
            'labels' => [
                'searchPlaceholder' => translate('Search products by name'),
                'importSelected' => translate('Import Selected'),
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

            $adminCommissionType = $sellerCommissionType = null;
            $adminCommissionRate = $sellerCommissionRate = null;
            $sellerProfit = 0;
            $category = Category::find($product->category_id);

            if ($category && $category->commission == 1) {
                $adminCommissionType = $category->commission_rate_type;
                $sellerCommissionType = $category->seller_commission_rate_type;
                $adminCommissionRate = (float) $category->commision_rate;
                $sellerCommissionRate = (float) $category->seller_commission_rate;
            } elseif ($product->commission == 1) {
                $adminCommissionType = $product->admin_commission_type;
                $sellerCommissionType = $product->seller_commission_type;
                $adminCommissionRate = (float) $product->admin_commission_rate;
                $sellerCommissionRate = (float) $product->seller_commission_rate;
            }

            if (!empty($adminCommissionType) && !empty($adminCommissionRate)) {
                $adminProfitPerAmount = $adminCommissionType === 'percentage'
                    ? get_percentage_amount($adminCommissionRate, $itemPrice)
                    : $adminCommissionRate;

                if (!empty($sellerCommissionType) && !empty($sellerCommissionRate)) {
                    $sellerProfit = $sellerCommissionType === 'percentage'
                        ? (int) ($sellerCommissionRate / 100) * $adminProfitPerAmount
                        : (int) $sellerCommissionRate;
                }
            }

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
        abort_unless(Auth::check() && Auth::user()->user_type === 'seller', 403);
        abort_if(Auth::user()->seller_type === 'brand_partner', 403);
        abort_if((bool) Auth::user()->banned, 403);
        $validated = $request->validate([
            'product_ids' => 'required|array|min:1|max:25',
            'product_ids.*' => 'required|integer|distinct|exists:products,id',
        ]);
        $productIds = $validated['product_ids'];
        $seller_id = Auth::id();
        foreach ($productIds as $productId) {
            $product = Product::with('user')->whereKey($productId)
                ->where('approved', 1)
                ->where('published', 1)
                ->where('auction_product', 0)
                ->first();
        
            if ($product) {
                if ($product->user_id == $seller_id) {
                    continue;
                }
                $skin = get_product_full_skin_no(auth()->user(), $product);
                if (!$skin) {
                    return response()->json(['success' => false, 'message' => translate('This offer is missing a seller SKU.')], 422);
                }
                
                // Encrypt the value using Laravel's Crypt
                $encrypted = Crypt::encryptString($skin);
        
                // Hash the encrypted string (sha256) and encode it in base64
                $hashed = hash('sha256', $encrypted);  // You can use sha256 or another fixed-length hash
                $base64 = base64_encode($hashed);      // Encode hash to Base64 for display or storage
        
                // Truncate the hash to get a 10-character length (example length)
                $encryptedHash = Str::limit($base64, 10, '');
        
                            // Check if the ProductSellerMap already exists
                $exists = ProductSellerMap::where([
                    'product_id' => $product->id,
                    'seller_id' => $seller_id,
                    'source_seller_id' => $product->user_id,
                    'original_skin' => !empty($skin) ? $skin : ''
                ])->exists();

                if (!$exists) {
                    ProductSellerMap::create([
                        'product_id' => $product->id,
                        'seller_id' => $seller_id,
                        'source_seller_id' => $product->user_id,
                        'original_skin' => !empty($skin) ? $skin : '',
                        'encrypted_hash' => !empty($skin) ? $encryptedHash : null,
                        'encrypted_value' => !empty($skin) ? $encrypted : null,
                        'sku' => $product->stocks ? $product->stocks[0]->sku : null,
                        'imported' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
        $ret = ['success' => true, 'message' => 'Product(s) Imported Successfully'];
        
        if($request->ajax()){
            $ret['new_html'] = '<button class=" add_to_cart_small_btn rounded-circle p-2 d-flex align-items-center justify-content-center g-import-to-seller" style="aspect-ratio:1/1; background:#eee;color: #000 " data-id="'.$productIds[0].'" data-skin_code="" disabled><i class="las la-check fs-24"></i>  </button>';
        }
        return response()->json($ret);
    }

}
