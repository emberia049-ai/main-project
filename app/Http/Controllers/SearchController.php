<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Search;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Color;
use App\Models\Shop;
use App\Models\Attribute;
use App\Models\AttributeCategory;
use App\Models\ProductSellerMap;
use App\Utility\CategoryUtility;
use Inertia\Inertia;

class SearchController extends Controller
{
    public function index(Request $request, $category_id = null, $brand_id = null)
    {
        
        $brand_search = $request->brands;
        $query        = $request->keyword;
        $sort_by      = $request->sort_by;
        $min_price    = $request->min_price;
        $max_price    = $request->max_price;
        $seller_id    = $request->seller_id;
        $attributes = Attribute::all();
        $selected_attribute_values = array();
        $colors = Color::all();
        $selected_color = null;
        $category = [];
        $categories = [];

        $conditions = [];

        if ($brand_id != null) {
            $conditions = array_merge($conditions, ['brand_id' => $brand_id]);
        } elseif ($request->brand != null) {
            $brand_id = (Brand::where('slug', $request->brand)->first() != null) ? Brand::where('slug', $request->brand)->first()->id : null;
            $conditions = array_merge($conditions, ['brand_id' => $brand_id]);
        }
        
        $products = Product::where($conditions);

        if ($category_id != null) {
            $category_ids = CategoryUtility::children_ids($category_id);
            $category_ids[] = $category_id;
            $category = Category::with('childrenCategories')->find($category_id);

            $products = $category->products();

            $attribute_ids = AttributeCategory::whereIn('category_id', $category_ids)->pluck('attribute_id')->toArray();
            $attributes = Attribute::whereIn('id', $attribute_ids)->get();
        } else {
            $categories = Category::with('childrenCategories', 'coverImage')->where('level', 0)->orderBy('order_level', 'desc')->get();
        }

        if ($min_price != null && $max_price != null) {
            $products->where('unit_price', '>=', $min_price)->where('unit_price', '<=', $max_price);
        }

        // brand condtion 
        if($brand_search !=null){
            $products->whereIn('brand_id',$brand_search);
        }

        if ($query != null) {
            $searchController = new SearchController;
            $searchController->store($request);

            $products->where(function ($q) use ($query) {
                foreach (explode(' ', trim($query)) as $word) {
                    $q->where('name', 'like', '%' . $word . '%')
                        ->orWhere('tags', 'like', '%' . $word . '%')
                        ->orWhereHas('product_translations', function ($q) use ($word) {
                            $q->where('name', 'like', '%' . $word . '%');
                        })
                        ->orWhereHas('stocks', function ($q) use ($word) {
                            $q->where('sku', 'like', '%' . $word . '%');
                        });
                }
            });

            $case1 = $query . '%';
            $case2 = '%' . $query . '%';

            $products->orderByRaw('CASE
                WHEN name LIKE ? THEN 1
                WHEN name LIKE ? THEN 2
                ELSE 3
                END', [$case1, $case2]);
        }

        switch ($sort_by) {
            case 'newest':
                $products->orderBy('created_at', 'desc');
                break;
            case 'oldest':
                $products->orderBy('created_at', 'asc');
                break;
            case 'price-asc':
                $products->orderBy('unit_price', 'asc');
                break;
            case 'price-desc':
                $products->orderBy('unit_price', 'desc');
                break;
            default:
                $products->orderBy('id', 'desc');
                break;
        }

        if ($request->has('color')) {
            $str = '"' . $request->color . '"';
            $products->where('colors', 'like', '%' . $str . '%');
            $selected_color = $request->color;
        }

        if ($request->has('selected_attribute_values')) {
            $selected_attribute_values = $request->selected_attribute_values;
            $products->where(function ($query) use ($selected_attribute_values) {
                foreach ($selected_attribute_values as $key => $value) {
                    $str = '"' . $value . '"';

                    $query->orWhere('choice_options', 'like', '%' . $str . '%');
                }
            });
        }

        $products = filter_products($products)->with('taxes')->paginate(24)->appends(request()->query());

        $allBrands = Brand::all();
        $brandCounts = Product::selectRaw('brand_id, COUNT(*) AS aggregate')
            ->whereNotNull('brand_id')->groupBy('brand_id')->pluck('aggregate', 'brand_id');
        $categoryCounts = Product::selectRaw('category_id, COUNT(*) AS aggregate')
            ->whereNotNull('category_id')->groupBy('category_id')->pluck('aggregate', 'category_id');
        $brandFilters = $allBrands->map(static function (Brand $brand) use ($brandCounts): array {
            return [
                'id' => $brand->id,
                'name' => $brand->getTranslation('name'),
                'count' => (int) ($brandCounts[$brand->id] ?? 0),
            ];
        })->values();

        $rootCategories = $categories instanceof \Illuminate\Support\Collection
            ? $categories->map(static function (Category $item) use ($categoryCounts): array {
                return [
                    'id' => $item->id,
                    'name' => $item->getTranslation('name'),
                    'href' => route('products.category', $item->slug),
                    'count' => (int) ($categoryCounts[$item->id] ?? 0),
                    'iconUrl' => uploaded_asset($item->icon),
                ];
            })->values()
            : collect();

        $categoryTrail = [];
        $categoryChildren = collect();
        $categoryBanner = null;
        if ($category instanceof Category) {
            $categoryBanner = $category->banner ? uploaded_asset($category->banner) : null;
            $categoryTrail[] = [
                'name' => $category->getTranslation('name'),
                'href' => route('products.category', $category->slug),
            ];
            if ((int) $category->parent_id !== 0) {
                $parentCategory = Category::find($category->parent_id);
                if ($parentCategory) {
                    array_unshift($categoryTrail, [
                        'name' => $parentCategory->getTranslation('name'),
                        'href' => route('products.category', $parentCategory->slug),
                    ]);
                }
            }
            $categoryChildren = $category->childrenCategories->map(static function (Category $item) use ($categoryCounts): array {
                return [
                    'id' => $item->id,
                    'name' => $item->getTranslation('name'),
                    'href' => route('products.category', $item->slug),
                    'count' => (int) ($categoryCounts[$item->id] ?? 0),
                    'iconUrl' => uploaded_asset($item->icon),
                ];
            })->values();
        }

        $currentBrand = $brand_id ? Brand::find($brand_id) : null;
        $selectedBrandIds = is_array($brand_search) ? array_map('strval', $brand_search) : [];
        $theme = get_setting('homepage_select');
        $sellerMaps = collect();
        if ($theme === 'megamart' && $products->getCollection()->isNotEmpty()) {
            $sellerMaps = ProductSellerMap::whereIn('product_id', $products->getCollection()->pluck('id'))
                ->get(['product_id', 'seller_id', 'source_seller_id', 'encrypted_hash'])
                ->keyBy(static fn (ProductSellerMap $map) => $map->product_id . ':' . $map->seller_id . ':' . $map->source_seller_id);
        }

        $productItems = $products->getCollection()->map(static function (Product $product) use ($theme, $sellerMaps): array {
            $productUrl = $product->auction_product == 1
                ? route('auction-product', $product->slug)
                : route('product', $product->slug);
            $sellerMapKey = $product->id . ':' . $product->user_id . ':' . $product->user_id;
            if ($theme === 'megamart' && $sellerMaps->has($sellerMapKey)) {
                $productUrl = url('/product/' . $product->slug . '/' . ($sellerMaps[$sellerMapKey]->encrypted_hash ?? ''));
            }

            return [
                'id' => $product->id,
                'name' => $product->getTranslation('name'),
                'href' => $productUrl,
                'imageUrl' => get_image($product->thumbnail),
                'isAuction' => (bool) $product->auction_product,
                'canCart' => show_global_cart(),
                'isWholesale' => (bool) $product->wholesale_product,
                'discountPercent' => (int) discount_in_percentage($product),
                'basePrice' => $product->auction_product == 1 ? null : home_base_price($product),
                'price' => $product->auction_product == 1 ? single_price($product->starting_bid) : home_discounted_base_price($product),
            ];
        })->values();

        $pageTitle = $category instanceof Category
            ? $category->getTranslation('name')
            : ($currentBrand ? $currentBrand->getTranslation('name') : ($query ? translate('Search result for ') . '"' . $query . '"' : translate('All Products')));
        $metaTitle = $category instanceof Category
            ? $category->meta_title
            : ($currentBrand ? $currentBrand->meta_title : get_setting('meta_title'));
        $metaDescription = $category instanceof Category
            ? $category->meta_description
            : ($currentBrand ? $currentBrand->meta_description : get_setting('meta_description'));

        $flattenQuery = static function ($value, string $key) use (&$flattenQuery): array {
            if (!is_array($value)) {
                return [['name' => $key, 'value' => (string) $value]];
            }

            $pairs = [];
            foreach ($value as $nestedKey => $nestedValue) {
                $suffix = is_int($nestedKey) ? '[]' : '[' . $nestedKey . ']';
                $pairs = array_merge($pairs, $flattenQuery($nestedValue, $key . $suffix));
            }

            return $pairs;
        };
        $preservedQuery = [];
        foreach ($request->query() as $queryKey => $queryValue) {
            if (in_array($queryKey, ['keyword', 'min_price', 'max_price', 'brands', 'sort_by', 'view', 'page'], true)) {
                continue;
            }
            $preservedQuery = array_merge($preservedQuery, $flattenQuery($queryValue, (string) $queryKey));
        }

        return Inertia::render('Catalog/ShopListing/Index', [
            'pageTitle' => $pageTitle,
            'metaTitle' => $metaTitle ?: $pageTitle,
            'pageDescription' => $metaDescription,
            'heroTitle' => $category instanceof Category
                ? $category->getTranslation('name')
                : ($currentBrand ? $currentBrand->getTranslation('name') : translate('All Products')),
            'heroImageUrl' => $categoryBanner,
            'homeLabel' => translate('Home'),
            'shopLabel' => translate('Shop'),
            'allCategoriesLabel' => translate('All Categories'),
            'filterLabels' => [
                'categories' => translate('All Categories'), 'priceRange' => translate('Price Range'),
                'catalog' => translate('CATALOG'),
                'minPrice' => translate('Minimum price'), 'maxPrice' => translate('Maximum price'),
                'brands' => translate('Brands'), 'apply' => translate('Apply'),
                'applyFilters' => translate('Apply Filters'), 'sortBy' => translate('Sort By'),
                'newest' => translate('Newest'), 'oldest' => translate('Oldest'),
                'priceAsc' => translate('Price low to high'), 'priceDesc' => translate('Price high to low'),
                'grid' => translate('Grid View'), 'list' => translate('List View'),
                'showMore' => translate('Show More'), 'showLess' => translate('Show Less'),
                'clearAll' => translate('Clear All'), 'noResults' => translate('No Results Found'),
                'noResultsDescription' => translate('We could not find any matches for your search.'),
                'results' => translate('Products'), 'previous' => translate('Previous'), 'next' => translate('Next'),
                'wishlist' => translate('Add to wishlist'), 'compare' => translate('Add to compare'),
                'viewProduct' => translate('View product'), 'viewAuction' => translate('View auction'),
                'chooseOptions' => translate('Choose options'), 'wholesale' => translate('Wholesale'),
                'discount' => translate('Discount'), 'removeFilter' => translate('Remove filter'),
                'quickView' => translate('Quick view'), 'outOfStock' => translate('Out of stock'),
                'variantUnavailable' => translate('This option is currently unavailable.'),
                'quickViewUnavailable' => translate('Product options could not be loaded. Please open the product page.'),
                'cartFailed' => translate('Could not add this item to the cart. Please try again.'),
                'addedToCart' => translate('Added to cart.'), 'customerForCart' => translate('Please use a customer account to add products to your cart.'),
                'loading' => translate('Loading product options'), 'quantity' => translate('Quantity'),
                'color' => translate('Color'), 'inStock' => translate('In stock'), 'available' => translate('Available quantity'),
                'updatingPrice' => translate('Updating price'), 'productImages' => translate('Product images'),
                'showImage' => translate('Show image'), 'close' => translate('Close'),
                'addToCart' => translate('Add to cart'), 'buyNow' => translate('Buy now'), 'visitSeller' => translate('Visit seller'),
                'viewFullDetails' => translate('View full details'),
                'brand' => translate('Brand'), 'seller' => translate('Seller'), 'rating' => translate('Rating'),
                'reviews' => translate('reviews'), 'refundInfo' => translate('Refund information'),
                'recentReviews' => translate('Recent reviews'),
                'refundable' => translate('Refundable'), 'notRefundable' => translate('Not refundable'),
                'viewPolicy' => translate('View policy'), 'share' => translate('Share product'),
                'linkCopied' => translate('Product link copied'), 'shareFailed' => translate('Could not share this product link.'),
                'appliedFilters' => translate('Applied filters'), 'viewToggle' => translate('Product view'),
                'actionFailed' => translate('Action could not be completed. Please try again.'),
                'wishlistAdded' => translate('Added to wishlist'), 'compareAdded' => translate('Added to compare list'),
                'loginForWishlist' => translate('Please log in to use your wishlist.'),
                'customerForWishlist' => translate('Wishlist is available to customer accounts.'),
                'working' => translate('Working'), 'startingBid' => translate('Starting bid'),
            ],
            'categoryId' => $category_id,
            'categoryTrail' => $categoryTrail,
            'categoryChildren' => $categoryChildren,
            'rootCategories' => $rootCategories,
            'brandName' => $currentBrand?->getTranslation('name'),
            'brands' => $brandFilters,
            'selectedBrandIds' => $selectedBrandIds,
            'filters' => [
                'keyword' => $query,
                'minPrice' => $min_price,
                'maxPrice' => $max_price,
                'sortBy' => $sort_by,
                'view' => request('view') === 'list' ? 'list' : 'grid',
            ],
            'products' => $productItems,
            'preservedQuery' => $preservedQuery,
            'pagination' => [
                'currentPage' => $products->currentPage(),
                'lastPage' => $products->lastPage(),
                'total' => $products->total(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
            ],
        ]);
    }

    public function listing(Request $request)
    {
        return $this->index($request);
    }

    public function listingByCategory(Request $request, $category_slug)
    {
        $category = Category::where('slug', $category_slug)->first();
        if ($category != null) {
            return $this->index($request, $category->id);
        }
        abort(404);
    }

    public function listingByBrand(Request $request, $brand_slug)
    {
        $brand = Brand::where('slug', $brand_slug)->first();
        if ($brand != null) {
            return $this->index($request, null, $brand->id);
        }
        abort(404);
    }

    //Suggestional Search
    public function ajax_search(Request $request)
    {
        $keywords = array();
        $query = $request->search;
        $categoryId = $request->category_id;

        $products = Product::where('published', 1)->where('tags', 'like', '%' . $query . '%')->get();
        foreach ($products as $key => $product) {
            foreach (explode(',', $product->tags) as $key => $tag) {
                if (stripos($tag, $query) !== false) {
                    if (sizeof($keywords) > 5) {
                        break;
                    } else {
                        if (!in_array(strtolower($tag), $keywords)) {
                            array_push($keywords, strtolower($tag));
                        }
                    }
                }
            }
        }

        $products_query = filter_products(Product::query());

        $products_query->where('published', 1)
            ->where(function ($q) use ($query) {
                foreach (explode(' ', trim($query)) as $word) {
                    $q->where('name', 'like', '%' . $word . '%')
                        ->orWhere('tags', 'like', '%' . $word . '%')
                        ->orWhereHas('product_translations', function ($q) use ($word) {
                            $q->where('name', 'like', '%' . $word . '%');
                        })
                        ->orWhereHas('stocks', function ($q) use ($word) {
                            $q->where('sku', 'like', '%' . $word . '%');
                        });
                }
            });
        $case1 = $query . '%';
        $case2 = '%' . $query . '%';
        if($categoryId){
            $products_query->where('category_id', $categoryId);
        }
        $products_query->orderByRaw('CASE
                WHEN name LIKE ? THEN 1
                WHEN name LIKE ? THEN 2
                ELSE 3
                END', [$case1, $case2]);
        $products = $products_query->limit(3)->get();

        $categories = Category::where('name', 'like', '%' . $query . '%')
        ->orWhere('id', $categoryId)->get()->take(3);

        $shops = Shop::whereIn('user_id', verified_sellers_id())->where('name', 'like', '%' . $query . '%')->get()->take(3);

        if ($request->expectsJson()) {
            return response()->json([
                'keywords' => array_values($keywords),
                'categories' => $categories->map(static function (Category $category): array {
                    return [
                        'id' => $category->id,
                        'name' => $category->getTranslation('name'),
                        'href' => route('products.category', $category->slug),
                    ];
                })->values(),
                'products' => $products->map(static function (Product $product): array {
                    return [
                        'id' => $product->id,
                        'name' => $product->getTranslation('name'),
                        'href' => route('product', $product->slug),
                        'imageUrl' => uploaded_asset($product->thumbnail_img),
                        'price' => home_discounted_base_price($product),
                        'basePrice' => home_base_price($product),
                    ];
                })->values(),
                'shops' => get_setting('vendor_system_activation') == 1
                    ? $shops->map(static function (Shop $shop): array {
                        return [
                            'id' => $shop->id,
                            'name' => $shop->name,
                            'address' => $shop->address,
                            'href' => route('shop.visit', $shop->slug),
                            'imageUrl' => uploaded_asset($shop->logo),
                        ];
                    })->values()
                    : [],
            ]);
        }

        if (sizeof($keywords) > 0 || sizeof($categories) > 0 || sizeof($products) > 0 || sizeof($shops) > 0) {
            return view('frontend.partials.search_content', compact('products', 'categories', 'keywords', 'shops'));
        }
        return '0';
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $search = Search::where('query', $request->keyword)->first();
        if ($search != null) {
            $search->count = $search->count + 1;
            $search->save();
        } else {
            $search = new Search;
            $search->query = $request->keyword;
            $search->save();
        }
    }
}
