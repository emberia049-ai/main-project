<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Address;
use App\Models\Carrier;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Attribute;
use App\Models\Color;
use App\Models\ProductSellerMap;
use App\Models\Category;
use App\Models\Cart;
use App\Models\Country;
use Auth;
use App\Utility\CartUtility;
use Session;
use Cookie;

class CartController extends Controller
{
    public function index(Request $request)
    {
        if (auth()->user() != null) {
            $user_id = Auth::user()->id;
            if ($request->session()->get('temp_user_id')) {
                Cart::where('temp_user_id', $request->session()->get('temp_user_id'))
                    ->update(
                        [
                            'user_id' => $user_id,
                            'temp_user_id' => null
                        ]
                    );

                Session::forget('temp_user_id');
            }
            $carts = Cart::where('user_id', $user_id)->get();
        } else {
            $temp_user_id = $request->session()->get('temp_user_id');
            $carts = ($temp_user_id != null) ? Cart::where('temp_user_id', $temp_user_id)->get() : [];
        }
        if (count($carts) > 0) {
            $carts->toQuery()->update(['shipping_cost' => 0]);
            $carts = $carts->fresh();
        }

       
        return $this->renderCartView($carts);
    }

    private function renderCartView($carts)
    {
        $carts = collect($carts);
        $activeCarts = $carts->filter(fn ($c) => $c->status == 1)->values();

        $groups = [];
        $subtotal = 0;
        $tax = 0;
        $shipping = 0;
        $couponCode = null;
        $couponDiscount = 0;
        $totalPoint = 0;
        foreach ($carts as $cartItem) {
            $product = get_single_product($cartItem->product_id);
            if (! $product) {
                continue;
            }
            $key = $product->added_by === 'admin' ? 'admin' : (string) $product->user_id;
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'sellerId' => $key,
                    'sellerName' => $key === 'admin' ? null : (get_shop_by_user_id($product->user_id)?->name ?? null),
                    'isAdmin' => $key === 'admin',
                    'items' => [],
                ];
            }
            $stock = $product->stocks->where('variant', $cartItem->variation)->first();
            $groups[$key]['items'][] = [
                'id' => $cartItem->id,
                'productId' => $product->id,
                'name' => $product->getTranslation('name'),
                'variation' => $cartItem->variation,
                'imageUrl' => uploaded_asset($product->thumbnail_img),
                'price' => html_entity_decode(strip_tags((string) cart_product_price($cartItem, $product, true, false)), ENT_QUOTES, 'UTF-8'),
                'tax' => html_entity_decode(strip_tags((string) cart_product_tax($cartItem, $product, true)), ENT_QUOTES, 'UTF-8'),
                'quantity' => (int) $cartItem->quantity,
                'total' => single_price(cart_product_price($cartItem, $product, false) * $cartItem->quantity),
                'status' => (int) $cartItem->status,
                'digital' => (bool) $product->digital,
                'auction' => (bool) $product->auction_product,
                'minQty' => (int) $product->min_qty,
                'maxQty' => (int) ($stock->qty ?? 0),
            ];
            $subtotal += cart_product_price($cartItem, $product, false, false) * $cartItem->quantity;
            $tax += cart_product_tax($cartItem, $product, false) * $cartItem->quantity;
            $shipping += $cartItem->shipping_cost;
            if (get_setting('coupon_system') == 1 && $cartItem->coupon_applied == 1) {
                $couponCode = $cartItem->coupon_code;
                $couponDiscount = $carts->sum('discount');
            }
            if (addon_is_activated('club_point')) {
                $totalPoint += $product->earn_point * $cartItem->quantity;
            }
        }
        foreach ($groups as &$group) {
            $group['allSelected'] = count($group['items']) > 0 && count(array_filter($group['items'], fn ($i) => $i['status'] == 1)) === count($group['items']);
            $group['items'] = array_values($group['items']);
        }
        unset($group);

        $welcomeCoupon = auth()->check() ? ifUserHasWelcomeCouponAndNotUsed() : null;

        return Inertia::render('Storefront/Cart/View', [
            'pageTitle' => translate('Cart'),
            'cartCount' => $carts->count(),
            'groups' => array_values($groups),
            'allSelected' => $carts->count() > 0 && $activeCarts->count() === $carts->count(),
            'summary' => [
                'subtotal' => single_price($subtotal),
                'tax' => single_price($tax),
                'shipping' => single_price($shipping),
                'couponCode' => $couponCode,
                'couponDiscount' => single_price($couponDiscount),
                'clubPoint' => addon_is_activated('club_point') ? sprintf('%02d', $totalPoint) : null,
                'total' => single_price($subtotal + $tax + $shipping - $couponDiscount),
                'minOrderWarning' => (get_setting('minimum_order_amount_check') == 1 && $subtotal < get_setting('minimum_order_amount'))
                    ? translate('Minimum Order Amount') . ' ' . single_price(get_setting('minimum_order_amount'))
                    : null,
            ],
            'welcomeCoupon' => $welcomeCoupon ? [
                'code' => $welcomeCoupon->coupon_code,
                'discount' => $welcomeCoupon->discount_type == 'amount' ? single_price($welcomeCoupon->discount) : $welcomeCoupon->discount . '%',
                'days' => $welcomeCoupon->validation_days,
            ] : null,
            'isCustomer' => auth()->check() && auth()->user()->user_type === 'customer',
            'isLoggedIn' => auth()->check(),
            'routes' => [
                'updateQuantity' => route('cart.updateQuantity'),
                'updateCartStatus' => route('cart.updateCartStatus'),
                'remove' => route('cart.removeFromCart'),
                'applyCoupon' => route('checkout.apply_coupon_code'),
                'removeCoupon' => route('checkout.remove_coupon_code'),
                'checkout' => route('checkout.shipping_info'),
            ],
            'labels' => [
                'selectAll' => translate('Select All'),
                'inhouseProducts' => translate('Inhouse Products'),
                'products' => translate('Products'),
                'variation' => translate('Variation'),
                'price' => translate('Price'),
                'tax' => translate('Tax'),
                'remove' => translate('Remove'),
                'orderSummary' => translate('Order Summary'),
                'totalProducts' => translate('Total Products'),
                'totalClubpoint' => translate('Total Clubpoint'),
                'subtotal' => translate('Subtotal'),
                'totalShipping' => translate('Total Shipping'),
                'couponDiscount' => translate('Coupon Discount'),
                'total' => translate('Total'),
                'couponCode' => translate('Coupon Code'),
                'apply' => translate('Apply'),
                'proceedToCheckout' => translate('Proceed to Checkout'),
                'empty' => translate('Your Cart is empty'),
                'welcomeCoupon' => translate('Welcome Coupon'),
                'discountOnPurchase' => translate('Discount on your Purchase Within'),
                'daysOfRegistration' => translate('days of Registration'),
                'copyCouponCode' => translate('Copy coupon Code'),
                'loginAsCustomer' => translate('Please Login as a customer to apply coupon code.'),
            ],
        ]);
    }

    public function showCartModal(Request $request)
    {
        $product = Product::with(['product_translations', 'stocks.wholesalePrices', 'taxes', 'brand', 'user.shop'])->findOrFail($request->id);

        if ($request->expectsJson()) {
            $choices = collect(json_decode($product->choice_options, true) ?: [])->map(static function (array $choice): array {
                $attribute = Attribute::find($choice['attribute_id'] ?? null);

                return [
                    'attributeId' => (int) ($choice['attribute_id'] ?? 0),
                    'name' => $attribute ? $attribute->getTranslation('name') : translate('Option'),
                    'values' => array_values($choice['values'] ?? []),
                ];
            })->values();

            $colorCodes = array_values(json_decode($product->colors, true) ?: []);
            $colorNames = Color::whereIn('code', $colorCodes)->pluck('name', 'code');
            $photos = array_values(array_filter(explode(',', (string) $product->photos)));
            $sellerShop = $product->added_by === 'seller' && get_setting('vendor_system_activation') == 1
                ? $product->user?->shop
                : null;
            $refundEnabled = addon_is_activated('refund_request');
            $productHref = $product->auction_product == 1
                ? route('auction-product', $product->slug)
                : route('product', $product->slug);
            if (get_setting('homepage_select') === 'megamart' && $product->auction_product != 1) {
                $sellerMap = ProductSellerMap::where('product_id', $product->id)
                    ->where('seller_id', $product->user_id)
                    ->where('source_seller_id', $product->user_id)
                    ->first();
                if ($sellerMap) {
                    $productHref = url('/product/' . $product->slug . '/' . ($sellerMap->encrypted_hash ?? ''));
                }
            }

            return response()->json([
                'id' => $product->id,
                'name' => $product->getTranslation('name'),
                'href' => $productHref,
                'unit' => $product->getTranslation('unit'),
                'imageUrl' => get_image($product->thumbnail),
                'photos' => collect($photos)->map(static fn ($photo): string => uploaded_asset($photo))->values(),
                'description' => html_entity_decode(strip_tags((string) $product->short_description), ENT_QUOTES, 'UTF-8'),
                'brand' => $product->brand ? [
                    'name' => $product->brand->getTranslation('name'),
                    'href' => route('products.brand', $product->brand->slug),
                ] : null,
                'seller' => $sellerShop ? [
                    'name' => $sellerShop->name,
                    'href' => route('shop.visit', $sellerShop->slug),
                    'logoUrl' => $sellerShop->logo ? uploaded_asset($sellerShop->logo) : null,
                ] : null,
                'rating' => (float) $product->rating,
                'reviewCount' => (int) $product->reviews()->where('status', 1)->count(),
                'reviews' => $product->reviews()->where('status', 1)->with('user')->latest()->limit(3)->get()->map(static fn ($review): array => [
                    'reviewer' => $review->custom_reviewer_name ?: ($review->user?->name ?: translate('Marketplace buyer')),
                    'rating' => (int) $review->rating,
                    'comment' => html_entity_decode(strip_tags((string) $review->comment), ENT_QUOTES, 'UTF-8'),
                    'date' => optional($review->created_at)->format('M j, Y'),
                ])->values(),
                'refund' => $refundEnabled ? [
                    'refundable' => (bool) $product->refundable,
                    'policyUrl' => route('returnpolicy'),
                    'note' => $product->refundable && $product->refundNote
                        ? html_entity_decode(strip_tags((string) $product->refundNote->getTranslation('description')), ENT_QUOTES, 'UTF-8')
                        : null,
                ] : null,
                'choices' => $choices,
                'colors' => collect($colorCodes)->map(static fn ($code): array => [
                    'value' => $colorNames[$code] ?? $code,
                    'name' => $colorNames[$code] ?? $code,
                    'hex' => $code,
                ])->values(),
                'minQuantity' => max(1, (int) $product->min_qty),
                'digital' => (bool) $product->digital,
                'showCart' => show_global_cart(),
                'externalUrl' => $product->external_link && ((get_setting('product_external_link_for_seller') == 1 && $product->added_by === 'seller') || $product->added_by !== 'seller')
                    ? $product->external_link
                    : null,
                'externalLabel' => $product->external_link_btn ? translate($product->external_link_btn) : null,
                'totalStock' => (int) $product->stocks->sum('qty'),
                'stockVisibility' => $product->stock_visibility_state,
                'price' => html_entity_decode(strip_tags((string) home_discounted_base_price($product)), ENT_QUOTES, 'UTF-8'),
            ]);
        }

        $detailedProduct = $product;

        $data = [
            'product'=>$product, 
            'detailedProduct' => $detailedProduct,
            'popup_check' => true,
        ];
        return view('frontend.partials.cart.addToCart', $data);
    }

    public function showCartModalAuction(Request $request)
    {
        $product = Product::findOrFail($request->id);
        return view('auction.frontend.addToCartAuction', compact('product'));
    }

    public function addToCart(Request $request)
    {
        $authUser = auth()->user();
        $temp_user_id = session('temp_user_id');
        if($authUser != null) {
            $user_id = $authUser->id;
            $data['user_id'] = $user_id;
            $carts = Cart::where('user_id', $user_id)->get();
        } else {
            
            $data['temp_user_id'] = $temp_user_id;
            $carts = Cart::where('temp_user_id', $temp_user_id)->get();
        }

        $check_auction_in_cart = CartUtility::check_auction_in_cart($carts);
        $product = Product::find($request->id);
        $carts = array();

        if($check_auction_in_cart && $product->auction_product == 0) {
            return array(
                'status' => 0,
                'cart_count' => count($carts),
                'modal_view' => view('frontend.partials.cart.removeAuctionProductFromCart')->render(),
                'nav_cart_view' => view('frontend.partials.cart.cart')->render(),
            );
        }

        $quantity = $request['quantity'];

        if ($quantity < $product->min_qty) {
            return array(
                'status' => 0,
                'cart_count' => count($carts),
                'modal_view' => view('frontend.partials.minQtyNotSatisfied', ['min_qty' => $product->min_qty])->render(),
                'nav_cart_view' => view('frontend.partials.cart.cart')->render(),
            );
        }

        //check the color enabled or disabled for the product
        $str = CartUtility::create_cart_variant($product, $request->all());
        $product_stock = $product->stocks->where('variant', $str)->first();

        if (!$product_stock && !$product->digital) {
            return [
                'status' => 0,
                'cart_count' => 0,
                'modal_view' => view('frontend.partials.outOfStockCart')->render(),
                'nav_cart_view' => view('frontend.partials.cart.cart')->render(),
            ];
        }

        if($authUser != null) {
            $user_id = $authUser->id;
            $cart = Cart::firstOrNew([
                'variation' => $str,
                'user_id' => $user_id,
                'product_id' => $request['id']
            ]);
        } else {
          
            $cart = Cart::firstOrNew([
                'variation' => $str,
                'temp_user_id' => $temp_user_id,
                'product_id' => $request['id']
            ]);
        }

        if ($cart->exists && $product->digital == 0) {
            if ($product->auction_product == 1 && ($cart->product_id == $product->id)) {
                return array(
                    'status' => 0,
                    'cart_count' => count($carts),
                    'modal_view' => view('frontend.partials.cart.auctionProductAlredayAddedCart')->render(),
                    'nav_cart_view' => view('frontend.partials.cart.cart')->render(),
                );
            }
            if ($product_stock->qty < $cart->quantity + $request['quantity']) {
                return array(
                    'status' => 0,
                    'cart_count' => count($carts),
                    'modal_view' => view('frontend.partials.outOfStockCart')->render(),
                    'nav_cart_view' => view('frontend.partials.cart.cart')->render(),
                );
            }
            $quantity = $cart->quantity + $request['quantity'];
        }

        $price = CartUtility::get_price($product, $product_stock, $request->quantity);
        $tax = CartUtility::tax_calculation($product, $price);

        CartUtility::save_cart_data($cart, $product, $price, $tax, $quantity);

        if($authUser != null) {
            $user_id = $authUser->id;
            $carts = Cart::where('user_id', $user_id)->get();
        } else {
         
            $carts = Cart::where('temp_user_id', $temp_user_id)->get();
        }

        return array(
            'status' => 1,
            'cart_count' => count($carts),
            'modal_view' => view('frontend.partials.cart.addedToCart', compact('product', 'cart'))->render(),
            'nav_cart_view' => view('frontend.partials.cart.cart')->render(),
        );
    }

    //removes from Cart
    public function removeFromCart(Request $request)
    {
        Cart::destroy($request->id);
        $authUser = auth()->user();
        if ($authUser != null) {
            $user_id = $authUser->id;
            $carts = Cart::where('user_id', $user_id)->get();
        } else {
            $temp_user_id = $request->session()->get('temp_user_id');
            $carts = Cart::where('temp_user_id', $temp_user_id)->get();
        }

        return array(
            'cart_count' => count($carts),
            'cart_view' => view('frontend.partials.cart.cart_details', compact('carts'))->render(),
            'nav_cart_view' => view('frontend.partials.cart.cart')->render(),
        );
    }

    //updated the quantity for a cart item
    public function updateQuantity(Request $request)
    {
        $cartItem = Cart::findOrFail($request->id);

        if ($cartItem['id'] == $request->id) {
            $product = Product::find($cartItem['product_id']);
            $product_stock = $product->stocks->where('variant', $cartItem['variation'])->first();
            $quantity = $product_stock->qty;
            $price = $product_stock->price;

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

            if ($quantity >= $request->quantity) {
                if ($request->quantity >= $product->min_qty) {
                    $cartItem['quantity'] = $request->quantity;
                }
            }

            if ($product->wholesale_product) {
                $wholesalePrice = $product_stock->wholesalePrices->where('min_qty', '<=', $request->quantity)->where('max_qty', '>=', $request->quantity)->first();
                if ($wholesalePrice) {
                    $price = $wholesalePrice->price;
                }
            }

            $cartItem['price'] = $price;
            $cartItem->save();
        }

        if (auth()->user() != null) {
            $user_id = Auth::user()->id;
            $carts = Cart::where('user_id', $user_id)->get();
        } else {
            $temp_user_id = $request->session()->get('temp_user_id');
            $carts = Cart::where('temp_user_id', $temp_user_id)->get();
        }

        return array(
            'cart_count' => count($carts),
            'cart_view' => view('frontend.partials.cart.cart_details', compact('carts'))->render(),
            'nav_cart_view' => view('frontend.partials.cart.cart')->render(),
        );
    }

    public function updateCartStatus(Request $request)
    {
        $product_ids = $request->product_id;

        if (auth()->user() != null) {
            $user_id = Auth::user()->id;
            $carts = Cart::where('user_id', $user_id)->get();
        } else {
            $temp_user_id = $request->session()->get('temp_user_id');
            $carts = Cart::where('temp_user_id', $temp_user_id)->get();
        }

        $coupon_applied = $carts->toQuery()->where('coupon_applied', 1)->first();
        if($coupon_applied != null){
            $owner_id = $coupon_applied->owner_id;
            $coupon_code = $coupon_applied->coupon_code;
            $user_carts = $carts->toQuery()->where('owner_id', $owner_id)->get();
            $coupon_discount = $user_carts->toQuery()->sum('discount');
            $user_carts->toQuery()->update(
                [
                    'discount' => 0.00,
                    'coupon_code' => '',
                    'coupon_applied' => 0
                ]
            );
        }

        $carts->toQuery()->update(['status' => 0]);
        if($product_ids != null){
            if($coupon_applied != null){
                $active_user_carts = $user_carts->toQuery()->whereIn('product_id', $product_ids)->get();
                if (count($active_user_carts) > 0) {
                    $active_user_carts->toQuery()->update(
                        [
                            'discount' => $coupon_discount / count($active_user_carts),
                            'coupon_code' => $coupon_code,
                            'coupon_applied' => 1
                        ]
                    );
                }
            }

            $carts->toQuery()->whereIn('product_id', $product_ids)->update(['status' => 1]);
        }
        $carts = $carts->fresh();

        return view('frontend.partials.cart.cart_details', compact('carts'))->render();
    }
}
