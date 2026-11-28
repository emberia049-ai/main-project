<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use App\Models\Category;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request)
    {
        $hot = public_path('hot');

        if (is_file($hot)) {
            return md5_file($hot);
        }

        $manifest = public_path('build/manifest.json');

        if (is_file($manifest)) {
            return md5_file($manifest);
        }

        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();
        $currency = get_system_currency();
        $navigationTree = Category::with('childrenCategories')
            ->where('parent_id', 0)
            ->orderBy('order_level', 'desc')
            ->get()
            ->map(static function (Category $category): array {
                return [
                    'id' => $category->id,
                    'name' => $category->getTranslation('name'),
                    'href' => route('products.category', $category->slug),
                    'children' => $category->childrenCategories->map(static function (Category $child): array {
                        return [
                            'id' => $child->id,
                            'name' => $child->getTranslation('name'),
                            'href' => route('products.category', $child->slug),
                            'children' => $child->categories->map(static function (Category $grandchild): array {
                                return [
                                    'id' => $grandchild->id,
                                    'name' => $grandchild->getTranslation('name'),
                                    'href' => route('products.category', $grandchild->slug),
                                ];
                            })->values(),
                        ];
                    })->values(),
                ];
            })->values();
        $navigationCategories = $navigationTree->take(10)->map(static function (array $category): array {
            return ['id' => $category['id'], 'name' => $category['name'], 'href' => $category['href']];
        })->values();

        return array_merge(parent::share($request), [
            'app' => [
                'name' => config('app.name'),
                'locale' => app()->getLocale(),
                'logo' => get_setting('header_logo') ? uploaded_asset(get_setting('header_logo')) : asset('assets/img/logo.png'),
                'currency' => $currency ? $currency->code.' ('.$currency->symbol.')' : null,
            ],
            'routes' => [
                'home' => route('home'),
                'categories' => route('categories.all'),
                'search' => route('search'),
                'searchSuggestions' => route('search.ajax'),
                'cart' => route('cart'),
                'wishlist' => route('wishlists.index'),
                'wishlistStore' => route('wishlists.store'),
                'compareAdd' => route('compare.addToCompare'),
                'compare' => route('compare'),
                'compareReset' => route('compare.reset'),
                'cartShowModal' => route('cart.showCartModal'),
                'cartAdd' => route('cart.addToCart'),
                'customCartAdd' => url('/cart/add'),
                'productImport' => route('home.product.import'),
                'productQueriesStore' => route('product-queries.store'),
                'reviewsStore' => route('reviews.store'),
                'checkout' => url('/checkout'),
                'sellerProductCreate' => url('/seller/product/create'),
                'variantPrice' => route('products.variant_price'),
                'dashboard' => route('dashboard'),
                'orders' => url('/my-orders'),
                'logout' => route('logout'),
                'login' => route('user.login'),
                'register' => route('user.registration'),
                'trackOrder' => url('/track-order'),
                'sellerJoin' => route('shops.create'),
                'becomePartner' => route('shops.create'),
                'skinExplain' => route('skin.explain'),
                'sellers' => route('sellers'),
                'brands' => route('brands.all'),
                'deals' => route('flash-deals'),
                'terms' => route('terms'),
                'returns' => route('returnpolicy'),
                'support' => route('supportpolicy'),
                'privacy' => route('privacypolicy'),
            ],
            'labels' => [
                'home' => translate('Home'),
                'categories' => translate('Categories'),
                'skipToContent' => translate('Skip to main content'),
                'utilityNavigation' => translate('Utility navigation'),
                'deliveryLocation' => translate('Deliver to Pakistan'),
                'account' => translate('Account'),
                'myAccount' => translate('My Account'),
                'orders' => translate('Orders'),
                'login' => translate('Login'),
                'register' => translate('Register'),
                'logout' => translate('Log Out'),
                'search' => translate('Search products, brands, models or SKUs'),
                'searchButton' => translate('Search'),
                'searchLoading' => translate('Searching...'),
                'searchFailed' => translate('Suggestions could not be loaded.'),
                'searchSuggestions' => translate('Search suggestions'),
                'popularMatches' => translate('Popular Matches'),
                'categorySuggestions' => translate('Category Suggestions'),
                'products' => translate('Products'),
                'stores' => translate('Stores'),
                'noSuggestions' => translate('No matching suggestions found.'),
                'wishlist' => translate('Wishlist'),
                'cart' => translate('Cart'),
                'allCategories' => translate('All Categories'),
                'brands' => translate('Brands'),
                'deals' => translate('Deals'),
                'trackOrder' => translate('Track Order'),
                'helpline' => translate('Helpline'),
                'becomeSeller' => translate('Become a Seller'),
                'close' => translate('Close'),
                'terms' => translate('Terms and conditions'),
                'returns' => translate('Return policy'),
                'support' => translate('Support policy'),
                'privacy' => translate('Privacy policy'),
            ],
            'auth' => [
                'user' => $user ? array_merge($user->only(['id', 'name', 'user_type', 'seller_type']), [
                    'avatarUrl' => $user->avatar_original ? uploaded_asset($user->avatar_original) : null,
                    'accountUrl' => $user->user_type === 'staff' ? url('/admin/profile/') : route('dashboard'),
                ]) : null,
            ],
            'cartCount' => count(get_user_cart()),
            'showCart' => show_global_cart(),
            'navigationCategories' => $navigationCategories,
            'navigationCategoryTree' => $navigationTree,
            'homeFeatureFlags' => config('bighouz_homepage.features', []),
            'sellerNav' => ($user && $user->user_type === 'seller') ? [
                'kyc' => route('seller.kyc.index'),
                'payouts' => route('seller.payouts.pending'),
            ] : null,
        ]);
    }
}
