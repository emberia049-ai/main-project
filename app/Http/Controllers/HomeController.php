<?php

namespace App\Http\Controllers;

use Auth;
use Hash;
use Mail;
use Cache;
use Cookie;
use App\Models\Page;
use App\Models\Shop;
use App\Models\User;
use App\Models\Brand;
use App\Enums\DeliveryStatus;
use App\Models\DeliveryHistory;
use App\Models\Order;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Category;
use App\Models\FlashDeal;
use App\Models\OrderDetail;
use Illuminate\Support\Str;
use App\Models\ProductQuery;
use Illuminate\Http\Request;
use App\Models\AffiliateConfig;
use App\Models\CustomerPackage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Response;
use Illuminate\Auth\Events\PasswordReset;
use App\Models\Cart;
use App\Utility\EmailUtility;
use Artisan;
use DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;
use ZipArchive;
use App\Models\ProductSellerMap;
use App\Models\DeliveryBoy;
use App\Models\SellerCategoryPreference;
use Inertia\Inertia;
use App\Http\Resources\Storefront\HomePageResource;

class HomeController extends Controller
{
    /**
     * Show the application frontend home.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $lang = get_system_language() ? get_system_language()->code : null;
        $featured_categories = Cache::rememberForever('featured_categories', function () {
            return Category::with('bannerImage')->where('featured', 1)->get();
        });

        $homepage = get_setting('homepage_select');
        // Legacy theme fallback reference: $homepage === 'classic' ? 'frontend.classic.index_v2' : 'frontend.' . $homepage . '.index';
            $productCard = static function (Product $product): array {
                return [
                    'id' => $product->id,
                    'name' => $product->getTranslation('name'),
                    'href' => $product->auction_product == 1 ? route('auction-product', $product->slug) : route('product', $product->slug),
                    'imageUrl' => get_image($product->thumbnail),
                    'isAuction' => (bool) $product->auction_product,
                    'canCart' => show_global_cart(),
                    'isWholesale' => (bool) $product->wholesale_product,
                    'discountPercent' => (int) discount_in_percentage($product),
                    'offerType' => $product->auction_product == 1 ? 'auction' : ($product->wholesale_product ? 'b2b_inquiry' : 'b2c'),
                    'basePrice' => $product->auction_product == 1 ? null : html_entity_decode(strip_tags((string) home_base_price($product)), ENT_QUOTES, 'UTF-8'),
                    'price' => $product->auction_product == 1
                        ? html_entity_decode(strip_tags((string) single_price($product->starting_bid)), ENT_QUOTES, 'UTF-8')
                        : html_entity_decode(strip_tags((string) home_discounted_base_price($product)), ENT_QUOTES, 'UTF-8'),
                ];
            };
            $sliderImages = get_slider_images(json_decode(get_setting('home_slider_images', null, $lang), true) ?: []);
            $flashDeal = get_featured_flash_deal();
            $flashProducts = $flashDeal ? get_flash_deal_products($flashDeal->id)
                ->filter(static fn ($entry) => $entry->product && $entry->product->published)
                ->map(static fn ($entry) => $productCard($entry->product))->values() : collect();
            $homeCategoryIds = json_decode((string) get_setting('home_categories'), true) ?: [];
            $homeCategories = collect($homeCategoryIds)->isNotEmpty() ? get_category($homeCategoryIds) : collect();
            $categoryCollections = $homeCategories->map(static function (Category $category) use ($productCard): array {
                return [
                    'id' => $category->id,
                    'name' => $category->getTranslation('name'),
                    'href' => route('products.category', $category->slug),
                    'imageUrl' => isset($category->coverImage->file_name) ? my_asset($category->coverImage->file_name) : static_asset('assets/img/placeholder.jpg'),
                    'products' => get_cached_products($category->id)->take(10)->map($productCard)->values(),
                ];
            })->values();
            $brands = get_setting('top_brands') ? get_brands(json_decode(get_setting('top_brands'))) : collect();
            $todayProducts = filter_products(Product::where('todays_deal', '1'))->orderBy('id', 'desc')->get();
            $bestSellingProducts = get_setting('best_selling') == 1 ? get_best_selling_products(20) : collect();

        $discoveryCategories = Category::where('level', 0)
            ->with(['childrenCategories', 'bannerImage'])
            ->withCount(['products' => static fn ($query) => $query->where('published', 1)])
            ->orderBy('order_level', 'desc')
            ->get();
        $discoveryMapped = $discoveryCategories
            ->filter(static fn (Category $c): bool => $c->products_count > 0)
            ->map(static fn (Category $c): array => [
                'id' => $c->id,
                'name' => $c->getTranslation('name'),
                'slug' => $c->slug,
                'href' => route('products.category', $c->slug),
                'orderLevel' => (int) $c->order_level,
                'productCount' => (int) $c->products_count,
                'iconUrl' => $c->icon ? uploaded_asset($c->icon) : null,
                'imageUrl' => isset($c->bannerImage->file_name) ? my_asset($c->bannerImage->file_name) : ($c->icon ? uploaded_asset($c->icon) : null),
                'subcategories' => $c->childrenCategories->map(static fn ($sc): array => [
                    'id' => $sc->id,
                    'name' => $sc->getTranslation('name'),
                    'slug' => $sc->slug,
                    'href' => route('products.category', $sc->slug),
                ])->values(),
            ])->values();

        $featuredOffers = get_featured_products()->take(12)->map($productCard)->values();
        $brandsMapped = $brands->map(static fn (Brand $brand): array => [
            'id' => $brand->id,
            'name' => $brand->getTranslation('name'),
            'href' => route('products.brand', $brand->slug),
            'imageUrl' => $brand->logo ? uploaded_asset($brand->logo) : static_asset('assets/img/placeholder.jpg'),
        ])->values();

        $home = HomePageResource::make($featuredOffers, $brandsMapped, $discoveryMapped);

        return Inertia::render('Storefront/Home/Index', [
            'home' => $home,
            'discoveryCategories' => $discoveryMapped,
                'pageTitle' => get_setting('meta_title') ?: translate('Bighouz marketplace'),
                'pageDescription' => get_setting('meta_description'),
                'homeLabels' => [
                    'heroEyebrow' => translate(config('bighouz_homepage.hero.eyebrow', 'Connected Commerce for Everyone')),
                    'heroTitle' => translate('One Platform. Multiple Opportunities.'),
                    'heroDescription' => translate(config('bighouz_homepage.hero.lead')),
                    'search' => translate('Search products and categories'), 'searchPlaceholder' => translate('What are you looking for?'),
                    'searchButton' => translate('Search'), 'exploreCategories' => translate('Explore categories'), 'meetSellers' => translate('Meet our sellers'),
                    'marketplaceHighlights' => translate('Marketplace highlights'), 'fallbackTitle' => translate('One marketplace. More useful choices.'),
                    'benefits' => translate('Marketplace benefits'), 'multiSellerChoice' => translate('Multi-seller choice'),
                    'compareOffers' => translate('Compare offers in one journey'), 'fasterDiscovery' => translate('Faster discovery'),
                    'categoriesGuide' => translate('Categories and search that guide'), 'enquiryReady' => translate('Enquiry-ready'),
                    'askBeforeCommit' => translate('Ask before you commit'), 'supportNeeded' => translate('Support when needed'),
                    'clearHelp' => translate('Clear help throughout the journey'), 'startBroad' => translate('Start broad'),
                    'featuredCategories' => translate('Browse featured categories'), 'categoryDescription' => translate('Move quickly into the product family that matches your need.'),
                    'viewAllCategories' => translate('View all categories'), 'limitedTime' => translate('Limited-time value'),
                    'flashSale' => translate('Flash sale'), 'flashDescription' => translate('Time-sensitive offers, presented clearly so you can decide quickly.'),
                    'seeFullSale' => translate('See the full sale'), 'curatedNow' => translate('Curated now'),
                    'featuredProducts' => translate('Featured products'), 'featuredDescription' => translate('A focused selection from across the marketplace.'),
                    'exploreProducts' => translate('Explore products'), 'worthLook' => translate('Worth a look'), 'todaysDeals' => translate("Today's deals"),
                    'popularBuyers' => translate('Popular with buyers'), 'bestSelling' => translate('Best-selling products'),
                    'goDeeper' => translate('Go deeper'), 'categoryCollections' => translate('Shop category collections'),
                    'notSure' => translate('Not sure where to begin?'), 'marketplaceHelp' => translate('Discover by category, seller or a specific search.'),
                    'journeyHelp' => translate('Use the route that fits your buying process. Browse broadly, inspect marketplace sellers, or search for an exact product need.'),
                    'searchMarketplace' => translate('Search the marketplace'), 'browseSellers' => translate('Browse sellers'),
                    'recognisable' => translate('Recognisable names'), 'brandsOnBighouz' => translate('Brands on Bighouz'),
                    'viewAllBrands' => translate('View all brands'), 'auctionProducts' => translate('Explore auctions'),
                    'viewAuction' => translate('View auction'), 'viewProduct' => translate('View product'), 'quickView' => translate('Quick view'),
                    'chooseOptions' => translate('Choose options'), 'wholesale' => translate('Wholesale'), 'startingBid' => translate('Starting bid'),
                    'wishlist' => translate('Wishlist'), 'compare' => translate('Compare'), 'working' => translate('Working'),
                    'actionFailed' => translate('Action could not be completed. Please try again.'), 'wishlistAdded' => translate('Added to wishlist'),
                    'compareAdded' => translate('Added to compare list'), 'loginForWishlist' => translate('Please log in to use your wishlist.'),
                    'customerForWishlist' => translate('Wishlist is available to customer accounts.'), 'previousSlide' => translate('Previous highlight'),
                    'nextSlide' => translate('Next highlight'), 'pauseSlides' => translate('Pause highlights'), 'playSlides' => translate('Play highlights'),
                    'close' => translate('Close'), 'loading' => translate('Loading...'), 'productImages' => translate('Product images'),
                    'showImage' => translate('Show image'), 'updatingPrice' => translate('Updating price...'), 'variantUnavailable' => translate('This option is currently unavailable.'),
                    'outOfStock' => translate('Out of stock'), 'addToCart' => translate('Add to cart'),
                    'buyNow' => translate('Buy now'), 'customerForCart' => translate('Cart is available to customer accounts.'),
                    'cartFailed' => translate('Could not update your cart.'), 'addedToCart' => translate('Added to cart.'), 'quickViewUnavailable' => translate('Product details could not be loaded.'),
                    'available' => translate('Available'), 'inStock' => translate('In stock'), 'notRefundable' => translate('Not refundable'),
                    'refundable' => translate('Refundable'), 'refundInfo' => translate('Refund information'), 'reviews' => translate('Reviews'),
                    'recentReviews' => translate('Recent reviews'), 'rating' => translate('Rating'), 'seller' => translate('Seller'),
                    'brand' => translate('Brand'), 'visitSeller' => translate('Visit seller'), 'viewFullDetails' => translate('View full details'),
                    'viewPolicy' => translate('View policy'), 'quantity' => translate('Quantity'), 'share' => translate('Share'),
                    'linkCopied' => translate('Product link copied.'), 'shareFailed' => translate('Could not share this product.'),
                ],
                'heroSlides' => collect($sliderImages)->map(static fn ($slider) => [
                    'imageUrl' => $slider ? my_asset($slider->file_name) : static_asset('assets/img/placeholder-rect.jpg'),
                    'alt' => translate('Bighouz marketplace highlight'),
                ])->values(),
                'featuredCategories' => $featured_categories->take(12)->map(static fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->getTranslation('name'),
                    'href' => route('products.category', $category->slug),
                    'imageUrl' => isset($category->bannerImage->file_name) ? my_asset($category->bannerImage->file_name) : static_asset('assets/img/placeholder.jpg'),
                ])->values(),
                'flashDeal' => $flashDeal ? ['href' => route('flash-deal-details', $flashDeal->slug), 'products' => $flashProducts] : null,
                'featuredProducts' => $featuredOffers,
                'todayProducts' => $todayProducts->take(12)->map($productCard)->values(),
                'bestSellingProducts' => $bestSellingProducts->take(20)->map($productCard)->values(),
                'categoryCollections' => $categoryCollections,
                'brands' => $brandsMapped,
        ]);



    }

    public function skinExplain()
    {
        return Inertia::render('Storefront/Skin/Explain', [
            'pageTitle' => translate('Understand SKIN'),
            'skin' => config('bighouz_homepage.skin'),
        ]);
    }

    public function load_todays_deal_section()
    {
        $todays_deal_products = filter_products(Product::where('todays_deal', '1'))->orderBy('id', 'desc')->get();
        return view('frontend.' . get_setting('homepage_select') . '.partials.todays_deal', compact('todays_deal_products'));
    }

   public function load_newest_product_section(Request $request)
    {
        $page = $request->input('page', 1);
        $perPage = 12;

        // Paginate with scope and eager relationships applied
        $products = Product::isApprovedPublished()
            ->with(['stocks', 'taxes', 'categories', 'user', 'thumbnail'])
            ->paginate($perPage, ['*'], 'page', $page);


        if ($products->count() > 0) {
            return [
                'html' => view('frontend.' . get_setting('homepage_select') . '.partials.newest_products_ajax', [
                    'newest_products' => $products
                ])->render(),
                'loadmore' => $products->hasMorePages(),
                'products' => $products->count(),
            ];
        }

        return [
            'html' => view('frontend.' . get_setting('homepage_select') . '.partials.newest_products_ajax', [
                'newest_products' => []
            ])->render(),
            'loadmore' => false,
            'products' => 0,
        ];
    }



    public function load_featured_section()
    {
        return view('frontend.' . get_setting('homepage_select') . '.partials.featured_products_section');
    }

    public function load_best_selling_section()
    {
        return view('frontend.' . get_setting('homepage_select') . '.partials.best_selling_section');
    }

    public function load_auction_products_section()
    {
        if (!addon_is_activated('auction')) {
            return;
        }
        $lang = get_system_language() ? get_system_language()->code : null;
        return view('auction.frontend.' . get_setting('homepage_select') . '.auction_products_section', compact('lang'));
    }

    public function load_home_categories_section()
    {
        return view('frontend.' . get_setting('homepage_select') . '.partials.home_categories_section');
    }

    public function load_best_sellers_section()
    {
        return view('frontend.' . get_setting('homepage_select') . '.partials.best_sellers_section');
    }

    public function login()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        if (Route::currentRouteName() == 'seller.login' && get_setting('vendor_system_activation') == 1) {
            return Inertia::render('Auth/SellerLogin', $this->authLoginProps(translate('Seller Login'), translate('Login To Your Seller Account'), 'seller_login_page_image', 'Seller Account', 'seller@example.com'));
        } else if (Route::currentRouteName() == 'admin.login' && get_setting('vendor_system_activation') == 1) {
            return Inertia::render('Auth/AdminLogin', $this->authLoginProps(translate('Admin Login'), translate('Welcome to') . ' ' . env('APP_NAME'), null, null, null));
        } else if (Route::currentRouteName() == 'deliveryboy.login' && addon_is_activated('delivery_boy')) {
            return Inertia::render('Auth/Login', $this->authLoginProps(translate('Delivery Boy Login'), translate('Login to your account'), 'deliveryboy_login_page_image', 'Delivery Boy Account', 'deliveryboy@example.com'));
        }
        return Inertia::render('Auth/Login', $this->authLoginProps(translate('Login'), translate('Login to your account'), null, 'Customer Account', 'customer@example.com'));
    }

    public function registration(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        if ($request->has('referral_code') && addon_is_activated('affiliate_system')) {
            try {
                $affiliate_validation_time = AffiliateConfig::where('type', 'validation_time')->first();
                $cookie_minute = 30 * 24;
                if ($affiliate_validation_time) {
                    $cookie_minute = $affiliate_validation_time->value * 60;
                }

                Cookie::queue('referral_code', $request->referral_code, $cookie_minute);
                $referred_by_user = User::where('referral_code', $request->referral_code)->first();

                $affiliateController = new AffiliateController;
                $affiliateController->processAffiliateStats($referred_by_user->id, 1, 0, 0, 0);
            } catch (\Exception $e) {
            }
        }
        return Inertia::render('Auth/Register', $this->authRegisterProps());
    }

    public function cart_login(Request $request)
    {
        $user = null;
        if ($request->get('phone') != null) {
            $user = User::whereIn('user_type', ['customer', 'seller'])->where('phone', "+{$request['country_code']}{$request['phone']}")->first();
        } elseif ($request->get('email') != null) {
            $user = User::whereIn('user_type', ['customer', 'seller'])->where('email', $request->email)->first();
        }

        if ($user != null) {
            if (Hash::check($request->password, $user->password)) {
                if ($request->has('remember')) {
                    auth()->login($user, true);
                } else {
                    auth()->login($user, false);
                }
            } else {
                flash(translate('Invalid email or password!'))->warning();
            }
        } else {
            flash(translate('Invalid email or password!'))->warning();
        }
        return back();
    }

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        //$this->middleware('auth');
    }

    /**
     * Show the customer/seller dashboard.
     *
     * @return \Illuminate\Http\Response
     */
    public function dashboard()
    {
        if (Auth::user()->user_type == 'seller') {
            return redirect()->route('seller.dashboard');
        } elseif (Auth::user()->user_type == 'customer') {
            $users_cart = Cart::where('user_id', auth()->user()->id)->first();
            if ($users_cart) {
                flash(translate('You had placed your items in the shopping cart. Try to order before the product quantity runs out.'))->warning();
            }
            $welcomeCoupon = null;
            if (function_exists('ifUserHasWelcomeCouponAndNotUsed') && ($coupon = ifUserHasWelcomeCouponAndNotUsed())) {
                $discount = $coupon->discount_type === 'amount'
                    ? (function_exists('single_price') ? single_price($coupon->discount) : '$' . $coupon->discount)
                    : $coupon->discount . '%';
                $welcomeCoupon = [
                    'code' => $coupon->coupon_code,
                    'discount' => $discount,
                    'discountType' => $coupon->discount_type,
                    'validationDays' => $coupon->validation_days,
                ];
            }

            $user = Auth::user();
            $recentOrders = Order::where('user_id', $user->id)
                ->latest()
                ->take(5)
                ->get()
                ->map(static fn (Order $order): array => [
                    'id' => $order->id,
                    'code' => $order->code,
                    'date' => optional($order->created_at)->format('F j, Y'),
                    'grandTotal' => function_exists('single_price') ? single_price($order->grand_total) : '$' . number_format($order->grand_total, 2),
                    'deliveryStatus' => $order->delivery_status,
                    'paymentStatus' => $order->payment_status,
                    'showUrl' => route('purchase_history.details', encrypt($order->id)),
                ])->values()->all();

            $totalOrders = class_exists(\App\Models\CombinedOrder::class) ? \App\Models\CombinedOrder::where('user_id', $user->id)->count() : 0;
            $pendingOrders = class_exists(\App\Models\CombinedOrder::class) ? \App\Models\CombinedOrder::where('user_id', $user->id)->where('status', 'pending')->count() : 0;
            $deliveredOrders = class_exists(\App\Models\CombinedOrder::class) ? \App\Models\CombinedOrder::where('user_id', $user->id)->where('status', 'delivered')->count() : 0;
            $walletSpending = class_exists(\App\Models\WalletTransaction::class) ? (float) \App\Models\WalletTransaction::where('user_id', $user->id)->where('source', 'order_checkout')->sum('amount') : 0.0;
            $totalDeposit = class_exists(\App\Models\CustomerWalletDepositRequest::class) ? (float) \App\Models\CustomerWalletDepositRequest::where('user_id', $user->id)->where('status', 'approved')->sum('amount') : 0.0;

            return Inertia::render('Customer/Dashboard/Index', [
                'pageTitle' => translate('Customer Dashboard'),
                'user' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar' => $user->avatar_original && function_exists('uploaded_asset') ? uploaded_asset($user->avatar_original) : null,
                ],
                'welcomeCoupon' => $welcomeCoupon,
                'stats' => [
                    'balance' => function_exists('single_price') ? single_price($user->balance ?? 0) : '$' . number_format($user->balance ?? 0, 2),
                    'rawBalance' => (float) ($user->balance ?? 0),
                    'totalOrders' => $totalOrders,
                    'pendingOrders' => $pendingOrders,
                    'deliveredOrders' => $deliveredOrders,
                    'formattedWalletSpending' => function_exists('single_price') ? single_price($walletSpending) : '$' . number_format($walletSpending, 2),
                    'formattedTotalDeposit' => function_exists('single_price') ? single_price($totalDeposit) : '$' . number_format($totalDeposit, 2),
                    'cartCount' => Cart::where('user_id', $user->id)->count(),
                    'wishlistCount' => $user->wishlists ? $user->wishlists->count() : 0,
                    'clubPoints' => function_exists('addon_is_activated') && addon_is_activated('club_point') && function_exists('get_user_total_club_point') ? get_user_total_club_point() : 0,
                ],
                'recentOrders' => $recentOrders,
                'routes' => [
                    'orders' => route('purchase_history.index'),
                    'wallet' => route('wallet.index'),
                    'wishlist' => route('wishlists.index'),
                    'profile' => route('profile'),
                    'support' => route('support_ticket.index'),
                    'addresses' => route('customer_addresses.index'),
                ],
                'labels' => $this->customerDashboardLabels(),
            ]);
        } elseif (Auth::user()->user_type == 'delivery_boy') {
            $user = Auth::user();
            $deliveryBoy = DeliveryBoy::where('user_id', $user->id)->first();
            $assignedQuery = Order::query()->where('assign_delivery_boy', $user->id);

            $stats = [
                'completedDeliveries' => (clone $assignedQuery)->where('delivery_status', 'delivered')->count(),
                'pendingDeliveries' => (clone $assignedQuery)->where('delivery_status', '!=', 'delivered')->where('delivery_status', '!=', 'cancelled')->where('cancel_request', '0')->count(),
                'onTheWayDeliveries' => (clone $assignedQuery)->where('delivery_status', 'on_the_way')->where('cancel_request', '0')->count(),
                'pickedUpDeliveries' => (clone $assignedQuery)->where('delivery_status', 'picked_up')->where('cancel_request', '0')->count(),
                'cancelledDeliveries' => (clone $assignedQuery)->where('delivery_status', 'cancelled')->count(),
                'totalEarnings' => (float) ($deliveryBoy->total_earning ?? 0),
                'totalEarningsFormatted' => function_exists('format_price') ? format_price($deliveryBoy->total_earning ?? 0) : '$' . number_format((float) ($deliveryBoy->total_earning ?? 0), 2),
                'totalCollections' => (float) ($deliveryBoy->total_collection ?? 0),
                'totalCollectionsFormatted' => function_exists('format_price') ? format_price($deliveryBoy->total_collection ?? 0) : '$' . number_format((float) ($deliveryBoy->total_collection ?? 0), 2),
            ];

            $assignedDeliveries = (clone $assignedQuery)
                ->where('delivery_status', '!=', 'delivered')
                ->where('delivery_status', '!=', 'cancelled')
                ->latest()
                ->take(10)
                ->get()
                ->map(static fn ($order): array => [
                    'id' => $order->id,
                    'code' => $order->code,
                    'customer_name' => optional($order->user)->name ?? (json_decode($order->shipping_address ?? '{}', true)['name'] ?? 'Customer'),
                    'customer_phone' => optional($order->user)->phone ?? (json_decode($order->shipping_address ?? '{}', true)['phone'] ?? 'N/A'),
                    'shipping_address' => json_decode($order->shipping_address ?? '{}', true)['address'] ?? ($order->shipping_address ?? 'N/A'),
                    'payment_type' => ucfirst(str_replace('_', ' ', $order->payment_type ?? 'cod')),
                    'payment_status' => $order->payment_status ?? 'unpaid',
                    'delivery_status' => $order->delivery_status ?? 'pending',
                    'grand_total' => function_exists('format_price') ? format_price($order->grand_total) : '$' . number_format((float) $order->grand_total, 2),
                    'date' => optional($order->created_at)->format('d M Y') ?? date('d M Y'),
                    'view_url' => Route::has('delivery-boy.order-detail') ? route('delivery-boy.order-detail', $order->id) : null,
                ])->values()->all();

            return Inertia::render('Delivery/Dashboard', [
                'pageTitle' => translate('Delivery Partner Dashboard'),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ],
                'stats' => $stats,
                'assignedDeliveries' => $assignedDeliveries,
                'routes' => [
                    'dashboard' => Route::has('dashboard') ? route('dashboard') : '/dashboard',
                    'assignedDeliveries' => Route::has('assigned-deliveries') ? route('assigned-deliveries') : '/assigned-deliveries',
                    'completedDeliveries' => Route::has('completed-deliveries') ? route('completed-deliveries') : '/completed-deliveries',
                    'earnings' => Route::has('total-earnings') ? route('total-earnings') : '/total-earnings',
                    'profile' => Route::has('profile') ? route('profile') : '/profile',
                    'updateStatus' => Route::has('delivery-boy.orders.update_delivery_status') ? route('delivery-boy.orders.update_delivery_status') : null,
                    'logout' => Route::has('logout') ? route('logout') : '/logout',
                ],
            ]);
        } else {
            abort(404);
        }
    }

    public function profile(Request $request)
    {
        if (Auth::user()->user_type == 'seller') {
            return redirect()->route('seller.profile.index');
        } elseif (Auth::user()->user_type == 'delivery_boy') {
            $user = Auth::user();
            $deliveryBoy = DeliveryBoy::where('user_id', $user->id)->first();

            return Inertia::render('Delivery/Profile', [
                'pageTitle' => translate('Delivery Partner Profile'),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar' => $user->avatar_original && function_exists('uploaded_asset') ? uploaded_asset($user->avatar_original) : null,
                ],
                'deliveryBoy' => [
                    'id' => optional($deliveryBoy)->id,
                    'total_collection' => function_exists('format_price') ? format_price(optional($deliveryBoy)->total_collection ?? 0) : '$' . number_format((float) (optional($deliveryBoy)->total_collection ?? 0), 2),
                    'total_earning' => function_exists('format_price') ? format_price(optional($deliveryBoy)->total_earning ?? 0) : '$' . number_format((float) (optional($deliveryBoy)->total_earning ?? 0), 2),
                    'vehicle_type' => 'Standard Carrier',
                    'vehicle_plate' => 'Active',
                    'working_area' => 'City Core',
                ],
                'routes' => [
                    'dashboard' => Route::has('dashboard') ? route('dashboard') : '/dashboard',
                    'updateProfile' => Route::has('user.profile.update') ? route('user.profile.update') : '/user/profile/update',
                    'logout' => Route::has('logout') ? route('logout') : '/logout',
                ],
            ]);
        } else {
            $user = Auth::user();
            $addresses = $user->addresses ? $user->addresses->map(static fn ($a): array => [
                'id' => $a->id,
                'type' => $a->type ?? 'Home',
                'address' => $a->address,
                'city' => optional($a->city)->name,
                'state' => optional($a->state)->name,
                'country' => optional($a->country)->name,
                'postal_code' => $a->postal_code,
                'phone' => $a->phone,
                'set_default' => (bool) $a->set_default,
            ])->values()->all() : [];

            return Inertia::render('Customer/Profile/Index', [
                'pageTitle' => translate('Manage Profile'),
                'user' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar' => $user->avatar_original && function_exists('uploaded_asset') ? uploaded_asset($user->avatar_original) : null,
                    'address' => $user->address,
                    'country' => $user->country,
                    'city' => $user->city,
                    'postal_code' => $user->postal_code,
                ],
                'addresses' => $addresses,
                'routes' => [
                    'updateProfile' => route('user.profile.update'),
                    'addresses' => route('customer_addresses.index'),
                    'dashboard' => route('dashboard'),
                ],
                'labels' => $this->customerProfileLabels(),
            ]);
        }
    }

    public function userProfileUpdate(Request $request)
    {
        if (env('DEMO_MODE') == 'On') {
            flash(translate('Sorry! the action is not permitted in demo '))->error();
            return back();
        }

        $user = Auth::user();
        $user->name = $request->name;
        $user->address = $request->address;
        $user->country = $request->country;
        $user->city = $request->city;
        $user->postal_code = $request->postal_code;
        $user->phone = $request->phone;

        if ($request->new_password != null && ($request->new_password == $request->confirm_password)) {
            $user->password = Hash::make($request->new_password);
        }

        $user->avatar_original = $request->photo;
        $user->save();

        flash(translate('Your Profile has been updated successfully!'))->success();
        return back();
    }

    private function customerDashboardLabels(): array
    {
        $keys = [
            'customerWorkspace' => 'CUSTOMER ACCOUNT / DASHBOARD',
            'welcomeBack' => 'Welcome back',
            'dashboardOverview' => 'Overview of your orders, wallet balance, and account activities.',
            'editProfile' => 'Edit Profile',
            'viewOrders' => 'View Orders',
            'welcomeCoupon' => 'Welcome Coupon',
            'discountNotice' => 'discount on your purchase within',
            'daysOfRegistration' => 'days of registration',
            'copyCode' => 'Copy coupon code',
            'walletBalance' => 'Wallet Balance',
            'walletSpending' => 'Total Wallet Spending',
            'totalOrders' => 'Total Orders',
            'pending' => 'Pending',
            'delivered' => 'Delivered',
            'totalDeposits' => 'Total Deposit',
            'depositHelp' => 'Approved manual deposits',
            'savedItems' => 'Saved Items',
            'inWishlist' => 'in Wishlist',
            'inCart' => 'items in Cart',
            'orderHistory' => 'Order History',
            'myWallet' => 'My Wallet',
            'myWishlist' => 'My Wishlist',
            'supportTickets' => 'Support Tickets',
            'manageAddresses' => 'Addresses',
            'accountSettings' => 'Profile Settings',
            'recentOrders' => 'Recent Orders',
            'viewAllOrders' => 'View All',
            'orderCode' => 'Order Code',
            'date' => 'Date',
            'amount' => 'Amount',
            'deliveryStatus' => 'Delivery Status',
            'paymentStatus' => 'Payment Status',
            'options' => 'Options',
            'details' => 'Details',
            'noRecentOrders' => 'No recent orders found.',
        ];
        return array_map(static fn (string $val): string => translate($val), $keys);
    }

    private function customerProfileLabels(): array
    {
        $keys = [
            'customerWorkspace' => 'CUSTOMER ACCOUNT / PROFILE',
            'manageProfile' => 'Manage Profile',
            'backToDashboard' => 'Back to Dashboard',
            'basicInfo' => 'Basic Info',
            'yourName' => 'Your Name',
            'yourPhone' => 'Your Phone',
            'emailAddress' => 'Email Address',
            'changePassword' => 'Change Password',
            'newPassword' => 'New Password',
            'confirmPassword' => 'Confirm Password',
            'saveChanges' => 'Update Profile',
            'savedAddresses' => 'Saved Addresses',
            'manageDeliveryAddresses' => 'Your default and secondary shipping destinations.',
            'manageAddresses' => 'Manage Addresses',
            'default' => 'Default',
            'noAddressesFound' => 'No delivery addresses saved yet.',
            'addAddress' => 'Add Address',
            'passwordMismatch' => 'New password and confirm password do not match.',
            'updateSuccess' => 'Your profile has been updated successfully.',
            'updateError' => 'Failed to update profile. Please check the form.',
        ];
        return array_map(static fn (string $val): string => translate($val), $keys);
    }

    public function flash_deal_details($slug)
    {
        $today = strtotime(date('Y-m-d H:i:s'));
        $flash_deal = FlashDeal::where('slug', $slug)
            ->where('start_date', "<=", $today)
            ->where('end_date', ">", $today)
            ->first();
        if ($flash_deal != null)
            return Inertia::render('Storefront/FlashDeals/Details', [
                'pageTitle' => $flash_deal->getTranslation('title'),
                'deal' => [
                    'title' => $flash_deal->getTranslation('title'),
                    'slug' => $flash_deal->slug,
                    'banner' => $flash_deal->banner ? uploaded_asset($flash_deal->banner) : static_asset('assets/img/placeholder-rect.jpg'),
                    'endDate' => date('Y/m/d H:i:s', $flash_deal->end_date),
                    'active' => $flash_deal->status == 1 && strtotime(date('Y-m-d H:i:s')) <= $flash_deal->end_date,
                    'products' => $flash_deal->flash_deal_products->map(static function ($fdp) {
                        $product = get_single_product($fdp->product_id);
                        if (! $product || $product->published == 0) {
                            return null;
                        }
                        return self::storefrontProductCard($product);
                    })->filter()->values(),
                ],
                'labels' => [
                    'expired' => translate('This offer has been expired.'),
                    'viewProduct' => translate('View product'),
                    'viewAuction' => translate('View auction'),
                ],
            ]);
        else {
            abort(404);
        }
    }

    public function trackOrder(Request $request)
    {
        $order = null;
        if ($request->has('order_code')) {
            $order = Order::where('code', $request->order_code)->first();
        }
        $shipping = $order ? json_decode($order->shipping_address) : null;
        $history = collect();
        if ($order) {
            $history = DeliveryHistory::query()->where('order_id', $order->id)->orderBy('id')->get();
        }
        $status = $order ? DeliveryStatus::tryFromLoose((string) $order->delivery_status) : null;
        return Inertia::render('Storefront/TrackOrder', [
            'pageTitle' => translate('Track Order'),
            'order' => $order ? [
                'code' => $order->code,
                'customerName' => $shipping->name ?? null,
                'customerEmail' => $order->user_id != null ? ($order->user->email ?? null) : null,
                'shippingAddress' => trim(($shipping->address ?? '') . ', ' . ($shipping->city ?? '') . ', ' . ($shipping->country ?? ''), ', '),
                'date' => date('d-m-Y H:i A', $order->date),
                'totalAmount' => single_price($order->orderDetails->sum('price') + $order->orderDetails->sum('tax')),
                'paymentType' => translate(ucfirst(str_replace('_', ' ', $order->payment_type))),
                'deliveryStatus' => $status
                    ? translate($status->label())
                    : translate(ucfirst(str_replace('_', ' ', (string) $order->delivery_status))),
                'trackingCode' => $order->tracking_code,
                'history' => $history->isEmpty() ? [] : $history->map(static function ($row): array {
                    $rowStatus = DeliveryStatus::tryFromLoose((string) $row->delivery_status);
                    return [
                        'status' => $rowStatus
                            ? translate($rowStatus->label())
                            : translate(ucfirst(str_replace('_', ' ', (string) $row->delivery_status))),
                        'createdAt' => optional($row->created_at)->format('d-m-Y H:i A'),
                    ];
                })->values(),
                'items' => $order->orderDetails->filter(fn ($d) => $d->product != null)->map(static fn ($d) => [
                    'productName' => $d->product->getTranslation('name'),
                    'variation' => $d->variation,
                    'quantity' => $d->quantity,
                    'shippedBy' => $d->product->user->name ?? null,
                ])->values(),
            ] : null,
            'routes' => ['track' => route('orders.track')],
            'labels' => [
                'home' => translate('Home'),
                'checkStatus' => translate('Check Your Order Status'),
                'orderCode' => translate('Order Code'),
                'track' => translate('Track Order'),
                'orderSummary' => translate('Order Summary'),
                'customer' => translate('Customer'),
                'email' => translate('Email or Username'),
                'shippingAddress' => translate('Shipping address'),
                'orderDate' => translate('Order date'),
                'totalOrderAmount' => translate('Total order amount'),
                'shippingMethod' => translate('Shipping method'),
                'flatShippingRate' => translate('Flat shipping rate'),
                'paymentMethod' => translate('Payment method'),
                'deliveryStatus' => translate('Delivery Status'),
                'trackingCode' => translate('Tracking code'),
                'deliveryHistory' => translate('Delivery history'),
                'productName' => translate('Product Name'),
                'quantity' => translate('Quantity'),
                'shippedBy' => translate('Shipped By'),
            ],
        ]);
    }

    public function product(Request $request, $slug = false, $skin = false)
    {
        $detailedProduct = Product::with(['reviews.user', 'brand', 'stocks', 'user.shop'])
            ->where('auction_product', 0)
            ->where('slug', $slug)
            ->where('approved', 1)
            ->where('published', 1)
            ->firstOrFail();

        $seller_map = null;
        if (!empty($skin)) {
            $seller_map = ProductSellerMap::resolveByCartSkin($skin);
            if (!$seller_map || (int) $seller_map->product_id !== (int) $detailedProduct->id) {
                abort(404);
            }
        }

        $detailpage_skin = $seller_map?->original_skin
            ?: ($detailedProduct->user ? get_product_full_skin_no($detailedProduct->user, $detailedProduct) : null);
        $product_child_seller = null;
        if ($seller_map && $seller_map->original_skin) {
            $sellerCode = explode('-', $seller_map->original_skin, 2)[0];
            $seller_serial_no = get_seller_serial_num_int($sellerCode);
            $product_child_seller = User::with('shop')->where('serial_no', $seller_serial_no)->first();
        }

        if ($detailedProduct != null && $detailedProduct->published) {
            if ((get_setting('vendor_system_activation') != 1) && $detailedProduct->added_by == 'seller') {
                abort(404);
            }

            if ($detailedProduct->added_by == 'seller' && $detailedProduct->user->banned == 1) {
                abort(404);
            }

            if (!addon_is_activated('wholesale') && $detailedProduct->wholesale_product == 1) {
                abort(404);
            }

            $reviewPageName = $request->has('review_page') ? 'review_page' : 'page';
            $queryPageName = $request->has('query_page') ? 'query_page' : 'page';
            $productQueryBase = ProductQuery::where('product_id', $detailedProduct->id);
            $total_query = (clone $productQueryBase)->count();
            $product_queries = (clone $productQueryBase)
                ->when(Auth::check(), fn ($query) => $query->where('customer_id', '!=', Auth::id()))
                ->with('user')
                ->latest('id')
                ->paginate(3, ['*'], $queryPageName);
            $ownProductQueries = Auth::check()
                ? (clone $productQueryBase)->where('customer_id', Auth::id())->with('user')->latest('id')->get()
                : collect();
            $reviews = $detailedProduct->reviews()->where('status', 1)->with('user')->orderBy('created_at', 'desc')->paginate(3, ['*'], $reviewPageName);
            $reviewItems = $reviews->getCollection()->map(static function ($review): array {
                $reviewerImage = $review->type === 'real'
                    ? ($review->user?->avatar_original ? uploaded_asset($review->user->avatar_original) : static_asset('assets/img/placeholder.jpg'))
                    : ($review->custom_reviewer_image ? uploaded_asset($review->custom_reviewer_image) : static_asset('assets/img/placeholder.jpg'));
                $orderDetail = get_order_details_by_review($review);

                return [
                    'reviewer' => $review->custom_reviewer_name ?: ($review->user?->name ?: translate('Marketplace buyer')),
                    'reviewerImage' => $reviewerImage,
                    'rating' => (int) $review->rating,
                    'comment' => html_entity_decode(strip_tags((string) $review->comment), ENT_QUOTES, 'UTF-8'),
                    'date' => optional($review->created_at)->format('M j, Y'),
                    'photos' => collect(explode(',', (string) $review->photos))->filter()->map(static fn ($photo) => uploaded_asset($photo))->values(),
                    'variation' => $orderDetail?->variation,
                ];
            })->values();

            // Pagination using Ajax
            if (request()->ajax()) {
                if ($request->type == 'query') {
                    if ($request->header('X-Bighouz-Structured') === '1') {
                        return response()->json([
                            'items' => $product_queries->getCollection()->map(fn ($query) => [
                                'question' => strip_tags((string) $query->question),
                                'answer' => strip_tags((string) ($query->reply ?: translate('Seller did not respond yet'))),
                                'asker' => $query->user?->name ?: translate('Marketplace buyer'),
                                'seller' => $detailedProduct->user?->name ?: translate('Seller'),
                                'date' => optional($query->created_at)->format('d-m-Y H:i'),
                            ])->values(),
                            'pagination' => ['currentPage' => $product_queries->currentPage(), 'lastPage' => $product_queries->lastPage(), 'total' => $total_query],
                        ]);
                    }
                    return Response::json(View::make('frontend.partials.product_query_pagination', array('product_queries' => $product_queries))->render());
                }
                if ($request->type == 'review') {
                    if ($request->header('X-Bighouz-Structured') === '1') {
                        return response()->json([
                            'items' => $reviewItems,
                            'pagination' => ['currentPage' => $reviews->currentPage(), 'lastPage' => $reviews->lastPage(), 'total' => $reviews->total()],
                        ]);
                    }
                    return Response::json(View::make('frontend.product_details.reviews', array('reviews' => $reviews))->render());
                }
            }

            if ($request->has('product_referral_code') && addon_is_activated('affiliate_system')) {
                $affiliate_validation_time = AffiliateConfig::where('type', 'validation_time')->first();
                $cookie_minute = 30 * 24;
                if ($affiliate_validation_time) {
                    $cookie_minute = $affiliate_validation_time->value * 60;
                }
                Cookie::queue('product_referral_code', $request->product_referral_code, $cookie_minute);
                Cookie::queue('referred_product_id', $detailedProduct->id, $cookie_minute);

                $referred_by_user = User::where('referral_code', $request->product_referral_code)->first();

                $affiliateController = new AffiliateController;
                $affiliateController->processAffiliateStats($referred_by_user->id, 1, 0, 0, 0);
            }

            if(get_setting('last_viewed_product_activation') == 1 && Auth::check() && auth()->user()->user_type == 'customer'){
                lastViewedProducts($detailedProduct->id, auth()->user()->id);
            }

            $photos = collect(explode(',', (string) $detailedProduct->photos))
                ->filter()
                ->map(static fn ($photo) => uploaded_asset($photo))
                ->values();
            $sellerShop = $product_child_seller?->shop
                ?: ($detailedProduct->added_by === 'seller' && get_setting('vendor_system_activation') == 1 ? $detailedProduct->user?->shop : null);
            $description = html_entity_decode(strip_tags((string) $detailedProduct->description), ENT_QUOTES, 'UTF-8');
            $shortDescription = html_entity_decode(strip_tags((string) $detailedProduct->short_description), ENT_QUOTES, 'UTF-8');
            $specifications = $detailedProduct->specifications;
            if (is_string($specifications)) {
                $specifications = json_decode($specifications, true) ?: [$specifications];
            }
            $specifications = collect($specifications ?: [])->map(static function ($spec, $key) {
                $label = is_numeric($key) ? (string) ($key + 1) : (string) $key;
                return is_array($spec)
                    ? ['label' => (string) ($spec['name'] ?? $spec['label'] ?? $label), 'value' => (string) ($spec['value'] ?? '')]
                    : ['label' => $label, 'value' => (string) $spec];
            })->values();
            $metaTitle = $detailedProduct->meta_title ?: $detailedProduct->getTranslation('name');
            $metaDescription = $detailedProduct->meta_description ?: $shortDescription;
            $hasValidSkin = $seller_map !== null;
            $offerType = $hasValidSkin ? 'b2c' : 'b2b_inquiry';
            $displayPrice = null;
            $displayBase = null;
            $displayDiscount = 0;
            if ($hasValidSkin) {
                $displayPrice = html_entity_decode(strip_tags((string) home_discounted_base_price($detailedProduct)), ENT_QUOTES, 'UTF-8');
                $displayBase = html_entity_decode(strip_tags((string) home_base_price($detailedProduct)), ENT_QUOTES, 'UTF-8');
                $displayDiscount = (int) discount_in_percentage($detailedProduct);
                $mapUnit = $seller_map->customerUnitPriceRupees();
                if ($mapUnit !== null) {
                    $displayPrice = html_entity_decode(strip_tags((string) single_price($mapUnit)), ENT_QUOTES, 'UTF-8');
                    $displayBase = $displayPrice;
                    $displayDiscount = 0;
                }
            }
            $canonicalProductUrl = $seller_map && $seller_map->encrypted_hash
                ? route('product.skin_url', [$detailedProduct->slug, $seller_map->encrypted_hash])
                : route('product', $detailedProduct->slug);
            $safeExternalUrl = $detailedProduct->external_link && (($detailedProduct->added_by !== 'seller') || get_setting('product_external_link_for_seller') == 1)
                && in_array(strtolower((string) parse_url($detailedProduct->external_link, PHP_URL_SCHEME)), ['http', 'https'], true)
                ? $detailedProduct->external_link : null;
            $videoScheme = strtolower((string) parse_url((string) $detailedProduct->video_link, PHP_URL_SCHEME));
            $authUser = $request->user();
            $canReview = false;
            $existingReview = null;
            if ($authUser?->user_type === 'customer') {
                $canReview = OrderDetail::where('product_id', $detailedProduct->id)
                    ->where('delivery_status', 'delivered')
                    ->whereHas('order', fn ($query) => $query->where('user_id', $authUser->id))
                    ->exists();
                $existingReview = $detailedProduct->reviews()->where('user_id', $authUser->id)->first();
            }
            $sellerActions = null;
            if ($authUser?->user_type === 'seller') {
                $sellerActions = [
                    'canImport' => $authUser->seller_type !== 'brand_partner',
                    'canGenerateSkin' => $detailedProduct->stocks->contains(static fn ($stock) => !empty($stock->sku)),
                    'alreadyImported' => ProductSellerMap::where('product_id', $detailedProduct->id)->where('seller_id', $authUser->id)->where('imported', 1)->exists(),
                    'canAddListing' => $authUser->seller_type !== 'store_partner',
                ];
            }
            $topSellingProducts = get_best_selling_products(6, $detailedProduct->user_id);
            $homepageTheme = get_setting('homepage_select');
            $topSellingMaps = collect();
            if ($homepageTheme === 'megamart' && $topSellingProducts->isNotEmpty()) {
                $topSellingMaps = ProductSellerMap::whereIn('product_id', $topSellingProducts->pluck('id'))
                    ->get(['product_id', 'seller_id', 'source_seller_id', 'encrypted_hash'])
                    ->keyBy(static fn (ProductSellerMap $map) => $map->product_id . ':' . $map->seller_id . ':' . $map->source_seller_id);
            }
            $topSellingItems = $topSellingProducts->map(static function (Product $item) use ($homepageTheme, $topSellingMaps): array {
                $href = $item->auction_product == 1
                    ? route('auction-product', $item->slug)
                    : route('product', $item->slug);
                $mapKey = $item->id . ':' . $item->user_id . ':' . $item->user_id;
                if ($homepageTheme === 'megamart' && $topSellingMaps->has($mapKey) && !empty($topSellingMaps[$mapKey]->encrypted_hash)) {
                    $href = url('/product/' . $item->slug . '/' . $topSellingMaps[$mapKey]->encrypted_hash);
                }

                return [
                    'id' => $item->id,
                    'name' => $item->getTranslation('name'),
                    'href' => $href,
                    'imageUrl' => get_image($item->thumbnail),
                    'isAuction' => (bool) $item->auction_product,
                    'canCart' => show_global_cart(),
                    'isWholesale' => (bool) $item->wholesale_product,
                    'discountPercent' => (int) discount_in_percentage($item),
                    'basePrice' => $item->auction_product == 1 ? null : html_entity_decode(strip_tags((string) home_base_price($item)), ENT_QUOTES, 'UTF-8'),
                    'price' => $item->auction_product == 1
                        ? html_entity_decode(strip_tags((string) single_price($item->starting_bid)), ENT_QUOTES, 'UTF-8')
                        : html_entity_decode(strip_tags((string) home_discounted_base_price($item)), ENT_QUOTES, 'UTF-8'),
                ];
            })->values();

            return Inertia::render('Catalog/Product/Show', [
                'pageTitle' => $metaTitle,
                'pageDescription' => $metaDescription,
                'product' => [
                    'id' => $detailedProduct->id,
                    'name' => $detailedProduct->getTranslation('name'),
                    'slug' => $detailedProduct->slug,
                    'unit' => $detailedProduct->getTranslation('unit'),
                    'photos' => $photos,
                    'imageUrl' => get_image($detailedProduct->thumbnail),
                    'price' => $displayPrice,
                    'basePrice' => $displayBase,
                    'discountPercent' => $displayDiscount,
                    'offerType' => $offerType,
                    'cartSkin' => $seller_map?->original_skin,
                    'storeOffer' => (bool) $seller_map,
                    'skinQrUrl' => ($seller_map && $seller_map->encrypted_hash)
                        ? route('product.skin.qr', [$detailedProduct->slug, $seller_map->encrypted_hash])
                        : null,
                    'description' => $description,
                    'shortDescription' => $shortDescription,
                    'specifications' => $specifications,
                    'videoUrl' => in_array($videoScheme, ['http', 'https'], true) ? $detailedProduct->video_link : null,
                    'rating' => (float) $detailedProduct->rating,
                    'reviewCount' => (int) $detailedProduct->reviews->where('status', 1)->count(),
                    'reviews' => $reviewItems,
                    'reviewPagination' => [
                        'currentPage' => $reviews->currentPage(),
                        'lastPage' => $reviews->lastPage(),
                        'total' => $reviews->total(),
                    ],
                    'queryEnabled' => get_setting('product_query_activation') == 1,
                    'queries' => $product_queries->getCollection()->map(fn ($query) => [
                        'question' => strip_tags((string) $query->question),
                        'answer' => strip_tags((string) ($query->reply ?: translate('Seller did not respond yet'))),
                        'asker' => $query->user?->name ?: translate('Marketplace buyer'),
                        'seller' => $detailedProduct->user?->name ?: translate('Seller'),
                        'date' => optional($query->created_at)->format('d-m-Y H:i'),
                    ])->values(),
                    'queryPagination' => ['currentPage' => $product_queries->currentPage(), 'lastPage' => $product_queries->lastPage(), 'total' => $total_query],
                    'ownQueries' => $ownProductQueries->map(fn ($query) => [
                        'question' => strip_tags((string) $query->question),
                        'answer' => strip_tags((string) ($query->reply ?: translate('Seller did not respond yet'))),
                        'date' => optional($query->created_at)->format('d-m-Y H:i'),
                    ])->values(),
                    'canReview' => $canReview,
                    'hasReviewed' => (bool) $existingReview,
                    'existingReview' => $existingReview ? [
                        'rating' => (int) $existingReview->rating,
                        'comment' => $existingReview->comment,
                        'status' => (int) $existingReview->status,
                    ] : null,
                    'seller' => $sellerShop ? ['name' => $sellerShop->name, 'href' => route('shop.visit', $sellerShop->slug)] : null,
                    'brand' => $detailedProduct->brand ? ['name' => $detailedProduct->brand->getTranslation('name'), 'href' => route('products.brand', $detailedProduct->brand->slug)] : null,
                    'stock' => (int) $detailedProduct->stocks->sum('qty'),
                    'stockVisibility' => $detailedProduct->stock_visibility_state,
                    'digital' => (bool) $detailedProduct->digital,
                    'productSkin' => $detailpage_skin,
                    'externalUrl' => $safeExternalUrl,
                    'externalLabel' => $detailedProduct->external_link_btn ? translate($detailedProduct->external_link_btn) : null,
                    'refundable' => addon_is_activated('refund_request') ? (bool) $detailedProduct->refundable : null,
                    'refundNote' => addon_is_activated('refund_request') && $detailedProduct->refundable && $detailedProduct->refundNote
                        ? html_entity_decode(strip_tags((string) $detailedProduct->refundNote->getTranslation('description')), ENT_QUOTES, 'UTF-8') : null,
                ],
                'meta' => [
                    'title' => $metaTitle,
                    'description' => $metaDescription,
                    'keywords' => $detailedProduct->tags,
                    'image' => uploaded_asset($detailedProduct->meta_img),
                    'url' => $canonicalProductUrl,
                ],
                'labels' => [
                    'home' => translate('Home'), 'description' => translate('Description'), 'specifications' => translate('Specifications'),
                    'reviews' => translate('Reviews'), 'video' => translate('Video'), 'soldBy' => translate('Sold by'),
                    'brand' => translate('Brand'), 'availability' => translate('Availability'), 'inStock' => translate('In stock'),
                    'outOfStock' => translate('Out of stock'), 'quantity' => translate('Available quantity'), 'chooseOptions' => translate('Choose options and add to cart'),
                    'externalAction' => translate('Visit seller offer'), 'share' => translate('Share'), 'linkCopied' => translate('Product link copied'),
                    'shareFailed' => translate('Could not share this product'), 'shareUnavailable' => translate('Share is not available'),
                    'noReviews' => translate('There are no approved reviews for this product yet.'), 'recentReviews' => translate('Latest approved reviews'),
                    'technicalDetails' => translate('Product information'), 'imageGallery' => translate('Product images'),
                    'writeReview' => translate('Write a product review'), 'yourRating' => translate('Your rating'),
                    'yourReview' => translate('Your review'), 'reviewPhotos' => translate('Review images'), 'reviewPhotoHelp' => translate('Add up to five JPG, PNG, or WebP images (max 4 MB each).'),
                    'submitReview' => translate('Submit review'), 'reviewPending' => translate('Your review is awaiting moderation.'),
                    'reviewSubmitted' => translate('Your review has been submitted.'), 'reviewAlreadySubmitted' => translate('You have already reviewed this product.'),
                    'reviewPurchaseRequired' => translate('A delivered order is required to review this product.'),
                    'reviewLoadFailed' => translate('Could not load reviews.'), 'loginToReview' => translate('Log in to write a review.'),
                    'variation' => translate('Variation:'),
                    'submitting' => translate('Submitting...'), 'loading' => translate('Loading...'), 'sellerPending' => translate('Seller did not respond yet'),
                    'queries' => translate('Questions to the seller'), 'askQuestion' => translate('Ask the seller a question'),
                    'questionPlaceholder' => translate('Write your question here...'), 'submitQuestion' => translate('Submit question'),
                    'questionSubmitted' => translate('Your question has been sent to the seller.'), 'myQuestions' => translate('My questions'),
                    'otherQuestions' => translate('Other questions'), 'noQuestions' => translate('No questions have been asked yet.'), 'questionPages' => translate('Question pages'),
                    'queryLogin' => translate('Log in or register to ask the seller.'), 'previous' => translate('Previous'), 'next' => translate('Next'),
                    'importProduct' => translate('Import product'), 'alreadyImported' => translate('Already imported'),
                    'upstreamPrice' => translate('Upstream merchandise price'), 'storePrice' => translate('Store merchandise price'),
                    'priceInvalid' => translate('Enter upstream and store prices in rupees, with up to 2 decimals.'),
                    'newListing' => translate('New listing'), 'importFailed' => translate('Product could not be imported.'), 'listingFailed' => translate('Product could not be added.'),
                    'importUnavailable' => translate('This offer is missing a seller SKU.'),
                    'listingAdded' => translate('Product added to your listing cart.'), 'questionLoadFailed' => translate('Could not load questions.'),
                    'quickView' => translate('Quick view'), 'viewProduct' => translate('View product'),
                    'viewAuction' => translate('View auction'), 'wholesale' => translate('Wholesale'),
                    'startingBid' => translate('Starting bid'),
                    'wishlist' => translate('Wishlist'), 'compare' => translate('Compare'), 'working' => translate('Working'),
                    'actionFailed' => translate('Action could not be completed. Please try again.'),
                    'wishlistAdded' => translate('Added to wishlist'), 'compareAdded' => translate('Added to compare list'),
                    'loginForWishlist' => translate('Please log in to use your wishlist.'),
                    'customerForWishlist' => translate('Wishlist is available to customer accounts.'),
                    'topSellingProducts' => translate('Top Selling Products'),
                    'recommendationEyebrow' => translate('More from this seller'),
                    'sendInquiry' => translate('Send B2B inquiry'),
                    'b2bInquiryHint' => translate('This catalog listing is inquiry-only until you open a store SKIN link.'),
                    'inquiryQuantity' => translate('Quantity'),
                    'inquiryContact' => translate('Contact'),
                    'inquiryRequiredDate' => translate('Required date'),
                    'downloadSkinQr' => translate('Download SKIN QR'),
                ],
                'sellerActions' => $sellerActions,
                'topSellingProducts' => $topSellingItems,
            ]);
        }
        abort(404);
    }

    public function shop($slug)
    {
        $shop = Shop::with('user')->where('slug', $slug)->first();
        if (!$shop || !$shop->user || $shop->user->banned == 1) {
            abort(404);
        }

        $productCard = static function (Product $product, ?ProductSellerMap $sellerMap = null): array {
            $href = $sellerMap && $sellerMap->encrypted_hash
                ? url('/product/' . $product->slug . '/' . $sellerMap->encrypted_hash)
                : route('product', $product->slug);

            return [
                'id' => $product->id,
                'name' => $product->getTranslation('name'),
                'href' => $href,
                'imageUrl' => get_image($product->thumbnail),
                'isAuction' => (bool) $product->auction_product,
                'canCart' => show_global_cart(),
                'isWholesale' => (bool) $product->wholesale_product,
                'discountPercent' => (int) discount_in_percentage($product),
                'basePrice' => $product->auction_product == 1 ? null : html_entity_decode(strip_tags((string) home_base_price($product)), ENT_QUOTES, 'UTF-8'),
                'price' => $product->auction_product == 1
                    ? html_entity_decode(strip_tags((string) single_price($product->starting_bid)), ENT_QUOTES, 'UTF-8')
                    : html_entity_decode(strip_tags((string) home_discounted_base_price($product)), ENT_QUOTES, 'UTF-8'),
                'unitPrice' => (float) $product->unit_price,
                'categoryId' => (int) $product->category_id,
                'brandId' => $product->brand_id ? (int) $product->brand_id : null,
                'createdAt' => $product->created_at ? $product->created_at->toIso8601String() : null,
                'rating' => is_numeric($product->rating) ? (float) $product->rating : null,
            ];
        };

        $followedShopIds = Auth::check() ? array_map('intval', get_followed_sellers()) : [];
        $socialLinks = collect([
            ['name' => 'Facebook', 'href' => $shop->facebook],
            ['name' => 'Instagram', 'href' => $shop->instagram],
            ['name' => 'Google', 'href' => $shop->google],
            ['name' => 'Twitter', 'href' => $shop->twitter],
            ['name' => 'YouTube', 'href' => $shop->youtube],
        ])->filter(static function (array $link): bool {
            $scheme = strtolower((string) parse_url((string) $link['href'], PHP_URL_SCHEME));
            return in_array($scheme, ['https', 'http'], true);
        })->values();

        $mapBanners = static function ($imageSetting, $linkSetting): array {
            $images = get_slider_images(json_decode((string) $imageSetting, true) ?: []);
            $links = json_decode((string) $linkSetting, true) ?: [];
            return collect($images)->map(static function ($image, $index) use ($links): array {
                $href = is_array($links) ? ($links[$index] ?? null) : null;
                $scheme = strtolower((string) parse_url((string) $href, PHP_URL_SCHEME));
                $safeHref = (is_string($href) && str_starts_with($href, '/') && !str_starts_with($href, '//'))
                    || in_array($scheme, ['https', 'http'], true) ? $href : null;
                return [
                    'imageUrl' => $image ? my_asset($image->file_name) : static_asset('assets/img/placeholder.jpg'),
                    'href' => $safeHref,
                    'alt' => translate('Store promotion'),
                ];
            })->values()->all();
        };

        $sellerProducts = ProductSellerMap::where('seller_id', $shop->user->id)->get()->keyBy('product_id');
        $mappedProducts = Product::with(['stocks', 'taxes', 'thumbnail'])
            ->whereIn('id', $sellerProducts->keys())
            ->isApprovedPublished()
            ->get()
            ->map(static function (Product $product) use ($productCard, $sellerProducts): array {
                return $productCard($product, $sellerProducts->get($product->id));
            })->values();

        $featuredProducts = Product::with(['stocks', 'taxes', 'thumbnail'])
            ->where('user_id', $shop->user->id)
            ->where('seller_featured', 1)
            ->where('published', 1)
            ->where('approved', 1)
            ->latest()
            ->get()
            ->map(static fn (Product $product): array => $productCard($product))->values();

        $coupons = get_coupons($shop->user->id)->take(10)->map(static function (Coupon $coupon): array {
            $details = json_decode((string) $coupon->details, true) ?: [];
            $couponProducts = [];
            if ($coupon->type === 'product_base') {
                $ids = collect($details)->pluck('product_id')->filter()->values()->all();
                $couponProducts = get_multiple_products($ids)->map(static fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->getTranslation('name'),
                    'href' => route('product', $product->slug),
                    'imageUrl' => uploaded_asset($product->thumbnail_img),
                ])->values();
            }
            $detail = match ($coupon->type) {
                'cart_base' => translate('Minimum spend') . ' ' . html_entity_decode(strip_tags((string) single_price(data_get($details, 'min_buy', 0))), ENT_QUOTES, 'UTF-8') . ' ' . translate('to get this discount on total orders.'),
                'product_base' => translate('Offer applies to selected products.'),
                default => translate('Valid within') . ' ' . data_get($details, 'validation_days', 0) . ' ' . translate('days of registration.'),
            };
            return [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'discount' => $coupon->discount_type === 'amount'
                    ? html_entity_decode(strip_tags((string) single_price($coupon->discount)), ENT_QUOTES, 'UTF-8')
                    : rtrim(rtrim(number_format((float) $coupon->discount, 2, '.', ''), '0'), '.') . '%',
                'detail' => $detail,
                'products' => $couponProducts,
            ];
        })->values();

        $preferredCategoryIds = SellerCategoryPreference::where('user_id', $shop->user->id)->pluck('category_id')->map(static fn ($id): int => (int) $id)->all();
        $categories = Category::all();
        $categoriesByParent = $categories->groupBy('parent_id');
        $mapCategory = null;
        $mapCategory = static function (Category $category, int $depth = 0) use (&$mapCategory, $categoriesByParent): array {
            $rows = [[
                'id' => $category->id,
                'name' => $category->getTranslation('name'),
                'depth' => $depth,
            ]];
            foreach ($categoriesByParent->get($category->id, collect()) as $child) {
                $rows = array_merge($rows, $mapCategory($child, $depth + 1));
            }
            return $rows;
        };
        $categoryTree = $categories->whereIn('id', $preferredCategoryIds)->where('parent_id', 0)
            ->flatMap(fn (Category $category): array => $mapCategory($category))->values();
        $storeBrands = get_brands_by_products($shop->user->id)->map(static fn (Brand $brand): array => [
            'id' => (int) $brand->id,
            'slug' => $brand->slug,
            'name' => $brand->getTranslation('name'),
            'logoUrl' => $brand->logo ? uploaded_asset($brand->logo) : null,
        ])->values();
        $sellerPriceRange = getMinMaxPriceFromSeller($shop->user->id);

        return Inertia::render('Storefront/Shop/Home', [
            'pageTitle' => $shop->meta_title ?: $shop->name,
            'pageDescription' => $shop->meta_description,
            'shop' => [
                'id' => $shop->id,
                'name' => $shop->name,
                'slug' => $shop->slug,
                'href' => route('shop.visit', $shop->slug),
                'topSellingHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'top-selling']),
                'couponsHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'cupons']),
                'productsHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'all-products']),
                'logoUrl' => $shop->logo ? uploaded_asset($shop->logo) : static_asset('assets/img/placeholder.jpg'),
                'bannerUrl' => $shop->top_banner_image ? uploaded_asset($shop->top_banner_image) : null,
                'topBannerHref' => (is_string($shop->top_banner_link) && str_starts_with($shop->top_banner_link, '/') && !str_starts_with($shop->top_banner_link, '//'))
                    || in_array(strtolower((string) parse_url((string) $shop->top_banner_link, PHP_URL_SCHEME)), ['https', 'http'], true)
                    ? $shop->top_banner_link : null,
                'address' => $shop->address,
                'rating' => is_numeric($shop->rating) ? (float) $shop->rating : null,
                'reviewCount' => (int) $shop->num_of_reviews,
                'joinedYear' => $shop->created_at ? $shop->created_at->format('Y') : null,
                'followers' => $shop->followers()->count() + (int) $shop->custom_followers,
                'followed' => in_array((int) $shop->id, $followedShopIds, true),
                'followUrl' => route('followed_seller.store', ['id' => $shop->id]),
                'unfollowUrl' => route('followed_seller.remove', ['id' => $shop->id]),
                'verified' => (int) $shop->verification_status === 1,
                'socialLinks' => $socialLinks,
            ],
            'sliderBanners' => $mapBanners($shop->slider_images, $shop->slider_links),
            'fullBannersBefore' => $mapBanners($shop->banner_full_width_1_images, $shop->banner_full_width_1_links),
            'fullBannersAfter' => $mapBanners($shop->banner_full_width_2_images, $shop->banner_full_width_2_links),
            'halfBanners' => $mapBanners($shop->banners_half_width_images, $shop->banners_half_width_links),
            'featuredProducts' => $featuredProducts,
            'coupons' => $coupons,
            'products' => $mappedProducts,
            'categoryTree' => $categoryTree,
            'brands' => $storeBrands,
            'priceRange' => [
                'min' => (float) ($sellerPriceRange['min_price'] ?? 0),
                'max' => (float) ($sellerPriceRange['max_price'] ?? 0),
            ],
            'labels' => [
                'home' => translate('Home'), 'breadcrumb' => translate('Breadcrumb'), 'storeHome' => translate('Store Home'),
                'topSelling' => translate('Top Selling'), 'coupons' => translate('Coupons'),
                'allProducts' => translate('All Products'), 'verified' => translate('Verified seller'),
                'follow' => translate('Follow'), 'following' => translate('Following'),
                'reviews' => translate('Reviews'), 'joined' => translate('Joined'),
                'followers' => translate('followers'), 'socialMedia' => translate('Social Media'),
                'storeNavigation' => translate('Store sections'), 'featuredProducts' => translate('Featured Products'),
                'featuredOffers' => translate('Featured offers from this seller'), 'viewAllCoupons' => translate('View All'),
                'promotions' => translate('Store promotions'), 'browseProducts' => translate('Browse store offers'),
                'filters' => translate('Refine offers'), 'price' => translate('Price'), 'categories' => translate('Categories'),
                'minimumPrice' => translate('Minimum price'), 'maximumPrice' => translate('Maximum price'),
                'brand' => translate('Brands'), 'sortBy' => translate('Sort by'),
                'allBrands' => translate('All brands'),
                'ratings' => translate('Ratings'), 'andUp' => translate('And Up'),
                'newest' => translate('Newest'), 'oldest' => translate('Oldest'),
                'priceLowHigh' => translate('Price low to high'), 'priceHighLow' => translate('Price high to low'),
                'clearFilters' => translate('Clear filters'), 'noProducts' => translate('No matching offers'),
                'noProductsDescription' => translate('Try another category or a wider price range.'),
                'copyCode' => translate('Copy code'), 'copied' => translate('Coupon code copied.'),
                'copyFailed' => translate('Could not copy the coupon code.'), 'code' => translate('Code'),
                'discount' => translate('OFF'), 'search' => translate('Search seller products'),
                'quickView' => translate('Quick view'), 'viewProduct' => translate('View product'),
                'viewAuction' => translate('View auction'), 'wholesale' => translate('Wholesale'),
                'startingBid' => translate('Starting bid'), 'chooseOptions' => translate('Choose options'),
                'wishlist' => translate('Wishlist'), 'compare' => translate('Compare'), 'working' => translate('Working'),
                'actionFailed' => translate('Action could not be completed. Please try again.'),
                'wishlistAdded' => translate('Added to wishlist'), 'compareAdded' => translate('Added to compare list'),
                'loginForWishlist' => translate('Please log in to use your wishlist.'),
                'customerForWishlist' => translate('Wishlist is available to customer accounts.'),
                'close' => translate('Close'), 'loading' => translate('Loading...'),
                'productImages' => translate('Product images'), 'showImage' => translate('Show image'),
                'updatingPrice' => translate('Updating price...'), 'variantUnavailable' => translate('This option is currently unavailable.'),
                'outOfStock' => translate('Out of stock'), 'addToCart' => translate('Add to cart'),
                'buyNow' => translate('Buy now'), 'customerForCart' => translate('Cart is available to customer accounts.'),
                'cartFailed' => translate('Could not update your cart.'), 'addedToCart' => translate('Added to cart.'),
                'quickViewUnavailable' => translate('Product details could not be loaded.'), 'available' => translate('Available'),
                'inStock' => translate('In stock'), 'notRefundable' => translate('Not refundable'),
                'refundable' => translate('Refundable'), 'refundInfo' => translate('Refund information'),
                'rating' => translate('Rating'), 'seller' => translate('Seller'), 'brand' => translate('Brand'),
                'visitSeller' => translate('Visit seller'), 'viewFullDetails' => translate('View full details'),
                'viewPolicy' => translate('View policy'), 'quantity' => translate('Quantity'),
                'share' => translate('Share'), 'linkCopied' => translate('Product link copied.'),
                'shareFailed' => translate('Could not share this product.'),
            ],
        ]);
    }

    public function filter_shop(Request $request, $slug, $type)
    {
        if (get_setting('vendor_system_activation') != 1) {
            return redirect()->route('home');
        }
        $shop  = Shop::with('user')->where('slug', $slug)->first();
        if ($shop != null && $type != null) {
            if ($shop->user == null || $shop->user->banned == 1) {
                abort(404);
            }
            if ($type === 'top-selling') {
                $products = Product::with(['stocks', 'taxes', 'thumbnail'])
                    ->where('user_id', $shop->user->id)
                    ->isApprovedPublished()
                    ->orderBy('num_of_sale', 'desc')
                    ->paginate(24);
                $productItems = $products->getCollection()->map(static function (Product $product): array {
                    return [
                        'id' => $product->id,
                        'name' => $product->getTranslation('name'),
                        'href' => route('product', $product->slug),
                        'imageUrl' => get_image($product->thumbnail),
                        'isAuction' => (bool) $product->auction_product,
                        'canCart' => show_global_cart(),
                        'isWholesale' => (bool) $product->wholesale_product,
                        'discountPercent' => (int) discount_in_percentage($product),
                        'basePrice' => $product->auction_product == 1 ? null : html_entity_decode(strip_tags((string) home_base_price($product)), ENT_QUOTES, 'UTF-8'),
                        'price' => $product->auction_product == 1
                            ? html_entity_decode(strip_tags((string) single_price($product->starting_bid)), ENT_QUOTES, 'UTF-8')
                            : html_entity_decode(strip_tags((string) home_discounted_base_price($product)), ENT_QUOTES, 'UTF-8'),
                    ];
                })->values();
                $followers = $shop->followers()->count() + (int) $shop->custom_followers;
                $followedShopIds = Auth::check() ? array_map('intval', get_followed_sellers()) : [];
                $isFollowed = in_array((int) $shop->id, $followedShopIds, true);
                $socialLinks = collect([
                    ['name' => 'Facebook', 'href' => $shop->facebook],
                    ['name' => 'Instagram', 'href' => $shop->instagram],
                    ['name' => 'Google', 'href' => $shop->google],
                    ['name' => 'Twitter', 'href' => $shop->twitter],
                    ['name' => 'YouTube', 'href' => $shop->youtube],
                ])->filter(static function (array $link): bool {
                    $scheme = strtolower((string) parse_url((string) $link['href'], PHP_URL_SCHEME));
                    return in_array($scheme, ['https', 'http'], true);
                })->values();

                return Inertia::render('Storefront/Shop/TopSelling', [
                    'pageTitle' => $shop->meta_title ?: $shop->name,
                    'pageDescription' => $shop->meta_description,
                    'shop' => [
                        'id' => $shop->id,
                        'name' => $shop->name,
                        'slug' => $shop->slug,
                        'href' => route('shop.visit', $shop->slug),
                        'topSellingHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'top-selling']),
                        'couponsHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'cupons']),
                        'productsHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'all-products']),
                        'logoUrl' => $shop->logo ? uploaded_asset($shop->logo) : static_asset('assets/img/placeholder.jpg'),
                        'bannerUrl' => $shop->top_banner_image ? uploaded_asset($shop->top_banner_image) : null,
                        'topBannerHref' => $this->safeStoreHref($shop->top_banner_link),
                        'address' => $shop->address,
                        'rating' => is_numeric($shop->rating) ? (float) $shop->rating : null,
                        'reviewCount' => (int) $shop->num_of_reviews,
                        'joinedYear' => $shop->created_at ? $shop->created_at->format('Y') : null,
                        'followers' => $followers,
                        'followed' => $isFollowed,
                        'followUrl' => route('followed_seller.store', ['id' => $shop->id]),
                        'unfollowUrl' => route('followed_seller.remove', ['id' => $shop->id]),
                        'verified' => (int) $shop->verification_status === 1,
                        'socialLinks' => $socialLinks,
                    ],
                    'products' => $productItems,
                    'pagination' => [
                        'lastPage' => $products->lastPage(),
                        'links' => $products->linkCollection()->map(static fn ($link): array => [
                            'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                            'url' => $link['url'],
                            'active' => (bool) $link['active'],
                        ])->values(),
                    ],
                    'labels' => [
                        'home' => translate('Home'),
                        'storeHome' => translate('Store Home'),
                        'topSelling' => translate('Top Selling'),
                        'coupons' => translate('Coupons'),
                        'allProducts' => translate('All Products'),
                        'verified' => translate('Verified seller'),
                        'follow' => translate('Follow'),
                        'following' => translate('Following'),
                        'reviews' => translate('Reviews'),
                        'joined' => translate('Joined'),
                        'socialMedia' => translate('Social Media'),
                        'storeNavigation' => translate('Store sections'),
                        'followers' => translate('followers'),
                        'products' => translate('Top Selling Products'),
                        'emptyTitle' => translate('No products to show'),
                        'emptyMessage' => translate('This seller has no currently published products in this section.'),
                        'pagination' => translate('Top-selling product pages'),
                        'quickView' => translate('Quick view'), 'viewProduct' => translate('View product'),
                        'viewAuction' => translate('View auction'), 'wholesale' => translate('Wholesale'),
                        'startingBid' => translate('Starting bid'), 'chooseOptions' => translate('Choose options'),
                        'wishlist' => translate('Wishlist'), 'compare' => translate('Compare'),
                        'working' => translate('Working'), 'actionFailed' => translate('Action could not be completed. Please try again.'),
                        'wishlistAdded' => translate('Added to wishlist'), 'compareAdded' => translate('Added to compare list'),
                        'loginForWishlist' => translate('Please log in to use your wishlist.'),
                        'customerForWishlist' => translate('Wishlist is available to customer accounts.'),
                        'close' => translate('Close'), 'loading' => translate('Loading...'),
                        'productImages' => translate('Product images'), 'showImage' => translate('Show image'),
                        'updatingPrice' => translate('Updating price...'), 'variantUnavailable' => translate('This option is currently unavailable.'),
                        'outOfStock' => translate('Out of stock'), 'addToCart' => translate('Add to cart'),
                        'buyNow' => translate('Buy now'), 'customerForCart' => translate('Cart is available to customer accounts.'),
                        'cartFailed' => translate('Could not update your cart.'), 'addedToCart' => translate('Added to cart.'),
                        'quickViewUnavailable' => translate('Product details could not be loaded.'), 'available' => translate('Available'),
                        'inStock' => translate('In stock'), 'notRefundable' => translate('Not refundable'),
                        'refundable' => translate('Refundable'), 'refundInfo' => translate('Refund information'),
                        'rating' => translate('Rating'), 'seller' => translate('Seller'), 'brand' => translate('Brand'),
                        'visitSeller' => translate('Visit seller'), 'viewFullDetails' => translate('View full details'),
                        'viewPolicy' => translate('View policy'), 'quantity' => translate('Quantity'),
                        'share' => translate('Share'), 'linkCopied' => translate('Product link copied.'),
                        'shareFailed' => translate('Could not share this product.'),
                    ],
                ]);
            }
            if ($type == 'all-products') {
                $sort_by = $request->sort_by;
                $min_price = $request->min_price;
                $max_price = $request->max_price;
                $selected_categories = array();
                $brand_id = null;
                $rating = null;

                $conditions = ['user_id' => $shop->user->id, 'published' => 1, 'approved' => 1];

                if ($request->brand != null) {
                    $brand_id = (Brand::where('slug', $request->brand)->first() != null) ? Brand::where('slug', $request->brand)->first()->id : null;
                    $conditions = array_merge($conditions, ['brand_id' => $brand_id]);
                }

                $products = Product::where($conditions);

                if ($request->has('selected_categories')) {
                    $selected_categories = $request->selected_categories;
                    $products->whereIn('category_id', $selected_categories);
                }

                if ($min_price != null && $max_price != null) {
                    $products->where('unit_price', '>=', $min_price)->where('unit_price', '<=', $max_price);
                }

                if ($request->has('rating')) {
                    $rating = $request->rating;
                    $products->where('rating', '>=', $rating);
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

                $products = $products->with(['stocks', 'taxes', 'thumbnail'])->paginate(24)->appends(request()->query());
                $productItems = $products->getCollection()->map(static function (Product $product): array {
                    return [
                        'id' => $product->id, 'name' => $product->getTranslation('name'),
                        'href' => route('product', $product->slug), 'imageUrl' => get_image($product->thumbnail),
                        'isAuction' => (bool) $product->auction_product, 'canCart' => show_global_cart(),
                        'isWholesale' => (bool) $product->wholesale_product,
                        'discountPercent' => (int) discount_in_percentage($product),
                        'basePrice' => $product->auction_product == 1 ? null : html_entity_decode(strip_tags((string) home_base_price($product)), ENT_QUOTES, 'UTF-8'),
                        'price' => $product->auction_product == 1
                            ? html_entity_decode(strip_tags((string) single_price($product->starting_bid)), ENT_QUOTES, 'UTF-8')
                            : html_entity_decode(strip_tags((string) home_discounted_base_price($product)), ENT_QUOTES, 'UTF-8'),
                        'unitPrice' => (float) $product->unit_price, 'categoryId' => (int) $product->category_id,
                        'brandId' => $product->brand_id ? (int) $product->brand_id : null,
                    ];
                })->values();
                $followedShopIds = Auth::check() ? array_map('intval', get_followed_sellers()) : [];
                $socialLinks = collect([
                    ['name' => 'Facebook', 'href' => $shop->facebook], ['name' => 'Instagram', 'href' => $shop->instagram],
                    ['name' => 'Google', 'href' => $shop->google], ['name' => 'Twitter', 'href' => $shop->twitter],
                    ['name' => 'YouTube', 'href' => $shop->youtube],
                ])->filter(static fn (array $link): bool => in_array(strtolower((string) parse_url((string) $link['href'], PHP_URL_SCHEME)), ['https', 'http'], true))->values();
                $storeCategories = get_categories_by_products($shop->user->id)->map(static fn (Category $category): array => ['id' => (int) $category->id, 'name' => $category->getTranslation('name')])->values();
                $storeBrands = get_brands_by_products($shop->user->id)->map(static fn (Brand $brand): array => ['id' => (int) $brand->id, 'slug' => $brand->slug, 'name' => $brand->getTranslation('name'), 'logoUrl' => $brand->logo ? uploaded_asset($brand->logo) : null])->values();

                return Inertia::render('Storefront/Shop/Listing', [
                    'pageTitle' => $shop->meta_title ?: $shop->name, 'pageDescription' => $shop->meta_description,
                    'type' => $type,
                    'shop' => [
                        'id' => $shop->id, 'name' => $shop->name, 'slug' => $shop->slug,
                        'href' => route('shop.visit', $shop->slug),
                        'topSellingHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'top-selling']),
                        'couponsHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'cupons']),
                        'productsHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'all-products']),
                        'logoUrl' => $shop->logo ? uploaded_asset($shop->logo) : static_asset('assets/img/placeholder.jpg'),
                        'bannerUrl' => $shop->top_banner_image ? uploaded_asset($shop->top_banner_image) : null,
                        'topBannerHref' => $this->safeStoreHref($shop->top_banner_link),
                        'address' => $shop->address, 'rating' => is_numeric($shop->rating) ? (float) $shop->rating : null,
                        'reviewCount' => (int) $shop->num_of_reviews, 'joinedYear' => $shop->created_at ? $shop->created_at->format('Y') : null,
                        'followers' => $shop->followers()->count() + (int) $shop->custom_followers,
                        'followed' => in_array((int) $shop->id, $followedShopIds, true),
                        'followUrl' => route('followed_seller.store', ['id' => $shop->id]),
                        'unfollowUrl' => route('followed_seller.remove', ['id' => $shop->id]),
                        'verified' => (int) $shop->verification_status === 1, 'socialLinks' => $socialLinks,
                    ],
                    'products' => $productItems,
                    'pagination' => ['lastPage' => $products->lastPage(), 'total' => $products->total(), 'links' => $products->linkCollection()->map(static fn ($link): array => [
                        'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                        'url' => $link['url'], 'active' => (bool) $link['active'],
                    ])->values()],
                    'categories' => $storeCategories, 'brands' => $storeBrands,
                    'filters' => [
                        'minPrice' => $min_price, 'maxPrice' => $max_price, 'brand' => $request->brand,
                        'rating' => $rating, 'sortBy' => $sort_by,
                        'selectedCategories' => array_map('intval', (array) $selected_categories),
                        'priceRange' => ['min' => (float) (get_product_min_unit_price($shop->user->id) ?: 0), 'max' => (float) (get_product_max_unit_price($shop->user->id) ?: 0)],
                    ],
                    'coupons' => [],
                    'labels' => $this->storeListingLabels(),
                ]);
            }

            if ($type === 'cupons') {
                $coupons = get_coupons($shop->user->id, 24);
                $couponItems = $coupons->getCollection()->map(static function (Coupon $coupon) use ($shop): array {
                    $details = json_decode((string) $coupon->details, true) ?: [];
                    $productItems = [];
                    if ($coupon->type === 'product_base') {
                        $ids = collect($details)->pluck('product_id')->filter()->values()->all();
                        $productItems = get_multiple_products($ids)->map(static fn (Product $product): array => [
                            'id' => $product->id, 'name' => $product->getTranslation('name'),
                            'href' => route('product', $product->slug), 'imageUrl' => uploaded_asset($product->thumbnail_img),
                        ])->values();
                    }
                    $discount = $coupon->discount_type === 'amount'
                        ? html_entity_decode(strip_tags((string) single_price($coupon->discount)), ENT_QUOTES, 'UTF-8')
                        : rtrim(rtrim(number_format((float) $coupon->discount, 2, '.', ''), '0'), '.') . '%';
                    $detail = match ($coupon->type) {
                        'cart_base' => translate('Minimum spend') . ' ' . html_entity_decode(strip_tags((string) single_price(data_get($details, 'min_buy', 0))), ENT_QUOTES, 'UTF-8') . ' ' . translate('from') . ' ' . $shop->name . ' ' . translate('to get this discount on total orders.'),
                        'product_base' => translate('Offer applies to selected products.'),
                        default => $discount . ' ' . translate('OFF on total orders within') . ' ' . data_get($details, 'validation_days', 0) . ' ' . translate('days of registration.'),
                    };
                    return ['id' => $coupon->id, 'code' => $coupon->code, 'discount' => $discount, 'detail' => $detail, 'products' => $productItems];
                })->values();
                $followedShopIds = Auth::check() ? array_map('intval', get_followed_sellers()) : [];
                $socialLinks = collect([
                    ['name' => 'Facebook', 'href' => $shop->facebook], ['name' => 'Instagram', 'href' => $shop->instagram],
                    ['name' => 'Google', 'href' => $shop->google], ['name' => 'Twitter', 'href' => $shop->twitter],
                    ['name' => 'YouTube', 'href' => $shop->youtube],
                ])->filter(static fn (array $link): bool => in_array(strtolower((string) parse_url((string) $link['href'], PHP_URL_SCHEME)), ['https', 'http'], true))->values();

                return Inertia::render('Storefront/Shop/Listing', [
                    'pageTitle' => $shop->meta_title ?: $shop->name, 'pageDescription' => $shop->meta_description,
                    'type' => $type,
                    'shop' => [
                        'id' => $shop->id, 'name' => $shop->name, 'slug' => $shop->slug,
                        'href' => route('shop.visit', $shop->slug),
                        'topSellingHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'top-selling']),
                        'couponsHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'cupons']),
                        'productsHref' => route('shop.visit.type', ['slug' => $shop->slug, 'type' => 'all-products']),
                        'logoUrl' => $shop->logo ? uploaded_asset($shop->logo) : static_asset('assets/img/placeholder.jpg'),
                        'bannerUrl' => $shop->top_banner_image ? uploaded_asset($shop->top_banner_image) : null,
                        'topBannerHref' => $this->safeStoreHref($shop->top_banner_link),
                        'address' => $shop->address, 'rating' => is_numeric($shop->rating) ? (float) $shop->rating : null,
                        'reviewCount' => (int) $shop->num_of_reviews, 'joinedYear' => $shop->created_at ? $shop->created_at->format('Y') : null,
                        'followers' => $shop->followers()->count() + (int) $shop->custom_followers,
                        'followed' => in_array((int) $shop->id, $followedShopIds, true),
                        'followUrl' => route('followed_seller.store', ['id' => $shop->id]),
                        'unfollowUrl' => route('followed_seller.remove', ['id' => $shop->id]),
                        'verified' => (int) $shop->verification_status === 1, 'socialLinks' => $socialLinks,
                    ],
                    'products' => [], 'pagination' => ['lastPage' => $coupons->lastPage(), 'total' => $coupons->total(), 'links' => $coupons->linkCollection()->map(static fn ($link): array => [
                        'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                        'url' => $link['url'], 'active' => (bool) $link['active'],
                    ])->values()],
                    'categories' => [], 'brands' => [], 'filters' => [], 'coupons' => $couponItems,
                    'labels' => $this->storeListingLabels(),
                ]);
            }

            abort(404);
        }
        abort(404);
    }

    public function all_categories(Request $request)
    {
        $categories = Category::with('childrenCategories')->where('parent_id', 0)->orderBy('order_level', 'desc')->get();

        $mapLeaf = static function (Category $category): array {
            return [
                'id' => $category->id,
                'name' => $category->getTranslation('name'),
                'href' => route('products.category', $category->slug),
            ];
        };

        $pageCategories = $categories->map(static function (Category $category) use ($mapLeaf): array {
            return [
                'id' => $category->id,
                'name' => $category->getTranslation('name'),
                'href' => route('products.category', $category->slug),
                'imageUrl' => uploaded_asset($category->banner),
                'children' => $category->childrenCategories->map(static function (Category $child) use ($mapLeaf): array {
                    return [
                        'id' => $child->id,
                        'name' => $child->getTranslation('name'),
                        'href' => route('products.category', $child->slug),
                        'children' => $child->categories->map($mapLeaf)->values(),
                    ];
                })->values(),
            ];
        })->values();

        $primaryCategories = Category::where('level', 0)->take(10)->get()->map(static function (Category $category): array {
            return [
                'id' => $category->id,
                'name' => $category->getTranslation('name'),
                'href' => route('products.category', $category->slug),
            ];
        })->values();

        return Inertia::render('Catalog/Categories/Index', [
            'pageTitle' => translate('All Categories'),
            'pageDescription' => translate('Browse product categories and explore their subcategories.'),
            'emptyMessage' => translate('No product categories are available right now.'),
            'homeLabel' => translate('Home'),
            'currentLabel' => translate('All Categories'),
            'moreLabel' => translate('More subcategories'),
            'categories' => $pageCategories,
            'primaryCategories' => $primaryCategories,
            'cartCount' => function_exists('get_user_cart') ? count(get_user_cart()) : 0,
            'showCart' => function_exists('show_global_cart') ? (bool) show_global_cart() : false,
        ]);
    }

    private function storeListingLabels(): array
    {
        return [
            'home' => translate('Home'), 'breadcrumb' => translate('Breadcrumb'),
            'storeHome' => translate('Store Home'), 'topSelling' => translate('Top Selling'),
            'coupons' => translate('Coupons'), 'allProducts' => translate('All Products'),
            'verified' => translate('Verified seller'), 'follow' => translate('Follow'),
            'following' => translate('Following'), 'reviews' => translate('Reviews'),
            'joined' => translate('Joined'), 'followers' => translate('followers'),
            'socialMedia' => translate('Social Media'), 'storeNavigation' => translate('Store sections'),
            'products' => translate('Store products'), 'emptyTitle' => translate('No products to show'),
            'emptyMessage' => translate('This seller has no currently published products in this section.'),
            'pagination' => translate('Seller store pages'), 'filters' => translate('Filters'),
            'browseProducts' => translate('Browse store offers'),
            'categories' => translate('Categories'), 'price' => translate('Price range'),
            'minimumPrice' => translate('Minimum price'), 'maximumPrice' => translate('Maximum price'),
            'brands' => translate('Brands'), 'allBrands' => translate('All brands'),
            'ratings' => translate('Ratings'), 'andUp' => translate('And Up'),
            'sortBy' => translate('Sort by'), 'newest' => translate('Newest'), 'oldest' => translate('Oldest'),
            'priceLowHigh' => translate('Price low to high'), 'priceHighLow' => translate('Price high to low'),
            'applyFilters' => translate('Apply filters'), 'clearFilters' => translate('Clear filters'),
            'showFilters' => translate('Show filters'), 'closeFilters' => translate('Close filters'),
            'quickView' => translate('Quick view'), 'viewProduct' => translate('View product'),
            'viewAuction' => translate('View auction'), 'wholesale' => translate('Wholesale'),
            'startingBid' => translate('Starting bid'), 'chooseOptions' => translate('Choose options'),
            'wishlist' => translate('Wishlist'), 'compare' => translate('Compare'), 'working' => translate('Working'),
            'actionFailed' => translate('Action could not be completed. Please try again.'),
            'wishlistAdded' => translate('Added to wishlist'), 'compareAdded' => translate('Added to compare list'),
            'loginForWishlist' => translate('Please log in to use your wishlist.'),
            'customerForWishlist' => translate('Wishlist is available to customer accounts.'),
            'close' => translate('Close'), 'loading' => translate('Loading...'), 'color' => translate('Color'),
            'recentReviews' => translate('Recent reviews'), 'reviews' => translate('Reviews'),
            'productImages' => translate('Product images'), 'showImage' => translate('Show image'),
            'updatingPrice' => translate('Updating price...'), 'variantUnavailable' => translate('This option is currently unavailable.'),
            'outOfStock' => translate('Out of stock'), 'addToCart' => translate('Add to cart'), 'buyNow' => translate('Buy now'),
            'customerForCart' => translate('Cart is available to customer accounts.'), 'cartFailed' => translate('Could not update your cart.'),
            'addedToCart' => translate('Added to cart.'), 'quickViewUnavailable' => translate('Product details could not be loaded.'),
            'available' => translate('Available'), 'inStock' => translate('In stock'), 'notRefundable' => translate('Not refundable'),
            'refundable' => translate('Refundable'), 'refundInfo' => translate('Refund information'), 'rating' => translate('Rating'),
            'seller' => translate('Seller'), 'brand' => translate('Brand'), 'visitSeller' => translate('Visit seller'),
            'viewFullDetails' => translate('View full details'), 'viewPolicy' => translate('View policy'),
            'quantity' => translate('Quantity'), 'share' => translate('Share'), 'linkCopied' => translate('Product link copied.'),
            'shareFailed' => translate('Could not share this product.'), 'discount' => translate('OFF'),
            'code' => translate('Code'), 'copyCode' => translate('Copy code'), 'copied' => translate('Coupon code copied.'),
            'copyFailed' => translate('Could not copy the coupon code.'), 'featuredProducts' => translate('Featured Products'),
            'noCoupons' => translate('No active coupons are available right now.'),
        ];
    }

    private function safeStoreHref($href): ?string
    {
        if (!is_string($href)) {
            return null;
        }
        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));
        return (str_starts_with($href, '/') && !str_starts_with($href, '//')) || in_array($scheme, ['http', 'https'], true)
            ? $href
            : null;
    }

    public function all_brands(Request $request)
    {
        $brands = Brand::all()->map(static function (Brand $brand): array {
            return [
                'id' => $brand->id,
                'name' => $brand->getTranslation('name'),
                'logoUrl' => uploaded_asset($brand->logo),
                'href' => route('products.brand', $brand->slug),
            ];
        })->values();

        return Inertia::render('Catalog/Brands/Index', [
            'pageTitle' => translate('All Brands'),
            'pageDescription' => translate('Browse brands available in the catalog.'),
            'emptyMessage' => translate('No brands are available right now.'),
            'homeLabel' => translate('Home'),
            'currentLabel' => translate('All Brands'),
            'brands' => $brands,
        ]);
    }

    public function home_settings(Request $request)
    {
        return view('home_settings.index');
    }

    public function top_10_settings(Request $request)
    {
        foreach (Category::all() as $key => $category) {
            if (is_array($request->top_categories) && in_array($category->id, $request->top_categories)) {
                $category->top = 1;
                $category->save();
            } else {
                $category->top = 0;
                $category->save();
            }
        }

        foreach (Brand::all() as $key => $brand) {
            if (is_array($request->top_brands) && in_array($brand->id, $request->top_brands)) {
                $brand->top = 1;
                $brand->save();
            } else {
                $brand->top = 0;
                $brand->save();
            }
        }

        flash(translate('Top 10 categories and brands have been updated successfully'))->success();
        return redirect()->route('home_settings.index');
    }

    public function variant_price(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $str = '';
        $quantity = 0;
        $tax = 0;
        $max_limit = 0;

        if ($request->has('color')) {
            $str = $request['color'];
        }

        if (json_decode($product->choice_options) != null) {
            foreach (json_decode($product->choice_options) as $key => $choice) {
                if ($str != null) {
                    $str .= '-' . str_replace(' ', '', $request['attribute_id_' . $choice->attribute_id]);
                } else {
                    $str .= str_replace(' ', '', $request['attribute_id_' . $choice->attribute_id]);
                }
            }
        }

        $product_stock = $product->stocks->where('variant', $str)->first();

        if (!$product_stock) {
            return [
                'price' => single_price(0),
                'quantity' => translate('Out Of Stock'),
                'digital' => $product->digital,
                'variation' => $str,
                'max_limit' => 0,
                'in_stock' => 0,
            ];
        }

        $price = $product_stock->price;


        if ($product->wholesale_product) {
            $wholesalePrice = $product_stock->wholesalePrices->where('min_qty', '<=', $request->quantity)->where('max_qty', '>=', $request->quantity)->first();
            if ($wholesalePrice) {
                $price = $wholesalePrice->price;
            }
        }

        $quantity = $product_stock->qty;
        $max_limit = $product_stock->qty;

        if ($quantity >= 1 && $product->min_qty <= $quantity) {
            $in_stock = 1;
        } else {
            $in_stock = 0;
        }

        //Product Stock Visibility
        if ($product->stock_visibility_state == 'text') {
            if ($quantity >= 1 && $product->min_qty < $quantity) {
                $quantity = translate('In Stock');
            } else {
                $quantity = translate('Out Of Stock');
            }
        }

        //discount calculation
        $discount_applicable = false;

        if ($product->discount_start_date == null) {
            $discount_applicable = true;
        } elseif (
            strtotime(date('d-m-Y H:i:s')) >= $product->discount_start_date &&
            strtotime(date('d-m-Y H:i:s')) <= $product->discount_end_date
        ) {
            $discount_applicable = true;
        }

        if ($discount_applicable) {
            if ($product->discount_type == 'percent') {
                $price -= ($price * $product->discount) / 100;
            } elseif ($product->discount_type == 'amount') {
                $price -= $product->discount;
            }
        }

        // taxes
        foreach ($product->taxes as $product_tax) {
            if ($product_tax->tax_type == 'percent') {
                $tax += ($price * $product_tax->tax) / 100;
            } elseif ($product_tax->tax_type == 'amount') {
                $tax += $product_tax->tax;
            }
        }

        $price += $tax;

        return array(
            'price' => single_price($price * $request->quantity),
            'quantity' => $quantity,
            'digital' => $product->digital,
            'variation' => $str,
            'max_limit' => $max_limit,
            'in_stock' => $in_stock
        );
    }

    public function sellerpolicy()
    {
        $page =  Page::where('type', 'seller_policy_page')->first();
        return $this->policyPage($page, translate('Seller Policy'));
    }

    public function returnpolicy()
    {
        $page =  Page::where('type', 'return_policy_page')->first();
        return $this->policyPage($page, translate('Return Policy'));
    }

    public function supportpolicy()
    {
        $page =  Page::where('type', 'support_policy_page')->first();
        return $this->policyPage($page, translate('Support Policy'));
    }

    public function terms()
    {
        $page =  Page::where('type', 'terms_conditions_page')->first();
        return $this->policyPage($page, translate('Terms & conditions'));
    }

    public function privacypolicy()
    {
        $page =  Page::where('type', 'privacy_policy_page')->first();
        return $this->policyPage($page, translate('Privacy Policy'));
    }


    public function get_category_items(Request $request)
    {
        $categories = Category::with('childrenCategories')->findOrFail($request->id);
        return view('frontend.partials.category_elements', compact('categories'));
    }

    public function premium_package_index()
    {
        $customer_packages = CustomerPackage::all();
        return Inertia::render('Storefront/CustomerPackages', [
            'pageTitle' => translate('Customer Packages'),
            'packages' => $customer_packages->map(static fn ($p) => [
                'id' => $p->id,
                'name' => $p->getTranslation('name'),
                'amount' => single_price($p->amount),
                'logo' => $p->logo ? uploaded_asset($p->logo) : null,
            ])->values(),
            'labels' => ['home' => translate('Home'), 'pagination' => translate('Pagination')],
        ]);
    }


    // Ajax call
    public function new_verify(Request $request)
    {
        $email = $request->email;
        if (isUnique($email) == '0') {
            $response['status'] = 2;
            $response['message'] = translate('Email already exists!');
            return json_encode($response);
        }

        $response = $this->send_email_change_verification_mail($request, $email);
        return json_encode($response);
    }


    // Form request
    public function update_email(Request $request)
    {
        $email = $request->email;
        if (isUnique($email)) {
            $this->send_email_change_verification_mail($request, $email);
            flash(translate('A verification mail has been sent to the mail you provided us with.'))->success();
            return back();
        }

        flash(translate('Email already exists!'))->warning();
        return back();
    }

    public function send_email_change_verification_mail($request, $email)
    {
        $user = auth()->user();
        $response['status'] = 0;
        $response['message'] = 'Unknown';
        try {
            EmailUtility::email_verification($user, $user->user_type);
            $response['status'] = 1;
            $response['message'] = translate("Your verification mail has been Sent to your email.");
        } catch (\Exception $e) {
            $response['status'] = 0;
            $response['message'] = $e->getMessage();
        }

        return $response;
    }

    public function email_change_callback(Request $request)
    {
        if ($request->has('new_email_verificiation_code') && $request->has('email')) {
            $verification_code_of_url_param =  $request->input('new_email_verificiation_code');
            $user = User::where('new_email_verificiation_code', $verification_code_of_url_param)->first();

            if ($user != null) {

                $user->email = $request->input('email');
                $user->new_email_verificiation_code = null;
                $user->save();

                auth()->login($user, true);

                flash(translate('Email Changed successfully'))->success();
                if ($user->user_type == 'seller') {
                    return redirect()->route('seller.dashboard');
                }
                return redirect()->route('dashboard');
            }
        }

        flash(translate('Email was not verified. Please resend your mail!'))->error();
        return redirect()->route('dashboard');
    }

    public function reset_password_with_code(Request $request)
    {
        if (($user = User::where('email', $request->email)->where('verification_code', $request->code)->first()) != null) {
            if ($request->password == $request->password_confirmation) {
                $user->password = Hash::make($request->password);
                $user->email_verified_at = date('Y-m-d h:m:s');
                $user->save();
                event(new PasswordReset($user));
                auth()->login($user, true);

                flash(translate('Password updated successfully'))->success();

                if (auth()->user()->user_type == 'admin' || auth()->user()->user_type == 'staff') {
                    return redirect()->route('admin.dashboard');
                }
                return redirect()->route('home');
            } else {
                flash(translate("Password and confirm password didn't match"))->warning();
                return Inertia::render('Auth/ResetPassword', $this->authResetPasswordProps());
            }
        } else {
            flash(translate("Verification code mismatch"))->error();
            return Inertia::render('Auth/ResetPassword', $this->authResetPasswordProps());
        }
    }


    public function all_flash_deals()
    {
        $today = strtotime(date('Y-m-d H:i:s'));

        $data['all_flash_deals'] = FlashDeal::where('status', 1)
            ->where('start_date', "<=", $today)
            ->where('end_date', ">", $today)
            ->orderBy('created_at', 'desc')
            ->get();

        $lang = get_system_language() ? get_system_language()->code : null;
        return Inertia::render('Storefront/FlashDeals/Index', [
            'pageTitle' => translate('Flash Deals'),
            'deals' => $data['all_flash_deals']->map(static fn ($deal) => [
                'slug' => $deal->slug,
                'title' => $deal->getTranslation('title'),
                'banner' => $deal->banner ? uploaded_asset($deal->banner) : static_asset('assets/img/placeholder.jpg'),
                'endDate' => date('Y/m/d H:i:s', $deal->end_date),
                'href' => route('flash-deal-details', $deal->slug),
            ])->values(),
            'banners' => [
                'desktop' => get_setting('flash_deal_banner') ? uploaded_asset(get_setting('flash_deal_banner')) : null,
                'mobile' => get_setting('flash_deal_banner_small') ? uploaded_asset(get_setting('flash_deal_banner_small')) : (get_setting('flash_deal_banner') ? uploaded_asset(get_setting('flash_deal_banner')) : null),
            ],
            'labels' => ['home' => translate('Home')],
        ]);
    }

    public function todays_deal()
    {
        $todays_deal_products = Cache::rememberForever('todays_deal_products', function () {
            return filter_products(Product::with('thumbnail')->where('todays_deal', '1'))->get();
        });

        $lang = get_system_language() ? get_system_language()->code : null;
        return Inertia::render('Storefront/TodaysDeal', [
            'pageTitle' => translate("Today's deal"),
            'products' => $todays_deal_products->map(static fn ($p) => self::storefrontProductCard($p))->values(),
            'banners' => [
                'desktop' => get_setting('todays_deal_banner', null, $lang) ? uploaded_asset(get_setting('todays_deal_banner', null, $lang)) : null,
                'mobile' => get_setting('todays_deal_banner_small', null, $lang) ? uploaded_asset(get_setting('todays_deal_banner_small', null, $lang)) : (get_setting('todays_deal_banner', null, $lang) ? uploaded_asset(get_setting('todays_deal_banner', null, $lang)) : null),
            ],
            'appName' => env('APP_NAME'),
            'labels' => ['viewProduct' => translate('View product'), 'viewAuction' => translate('View auction')],
        ]);
    }

    public function all_seller(Request $request)
    {
        if (get_setting('vendor_system_activation') != 1) {
            return redirect()->route('home');
        }
        $shops = Shop::with('user')
            ->whereIn('user_id', verified_sellers_id())
            ->paginate(15);

        $sellerItems = $shops->getCollection()->map(static function (Shop $shop): array {
            return [
                'id' => $shop->id,
                'name' => $shop->name,
                'href' => route('shop.visit', $shop->slug),
                'logoUrl' => $shop->logo ? uploaded_asset($shop->logo) : static_asset('assets/img/placeholder-rect.jpg'),
                'rating' => is_numeric($shop->rating) ? (float) $shop->rating : null,
                'reviewCount' => (int) $shop->num_of_reviews,
                'verified' => (int) $shop->verification_status === 1,
                'hasUser' => $shop->user !== null,
            ];
        })->values();

        return Inertia::render('Storefront/Sellers/Index', [
            'pageTitle' => translate('All Sellers'),
            'pageDescription' => translate('Browse marketplace sellers and visit their stores.'),
            'labels' => [
                'home' => translate('Home'),
                'eyebrow' => translate('MARKETPLACE SELLERS'),
                'title' => translate('All Sellers'),
                'description' => translate('Browse seller stores, review their marketplace ratings and continue to their product offers.'),
                'verified' => translate('Verified'),
                'rating' => translate('Seller rating'),
                'reviews' => translate('Reviews'),
                'visitStore' => translate('Visit Store'),
                'emptyTitle' => translate('No sellers to show'),
                'emptyMessage' => translate('There are no marketplace seller stores available right now.'),
                'pagination' => translate('Seller directory pages'),
                'previous' => translate('Previous'),
                'next' => translate('Next'),
            ],
            'sellers' => $sellerItems,
            'pagination' => [
                'currentPage' => $shops->currentPage(),
                'lastPage' => $shops->lastPage(),
                'links' => $shops->linkCollection()->map(static fn ($link): array => [
                    'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'url' => $link['url'],
                    'active' => (bool) $link['active'],
                ])->values(),
            ],
        ]);
    }

    public function all_coupons(Request $request)
    {
        $coupons = Coupon::where('status', 1)->where(function ($query) {
            $query->where('type', 'welcome_base')->orWhere(function ($query) {
                $query->where('type', '!=', 'welcome_base')->where('start_date', '<=', strtotime(date('d-m-Y')))->where('end_date', '>=', strtotime(date('d-m-Y')));
            });
        })->paginate(15);

        $items = collect($coupons->items())->map(static function ($coupon) {
            $user = $coupon->user;
            if (! ($user && ($user->user_type == 'admin' || ($user->shop != null && $user->shop->verification_status)))) {
                return null;
            }
            return [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'discount' => $coupon->discount_type == 'amount' ? single_price($coupon->discount) : $coupon->discount . '%',
                'discountType' => $coupon->discount_type,
                'minBuy' => single_price($coupon->min_buy),
                'maxDiscount' => $coupon->discount_type == 'percent' ? single_price($coupon->max_discount) : null,
                'startDate' => date('d-m-Y', $coupon->start_date),
                'endDate' => date('d-m-Y', $coupon->end_date),
                'sellerName' => $user->user_type == 'admin' ? (get_setting('site_name') ?: env('APP_NAME')) : ($user->shop->name ?? $user->name),
            ];
        })->filter()->values();

        $links = [];
        if ($coupons->hasPages()) {
            foreach ($coupons->getUrlRange(1, $coupons->lastPage()) as $page => $url) {
                $links[] = ['label' => (string) $page, 'url' => $url, 'active' => $page === $coupons->currentPage()];
            }
        }

        return Inertia::render('Storefront/Coupons', [
            'pageTitle' => translate('All coupons'),
            'coupons' => $items,
            'pagination' => ['links' => $links],
            'labels' => [
                'copyCode' => translate('Copy coupon Code'),
                'minBuy' => translate('Min. Buy'),
                'maxDiscount' => translate('Max Discount'),
                'validUntil' => translate('Valid till'),
                'from' => translate('From'),
                'pagination' => translate('Pagination'),
            ],
        ]);
    }

    public function inhouse_products(Request $request)
    {
        $products = filter_products(Product::where('added_by', 'admin'))->with('taxes')->paginate(12)->appends(request()->query());
        $links = [];
        if ($products->hasPages()) {
            foreach ($products->getUrlRange(1, $products->lastPage()) as $page => $url) {
                $links[] = ['label' => (string) $page, 'url' => $url, 'active' => $page === $products->currentPage()];
            }
        }
        return Inertia::render('Storefront/InhouseProducts', [
            'pageTitle' => translate('Inhouse products'),
            'products' => $products->getCollection()->map(static fn ($p) => self::storefrontProductCard($p))->values(),
            'pagination' => ['links' => $links],
            'labels' => ['viewProduct' => translate('View product'), 'pagination' => translate('Pagination')],
        ]);
    }

    private function policyPage($page, string $fallbackTitle)
    {
        if (! $page) {
            abort(404);
        }
        return Inertia::render('Storefront/Policies/Show', [
            'pageTitle' => $page->getTranslation('title') ?: $fallbackTitle,
            'metaTitle' => $page->meta_title,
            'metaDescription' => $page->meta_description,
            'metaKeywords' => $page->tags,
            'metaImage' => $page->meta_image ? uploaded_asset($page->meta_image) : null,
            'slug' => $page->slug,
            'title' => $page->getTranslation('title'),
            'content' => $page->getTranslation('content'),
            'labels' => ['home' => translate('Home')],
        ]);
    }

    private static function storefrontProductCard(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->getTranslation('name'),
            'href' => $product->auction_product == 1 ? route('auction-product', $product->slug) : route('product', $product->slug),
            'imageUrl' => get_image($product->thumbnail),
            'isAuction' => (bool) $product->auction_product,
            'discountPercent' => (int) discount_in_percentage($product),
            'basePrice' => $product->auction_product == 1 ? null : html_entity_decode(strip_tags((string) home_base_price($product)), ENT_QUOTES, 'UTF-8'),
            'price' => $product->auction_product == 1
                ? html_entity_decode(strip_tags((string) single_price($product->starting_bid)), ENT_QUOTES, 'UTF-8')
                : html_entity_decode(strip_tags((string) home_discounted_base_price($product)), ENT_QUOTES, 'UTF-8'),
            'rating' => (float) $product->rating,
        ];
    }

    public function import_data(Request $request)
    {
        $upload_path = $request->file('uploaded_file')->store('uploads', 'local');
        $sql_path = $request->file('sql_file')->store('uploads', 'local');

        $zip = new ZipArchive;
        $zip->open(base_path('public/'.$upload_path));
        $zip->extractTo('public/uploads/all');

        $zip1 = new ZipArchive;
        $zip1->open(base_path('public/'.$sql_path));
        $zip1->extractTo('public/uploads');

        Artisan::call('cache:clear');
        $sql_path = base_path('public/uploads/demo_data.sql');
        DB::unprepared(file_get_contents($sql_path));
    }
    public function new_detail_page($slug, $skin)
    {
        // echo "Slug: " . $slug . "<br>";
        // Decrypt the skin value
        $decrypted_skin = decrypt_full_product_skin($skin);
        // Assuming the format is "BH0000768-IP16PRO"
        $parts = explode('-', $decrypted_skin); // Split into two parts: seller code and product SKU
        
        // Extract the seller code and product SKU
        $sellerCode = $parts[0];  // This is 'BH0000768'
        $productSKU = isset($parts[1]) ? $parts[1] : null;  // This is 'IP16PRO', or null if it doesn't exist
        $seller_serial_no = get_seller_serial_num_int($sellerCode) ;

        $seller =  User::where('serial_no', $seller_serial_no)->first();
        // Query the product based on SKU
        $product = Product::whereHas('stocks', function($query) use ($productSKU) {
            $query->where('sku', $productSKU);
        })->first();

         // Detect if the product is imported (prefix "I")
         $isImported = str_starts_with($skin, 'IBH');
         $cleanSku = $isImported ? substr($productSKU, 1) : $productSKU;
 
         
         $sellerId = null;
         $sourceSellerId = null;
 
         if ($isImported) {
             // Fetch the import mapping
             $mapping = ProductSellerMap::where('product_id', $product->product_id)
                 ->first();
 
             if ($mapping) {
                 $sellerId = $mapping->seller_id;
                 $sourceSellerId = $mapping->source_seller_id;
             }
         } else {
             $sellerId = $product->seller_id;
         }


       
         return view('product.detail', compact('product', 'isImported', 'sellerId', 'sourceSellerId'));
 
        die;
    }
    public function send_test_email(Request $request){

        // dd("d");
        $to = 'zohaibzafar463@gmail.com'; // Change this to your email
        
        Mail::raw('This is a test email from Laravel.', function ($message) use ($to) {
            $message->to($to)
                    ->subject('Test Email');
        });
        echo 'Test email sent successfully!';
    }

    private function authLayoutName(): string
    {
        return get_setting('authentication_layout_select') ?: 'focused';
    }

    private function authCommonProps(string $pageTitle): array
    {
        return [
            'pageTitle' => $pageTitle,
            'layout' => $this->authLayoutName(),
            'siteIcon' => get_setting('site_icon') ? uploaded_asset(get_setting('site_icon')) : null,
            'routes' => [
                'home' => route('home'),
                'login' => route('login'),
                'register' => route('user.registration'),
                'sellerLogin' => route('seller.login'),
                'sellerJoin' => route('shops.create'),
                'shopsStore' => route('shops.store'),
                'passwordRequest' => route('password.request'),
                'passwordEmail' => route('password.email'),
                'passwordUpdate' => route('password.update'),
                'socialLogin' => url('/social-login/{provider}'),
                'verificationResend' => route('verification.resend'),
                'verifyOtpSubmit' => route('verify.otp.submit'),
                'terms' => route('terms'),
            ],
            'labels' => [
                'email' => translate('Email or Username'),
                'emailPlaceholder' => translate('admin@bighouz.com or username'),
                'phone' => translate('Phone'),
                'password' => translate('Password'),
                'newPassword' => translate('New Password'),
                'confirmPassword' => translate('Confirm Password'),
                'resetPassword' => translate('Reset Password'),
                'code' => translate('Code'),
                'rememberMe' => translate('Remember Me'),
                'forgotPassword' => translate('Forgot password?'),
                'login' => translate('Login'),
                'loginWithOtp' => translate('Login With OTP'),
                'useEmailInstead' => translate('Use Email Instead'),
                'usePhoneInstead' => translate('Use Phone Instead'),
                'orLoginWith' => translate('Or Login With'),
                'orJoinWith' => translate('Or Join With'),
                'dontHaveAccount' => translate("Don't have an account?"),
                'registerNow' => translate('Register Now'),
                'alreadyHaveAccount' => translate('Already have an account?'),
                'logIn' => translate('Log In'),
                'backToPrevious' => translate('Back to Previous Page'),
                'copyCredentials' => translate('Copy credentials'),
                'copy' => translate('Copy'),
                'fullName' => translate('Full Name'),
                'passwordHint' => translate('Password must contain at least 6 digits'),
                'createAccount' => translate('Create Account'),
                'sendResetCode' => translate('Send Password Reset Code'),
                'agreePrefix' => translate('By signing up you agree to our '),
                'termsLink' => translate('terms and conditions.'),
                'recaptchaRequired' => translate('please verify you are human!'),
                'requestAnother' => translate('Click here to request another'),
                'resentMessage' => translate('A fresh verification link has been sent to your email address.'),
                'enterOtp' => translate('Enter OTP'),
                'otpHint' => translate('Check your email for a 6-digit OTP code.'),
                'enterOtpInput' => translate('Enter OTP'),
                'verify' => translate('Verify'),
            ],
        ];
    }

    private function authLoginProps(string $pageTitle, string $subheading, ?string $imageSetting, ?string $demoAccount, ?string $demoEmail): array
    {
        $props = $this->authCommonProps($pageTitle);
        $props['heading'] = $pageTitle === translate('Login') ? translate('Welcome Back') : $pageTitle;
        $props['subheading'] = $subheading;
        $props['sideImage'] = $imageSetting && get_setting($imageSetting) ? uploaded_asset(get_setting($imageSetting)) : null;
        $props['sideImageAlt'] = $pageTitle;
        $props['otpEnabled'] = (bool) addon_is_activated('otp_system');
        $props['loginWithOtp'] = (bool) get_setting('login_with_otp');
        $props['social'] = [
            'facebook' => get_setting('facebook_login') == 1,
            'google' => get_setting('google_login') == 1,
            'twitter' => get_setting('twitter_login') == 1,
            'apple' => get_setting('apple_login') == 1,
        ];
        $props['demoMode'] = env('DEMO_MODE') == 'On';
        $props['demoAccount'] = $demoAccount;
        $props['demoCredentials'] = ['email' => $demoEmail ?: '', 'password' => '123456'];
        return $props;
    }

    private function authRegisterProps(): array
    {
        $props = $this->authCommonProps(translate('Create an account'));
        $props['heading'] = translate('Create an account');
        $props['subheading'] = '';
        $props['sideImage'] = get_setting('customer_register_page_image') ? uploaded_asset(get_setting('customer_register_page_image')) : null;
        $props['sideImageAlt'] = translate('Customer Registration Page Image');
        $props['otpEnabled'] = (bool) addon_is_activated('otp_system');
        $props['recaptchaEnabled'] = get_setting('google_recaptcha') == 1;
        $props['recaptchaSiteKey'] = env('CAPTCHA_KEY');
        $props['social'] = [
            'facebook' => get_setting('facebook_login') == 1,
            'google' => get_setting('google_login') == 1,
            'twitter' => get_setting('twitter_login') == 1,
            'apple' => get_setting('apple_login') == 1,
        ];
        return $props;
    }

    private function authResetPasswordProps(): array
    {
        $props = $this->authCommonProps(translate('Reset Password'));
        $props['heading'] = translate('Reset Password');
        $props['subheading'] = translate('Enter your email address and new password and confirm password.');
        $props['sideImage'] = get_setting('password_reset_page_image') ? uploaded_asset(get_setting('password_reset_page_image')) : null;
        $props['sideImageAlt'] = translate('Password Reset Page Image');
        return $props;
    }}
