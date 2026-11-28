<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Utility\PayfastUtility;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Address;
use App\Models\Carrier;
use App\Models\CombinedOrder;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use App\Utility\PayhereUtility;
use App\Utility\NotificationUtility;
use Session;
use Auth;
use App\Services\InvoicePdfRenderer;
use App\Services\OrderDocumentAccess;
use App\Services\AddressAccess;
use App\Services\CartAddressBinding;
use App\Services\WalletCheckout;
use App\Services\LegacyCheckoutContainment;
use App\Models\Wallet;
use Illuminate\Http\Exceptions\HttpResponseException;

class CheckoutController extends Controller
{
    public function __construct()
    {
        //
    }

    //humza
    public function checkout(Request $request)
    {
        if ($response = LegacyCheckoutContainment::block($request)) {
            return $response;
        }

        $buyer = app(AddressAccess::class)->user($request->user());
        foreach (['address_id', 'shipping_info'] as $sessionKey) {
            if ($request->session()->get($sessionKey)) {
                app(AddressAccess::class)->owned($buyer, $request->session()->get($sessionKey));
            }
        }
        // if ($request->payment_option == null) {
        //     flash(translate('There is no payment option selected.'))->warning();
        //     return redirect()->route('checkout.shipping_info');
        // }
        $user_id = $buyer->getAuthIdentifier();

        $carts = Cart::where('user_id', $user_id)->get();
        $this->cartShippingAddress($carts, $buyer);
        // Perform checks and validations as before...
        $address_id = session()->get('address_id');

        // Store payment option and other necessary data in session for later use
        $request->session()->put('payment_type', 'cart_payment');

        $request->session()->put('payment_option', $request->payment_option); // Store the selected payment option
        if ($request->hasFile('photo')) {
            \Log::info($request->photo);
            $file = $request->file('photo');
            $filename = time() . '.' . $file->getClientOriginalExtension();
            // Store the file in the public disk under 'assets/img/payment'
            $path = $file->storeAs('assets/img/payment', $filename, 'public');
            $photoPath = 'storage/' . $path; // Adjust path for public access
        } else {
            $photoPath = null;
        }
        $request->session()->put('payment_data', [
            'combined_order_id' => $request->session()->get('combined_order_id'),
            'trx_id' => $request->trx_id,
            'photo' => $photoPath,
        ]);
        if ($address_id) {
            foreach ($carts as $cartItem) {
                $cartItem->address_id = $address_id;
                $cartItem->save();
            }
        }
        $carrier_list = [];
        if (get_setting('shipping_type') == 'carrier_wise_shipping') {
            $zone = optional(Cart::where('user_id', $user_id)->first())->address->country->zone_id ?? null;
            if ($zone) {
                $carrier_query = Carrier::query();
                $carrier_query->whereIn('id', function ($query) use ($zone) {
                    $query->select('carrier_id')->from('carrier_range_prices')
                        ->where('zone_id', $zone);
                })->orWhere('free_shipping', 1);
                $carrier_list = $carrier_query->get();
            }
        }
        // Assuming you have a shipping_info field in the session or elsewhere to pass to the view
        $shipping_info = $request->session()->get('shipping_info')
            ? app(AddressAccess::class)->owned($buyer, $request->session()->get('shipping_info')) : null;
        return Inertia::render('Storefront/Checkout/DeliveryInfo', [
            'pageTitle' => translate('Delivery Info'),
            'carts' => $carts->map(fn ($c) => $this->checkoutCartItem($c))->values(),
            'carriers' => $carrier_list->map(static fn ($carrier) => [
                'id' => $carrier->id,
                'name' => $carrier->name,
                'logo' => $carrier->logo ? uploaded_asset($carrier->logo) : null,
                'transitTime' => $carrier->transit_time,
            ])->values(),
            'shippingInfo' => $shipping_info ? [
                'id' => $shipping_info->id,
                'name' => $shipping_info->name,
                'address' => $shipping_info->address,
                'city' => $shipping_info->city->name ?? null,
                'state' => $shipping_info->state->name ?? null,
                'country' => $shipping_info->country->name ?? null,
                'phone' => $shipping_info->phone,
                'postalCode' => $shipping_info->postal_code,
            ] : null,
            'shippingType' => get_setting('shipping_type'),
            'routes' => [
                'storeDelivery' => route('checkout.store_delivery_info'),
                'paymentSelect' => route('checkout.payment_info'),
                'cart' => route('cart'),
            ],
            'labels' => [
                'deliveryInfo' => translate('Delivery Info'),
                'homeDelivery' => translate('Home Delivery'),
                'pickupPoint' => translate('Pickup Point'),
                'carrier' => translate('Carrier'),
                'proceed' => translate('Proceed to Payment'),
                'cart' => translate('Cart'),
                'shippingAddress' => translate('Shipping Address'),
            ],
        ]);
    }

    //check the selected payment gateway and redirect to that controller accordingly
    // public function checkout(Request $request)
    // {
    //     if ($request->payment_option == null) {
    //         flash(translate('There is no payment option selected.'))->warning();
    //         return redirect()->route('checkout.shipping_info');
    //     }
    //     $user_id = Auth::user()->id;

    //     $carts = Cart::where('user_id', $user_id)->get();
    //     // Perform checks and validations as before...
    //     $address_id = session()->get('address_id');
    //     // Store payment option and other necessary data in session for later use
    //     $request->session()->put('payment_type', 'cart_payment');
    //     $request->session()->put('payment_option', $request->payment_option); // Store the selected payment option

    //     if ($request->hasFile('photo')) {
    //         \Log::info($request->photo);
    //         $file = $request->file('photo');
    //         $filename = time() . '.' . $file->getClientOriginalExtension();
    //         // Store the file in the public disk under 'assets/img/payment'
    //         $path = $file->storeAs('assets/img/payment', $filename, 'public');
    //         $photoPath = 'storage/' . $path; // Adjust path for public access
    //     } else {
    //         $photoPath = null;
    //     }
    //     $request->session()->put('payment_data', [
    //         'combined_order_id' => $request->session()->get('combined_order_id'),
    //         'trx_id' => $request->trx_id,
    //         'photo' => $photoPath,
    //     ]);
    //     if ($address_id) {
    //         foreach ($carts as $cartItem) {
    //             $cartItem->address_id = $address_id;
    //             $cartItem->save();
    //         }
    //     }
    //     $carrier_list = [];
    //     if (get_setting('shipping_type') == 'carrier_wise_shipping') {
    //         $zone = optional(Cart::where('user_id', $user_id)->first())->address->country->zone_id ?? null;
    //         if ($zone) {
    //             $carrier_query = Carrier::query();
    //             $carrier_query->whereIn('id', function ($query) use ($zone) {
    //                 $query->select('carrier_id')->from('carrier_range_prices')
    //                     ->where('zone_id', $zone);
    //             })->orWhere('free_shipping', 1);
    //             $carrier_list = $carrier_query->get();
    //         }
    //     }
    //     // Assuming you have a shipping_info field in the session or elsewhere to pass to the view
    //     $shipping_info = Address::find($request->session()->get('shipping_info'));
    //     return view('frontend.delivery_info', compact('carts', 'carrier_list', 'shipping_info'));
    // }
    // public function checkout(Request $request)
    // {
    //     if ($request->payment_option == null) {
    //         flash(translate('There is no payment option is selected.'))->warning();
    //         return redirect()->route('checkout.shipping_info');
    //     }
    //     $carts = Cart::where('user_id', Auth::user()->id)->get();
    //     // Minumum order amount check
    //     if(get_setting('minimum_order_amount_check') == 1){
    //         $subtotal = 0;
    //         foreach ($carts as $key => $cartItem){ 
    //             $product = Product::find($cartItem['product_id']);
    //             $subtotal += cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
    //         }
    //         if ($subtotal < get_setting('minimum_order_amount')) {
    //             flash(translate('You order amount is less than the minimum order amount'))->warning();
    //             return redirect()->route('home');
    //         }
    //     }
    //     // Minumum order amount check end

    //     (new OrderController)->store($request);

    //     if(count($carts) > 0){
    //         Cart::where('user_id', Auth::user()->id)->delete();
    //     }
    //     $request->session()->put('payment_type', 'cart_payment');

    //     $data['combined_order_id'] = $request->session()->get('combined_order_id');
    //     $request->session()->put('payment_data', $data);
    //     if ($request->session()->get('combined_order_id') != null) {
    //         // If block for Online payment, wallet and cash on delivery. Else block for Offline payment
    //         $decorator = __NAMESPACE__ . '\\Payment\\' . str_replace(' ', '', ucwords(str_replace('_', ' ', $request->payment_option))) . "Controller";
    //         if (class_exists($decorator)) {
    //             return (new $decorator)->pay($request);
    //         }
    //         else {
    //             $combined_order = CombinedOrder::findOrFail($request->session()->get('combined_order_id'));
    //             $manual_payment_data = array(
    //                 'name'   => $request->payment_option,
    //                 'amount' => $combined_order->grand_total,
    //                 'trx_id' => $request->trx_id,
    //                 'photo'  => $request->photo
    //             );
    //             foreach ($combined_order->orders as $order) {
    //                 $order->manual_payment = 1;
    //                 $order->manual_payment_data = json_encode($manual_payment_data);
    //                 $order->save();
    //             }
    //             flash(translate('Your order has been placed successfully. Please submit payment information from purchase history'))->success();
    //             return redirect()->route('order_confirmed');
    //         }
    //     }
    // }
    // public function finalizeOrderCheckout(Request $request)
    // {
    //     // Retrieve session data set during the checkout process
    //     $paymentOption = $request->session()->get('payment_option');
    //     $paymentData = $request->session()->get('payment_data');
    //     $userId = Auth::id(); // Simplified retrieval of user ID

    //     // Retrieve carts to ensure there are items to process
    //     $carts = Cart::where('user_id', $userId)->get();
    //     if ($carts->isEmpty()) {
    //         flash(translate('Your cart is empty'))->warning();
    //         return redirect()->route('home');
    //     }

    //     // Validate minimum order amount
    //     $subtotal = $carts->sum(function ($cartItem) {
    //         $product = Product::find($cartItem['product_id']);
    //         return cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
    //     });

    //     if ($this->isOrderAmountBelowMinimum($subtotal)) {
    //         flash(translate('Your order amount is less than the minimum order amount'))->warning();
    //         return redirect()->route('home');
    //     }

    //     // Finalize and store the order
    //     $orderController = new OrderController();
    //     $orderController->store($request);

    //     // Handle the combined order
    //     $combinedOrderId = $this->getOrCreateCombinedOrderId($request, $userId);

    //     // Clear the user's cart after finalizing the order
    //     Cart::where('user_id', $userId)->delete();

    //     // Handle payment details if necessary
    //     $this->finalizePaymentDetails($paymentOption, $paymentData, $combinedOrderId);

    //     // Redirect to the order confirmed page with a success message
    //     flash(translate('Your order has been placed successfully!'))->success();
    //     return redirect()->route('order_confirmed');
    // }

    // private function isOrderAmountBelowMinimum($subtotal)
    // {
    //     if (get_setting('minimum_order_amount_check') == 1) {
    //         $minimumOrderAmount = get_setting('minimum_order_amount');
    //         return $subtotal < $minimumOrderAmount;
    //     }
    //     return false;
    // }

    // private function getOrCreateCombinedOrderId(Request $request, $userId)
    // {
    //     $combinedOrderId = $request->session()->get('combined_order_id');
    //     if (!$combinedOrderId) {
    //         $combinedOrder = CombinedOrder::create([
    //             'user_id' => $userId,
    //             // Add any other necessary fields for the combined order here
    //         ]);
    //         $combinedOrderId = $combinedOrder->id;
    //         $request->session()->put('combined_order_id', $combinedOrderId);
    //     }
    //     return $combinedOrderId;
    // }

    // private function finalizePaymentDetails($paymentOption, $paymentData, $combinedOrderId)
    // {
    //     if (in_array($paymentOption, ['offline_payment', 'bank_transfer', 'jazzcash'])) {
    //         $combinedOrder = CombinedOrder::findOrFail($combinedOrderId);
    //         DB::table('orders')
    //             ->where('combined_order_id', $combinedOrder->id)
    //             ->update([
    //                 'payment_type' => $paymentOption,
    //                 'manual_payment' => 1,
    //                 'manual_payment_data' => json_encode([
    //                     'trx_id' => $paymentData['trx_id'] ?? null,
    //                     'photo' => $paymentData['photo'] ?? null,
    //                 ]),
    //             ]);
    //     }
    // }

    public function updateCheckedStatus(Request $request)
    {
        // Find the cart item and update the checked status
        $cartItem = Cart::find($request->cart_id);
        $cartItem->checked = $request->checked;
        $cartItem->save();

        return response()->json(['message' => 'Checked status updated successfully.']);
    }

    public function finalizeOrderCheckout(Request $request)
    {
        if ($response = LegacyCheckoutContainment::block($request)) {
            return $response;
        }

        $buyer = app(AddressAccess::class)->user($request->user());
        $selectedAddress = $request->filled('selected_address_id')
            ? app(AddressAccess::class)->owned($buyer, $request->selected_address_id) : null;

        // Retrieve session data
        $payment_option = $request->input('payment_method', 'cash_on_delivery');
        abort_unless(in_array($payment_option, ['cash_on_delivery', 'wallet'], true), 422, 'This checkout accepts cash on delivery or wallet only.');
        $request->merge([
            'payment_method' => $payment_option,
            'payment_option' => $payment_option,
        ]);
        $payment_data = $request->session()->get('payment_data');
        $user_id = $buyer->getAuthIdentifier();
        $auth_user = \App\Models\User::find($user_id);

        if (empty($request->phone)) {
            flash(translate('Phone Number Cant be left blank'))->warning();
            return redirect()->back();
        }

        if (is_null($auth_user->phone) || $auth_user->phone === '') {
            $auth_user->phone = $request->phone;
            $auth_user->save(); // prefer save() when modifying fields
        }

        // dd($request);


        // Retrieve the user's cart items
        $carts = Cart::where('user_id', $user_id)->get();
        // dd($user_id, $carts);
        $address_label = '';

        $address_type = $request->delivery_type ?? '';
        if ($address_type == 'personal') {
            $address_label = $request->personal_address_label ?? '(No Label)';
        } else {
            $address_label = $request->address_label ?? '(No Label)';
        }
        $selected_address_id = $selectedAddress ? $selectedAddress->id : null;
        // dd($request);
        $shipping_address = [];

        if (!empty($selected_address_id)) {
            $address = $selectedAddress;
            $state = \App\Models\State::where("id", $address->state_id)->first();
            $country = \App\Models\Country::where("id", $address->country_id)->first();
            $city = \App\Models\City::where('id', $address->city_id)->first();
            $delivery_contact_name = $request->first_name . " " . $request->last_name ?? '-';
            $shipping_address = [
                'name' => $delivery_contact_name,
                'email' => $auth_user->email,
                'phone' => $request->phone,
                'address' => $address->address,
                'city' => $city ? $city->name : '',
                'state' => $state ? $state->name : '',
                'postal_code' => $address->postal_code,
                'country' => $country ? $country->name : '',
                'latitude' => $address->latitude,
                'longitude' => $address->longitude,
                'area' => $address->area ?? null,
                'landmark' => $address->landmark ?? null
            ];
        } else {
            // Create a new address if not selected
            $address = new Address();
            $address->user_id = $user_id;
            $address->address = $request->address ?? '';
            $address->country_id = $request->country_id ?? null;
            $address->state_id = $request->state_id ?? null;
            $address->city_id = $request->city_id ?? null;
            $address->postal_code = $request->postal_code ?? '';
            $address->longitude = $request->longitude ?? null;
            $address->latitude = $request->latitude ?? null;
            $address->phone = $request->phone ?? '';
            $address->set_default = false;
            $address->address_type = $address_type;
            $address->address_label = $address_label;
            $address->address_label = $address_label;
            $address->area = $request->area ?? null;
            $address->landmark = $request->landmark ?? null;
            $address->save();

            $state = \App\Models\State::where("id", $request->state_id)->first();
            $country = \App\Models\Country::where("id", $request->country_id)->first();
            $city = \App\Models\City::where('id', $request->city_id)->first();
            // dd($request, $city);
            $shipping_address = [
                'name' => $request->first_name . " " . $request->last_name,
                'email' => $auth_user->email,
                'phone' => $request->phone,
                'address' => $request->address,
                'city' => $city ? $city->name : '',
                'state' => $state ? $state->name : '',
                'postal_code' => $address->postal_code,
                'country' => $country ? $country->name : '',
                'latitude' => $address->latitude,
                'longitude' => $address->longitude,
                'area' => $address->area ?? null,
                'landmark' => $address->landmark ?? null
            ];
        }

        // Update carts with the address_id
        app(CartAddressBinding::class)->bind($buyer, $address->id, false);
        $request->merge(['shipping_address' => json_encode($shipping_address), 'address_type' => $address_type]);


        // Check if the cart is empty
        if ($carts->isEmpty()) {
            flash(translate('Your cart is empty'))->warning();
            return redirect()->route('home');
        }

        // Validate minimum order amount
        $subtotal = $carts->sum(function ($cartItem) {
            $product = Product::find($cartItem['product_id']);
            return cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
        });

        if (get_setting('minimum_order_amount_check') == 1 && $subtotal < get_setting('minimum_order_amount')) {
            flash(translate('Your order amount is less than the minimum order amount'))->warning();
            return redirect()->route('home');
        }

        // Finalize the order. Wallet spend uses the canonical wallets.amount balance.
        if ($payment_option === 'wallet') {
            try {
                app(WalletCheckout::class)->pay(
                    $buyer,
                    'webwallet:'.bin2hex(random_bytes(16)),
                    null,
                    function () use ($request) {
                        $stored = (new OrderController)->store($request);
                        if ($stored !== true) {
                            throw new HttpResponseException(redirect()->back());
                        }
                        $combinedId = (int) $request->session()->get('combined_order_id');
                        abort_unless($combinedId > 0, 409, 'Order writer did not return a combined order.');

                        return [
                            'result' => true,
                            'combined_order_id' => $combinedId,
                            'message' => 'Order placed successfully',
                        ];
                    },
                    static function () {
                    }
                );
            } catch (HttpResponseException $exception) {
                return $exception->getResponse();
            }
        } else {
            $stored = (new OrderController)->store($request);
            if ($stored !== true) {
                // The order/stock transaction rolled back. Preserve the cart so the
                // buyer can correct inventory or payment issues and retry safely.
                return redirect()->back();
            }
        }

        // Redirect to the order confirmation page
        flash(translate('Your order has been placed successfully!'))->success();
        return redirect()->route('order-received', ['id' => 'BH000' . Session::get('combined_order_id')]);
    }


    public function order_confirmed()
    {
        $orders = CombinedOrder::findOrFail(Session::get('combined_order_id'));
        dd($orders);
        $combined_order = $orders;
        Cart::where('user_id', $orders->user_id)->where('checked', 1)
            ->delete();
        session()->forget(['payment_type', 'payment_option', 'payment_data', 'combined_order_id']);
        return view('frontend.order_confirmed', compact('orders', 'combined_order'));
    }

    public function downloadOrderReceipt($orderId, OrderDocumentAccess $documents, InvoicePdfRenderer $pdf)
    {
        $order = $documents->combined(request()->user(), $orderId);

        return $pdf->download($order, 'backend.invoices.invoice', 'order-receipt.pdf');
    }


    //redirects to this method after a successfull checkout
    // public function finalizeOrderCheckout(Request $request)
    // {
    //     // Retrieve session data
    //     $payment_option = $request->session()->get('payment_option');
    //     $payment_data = $request->session()->get('payment_data');
    //     $user_id = Auth::id();

    //     // Retrieve the user's cart items
    //     $carts = Cart::where('user_id', $user_id)->get();

    //     // Check if the cart is empty
    //     if ($carts->isEmpty()) {
    //         flash(translate('Your cart is empty'))->warning();
    //         return redirect()->route('home');
    //     }

    //     // Validate minimum order amount
    //     $subtotal = $carts->sum(function ($cartItem) {
    //         $product = Product::find($cartItem['product_id']);
    //         return cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
    //     });

    //     if (get_setting('minimum_order_amount_check') == 1 && $subtotal < get_setting('minimum_order_amount')) {
    //         flash(translate('Your order amount is less than the minimum order amount'))->warning();
    //         return redirect()->route('home');
    //     }

    //     // Finalize the order
    //     (new OrderController)->store($request);

    //     // Clear the user's cart
    //     Cart::where('user_id', $user_id)->delete();

    //     // Redirect to the order confirmation page
    //     flash(translate('Your order has been placed successfully!'))->success();
    //     return redirect()->route('order_confirmed');
    // }

    public function checkout_done($combined_order_id, $payment)
    {
        $combined_order = CombinedOrder::findOrFail($combined_order_id);
        foreach ($combined_order->orders as $key => $order) {
            $order = Order::findOrFail($order->id);
            $order->payment_status = 'unpaid';
            $order->payment_details = $payment;
            $order->save();
            calculateCommissionAffilationClubPoint($order);
        }
        Session::put('combined_order_id', $combined_order_id);
        return redirect()->route('order_confirmed');
    }
    public function get_shipping_info(Request $request)
    {
        $buyer = app(AddressAccess::class)->user($request->user());
        $carts = Cart::where('user_id', $buyer->getAuthIdentifier())->get();
        $this->cartShippingAddress($carts, $buyer);
        //        if (Session::has('cart') && count(Session::get('cart')) > 0) {
        if ($carts && count($carts) > 0) {
            $categories = Category::all();
            return Inertia::render('Storefront/Checkout/ShippingInfo', [
                'pageTitle' => translate('Shipping Info'),
                'categories' => $categories->map(static fn ($c) => ['id' => $c->id, 'name' => $c->getTranslation('name')])->values(),
                'carts' => $carts->map(fn ($c) => $this->checkoutCartItem($c))->values(),
                'routes' => [
                    'storeShipping' => route('checkout.store_shipping_infostore'),
                    'cart' => route('cart'),
                ],
                'labels' => [
                    'selectAddress' => translate('Select your shipping address'),
                    'addAddress' => translate('Add New Address'),
                    'proceed' => translate('Proceed'),
                    'cart' => translate('Cart'),
                ],
            ]);
        }
        flash(translate('Your cart is empty'))->success();
        return back();
    }
    // public function store_shipping_info(Request $request)
    // {
    //     if ($request->address_id == null) {
    //         flash(translate("Please add shipping address"))->warning();
    //         return back();
    //     }
    //     $carts = Cart::where('user_id', Auth::user()->id)->get();
    //     if($carts->isEmpty()) {
    //         flash(translate('Your cart is empty'))->warning();
    //         return redirect()->route('home');
    //     }
    //     foreach ($carts as $key => $cartItem) {
    //         $cartItem->address_id = $request->address_id;
    //         $cartItem->save();
    //     }
    //     $carrier_list = array();
    //     if(get_setting('shipping_type') == 'carrier_wise_shipping'){
    //         $zone = \App\Models\Country::where('id',$carts[0]['address']['country_id'])->first()->zone_id;
    //         $carrier_query = Carrier::query();
    //         $carrier_query->whereIn('id',function ($query) use ($zone) {
    //             $query->select('carrier_id')->from('carrier_range_prices')
    //             ->where('zone_id', $zone);
    //         })->orWhere('free_shipping', 1);
    //         $carrier_list = $carrier_query->get();
    //     }

    //     return view('frontend.delivery_info', compact('carts','carrier_list'));
    // }
    public function store_shipping_info(Request $request)
    {
        if ($response = LegacyCheckoutContainment::block($request)) {
            return $response;
        }

        $buyer = app(AddressAccess::class)->user($request->user());
        if ($request->address_id == null) {
            flash(translate("Please add shipping address"))->warning();
            return back();
        }
        $address = app(AddressAccess::class)->owned($buyer, $request->address_id);
        $carts = Cart::where('user_id', $buyer->getAuthIdentifier())->get();
        if ($carts->isEmpty()) {
            flash(translate('Your cart is empty'))->warning();
            return redirect()->route('home');
        }
        app(CartAddressBinding::class)->bind($buyer, $address->id, false);

        $carts = Cart::where('user_id', $buyer->getAuthIdentifier())->get();

        // Filter checked items for calculation
        $checkedCarts = $carts->filter(function ($cartItem) {
            return $cartItem['checked'] == 1;
        });

        // Calculate shipping, taxes, subtotal, and total
        $total = 0;
        $tax = 0;
        $shipping = 0;
        $subtotal = 0;
        session()->put('address_id', $address->id);
        // foreach ($carts as $key => $cartItem) {
        foreach ($checkedCarts as $cartItem) {
            $product = Product::find($cartItem['product_id']);
            $tax += cart_product_tax($cartItem, $product, false) * $cartItem['quantity'];
            $subtotal += cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
            // Assume default shipping type is 'home_delivery' for simplicity
            $cartItem['shipping_type'] = 'home_delivery';
            $cartItem['shipping_cost'] = getShippingCost($carts, $key);
            $shipping += $cartItem['shipping_cost'];
            $cartItem->save();
        }
        $total = $subtotal + $tax + $shipping;
        $shipping_info = $address;
        return Inertia::render('Storefront/Checkout/PaymentSelect', $this->checkoutSummaryProps($carts, $shipping_info, $total));
    }
    public function store_delivery_info(Request $request)
    {
        if ($response = LegacyCheckoutContainment::block($request)) {
            return $response;
        }

        $buyer = app(AddressAccess::class)->user($request->user());
        $carts = Cart::where('user_id', $buyer->getAuthIdentifier())
            ->get();
        if ($carts->isEmpty()) {
            flash(translate('Your cart is empty'))->warning();
            return redirect()->route('home');
        }
        $shipping_info = $this->cartShippingAddress($carts, app(AddressAccess::class)->user($request->user()));
        $total = 0;
        $tax = 0;
        $shipping = 0;
        $subtotal = 0;
        if ($carts && count($carts) > 0) {
            foreach ($carts as $key => $cartItem) {
                $product = Product::find($cartItem['product_id']);
                $tax += cart_product_tax($cartItem, $product, false) * $cartItem['quantity'];
                $subtotal += cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
                if (get_setting('shipping_type') != 'carrier_wise_shipping' || $request['shipping_type_' . $product->user_id] == 'pickup_point') {
                    if ($request['shipping_type_' . $product->user_id] == 'pickup_point') {
                        $cartItem['shipping_type'] = 'pickup_point';
                        $cartItem['pickup_point'] = $request['pickup_point_id_' . $product->user_id];
                    } else {
                        $cartItem['shipping_type'] = 'home_delivery';
                    }
                    $cartItem['shipping_cost'] = 0;
                    if ($cartItem['shipping_type'] == 'home_delivery') {
                        $cartItem['shipping_cost'] = getShippingCost($carts, $key);
                    }
                } else {
                    $cartItem['shipping_type'] = 'carrier';
                    $cartItem['carrier_id'] = $request['carrier_id_' . $product->user_id];
                    $cartItem['shipping_cost'] = getShippingCost($carts, $key, $cartItem['carrier_id']);
                }
                $shipping += $cartItem['shipping_cost'];
                $cartItem->save();
            }
            $total = $subtotal + $tax + $shipping;
            return Inertia::render('Storefront/Checkout/PaymentSelect', $this->checkoutSummaryProps($carts, $shipping_info, $total));
        } else {
            flash(translate('Your Cart was empty'))->warning();
            return redirect()->route('home');
        }
    }
    public function apply_coupon_code(Request $request)
    {
        $buyer = app(AddressAccess::class)->user($request->user());
        $this->cartShippingAddress(Cart::where('user_id', $buyer->getAuthIdentifier())->get(), $buyer);
        $coupon = Coupon::where('code', $request->code)->first();
        $response_message = array();
        if ($coupon != null) {
            if (strtotime(date('d-m-Y')) >= $coupon->start_date && strtotime(date('d-m-Y')) <= $coupon->end_date) {
                if (CouponUsage::where('user_id', Auth::user()->id)->where('coupon_id', $coupon->id)->first() == null) {
                    $coupon_details = json_decode($coupon->details);
                    $carts = Cart::where('user_id', Auth::user()->id)
                        ->where('owner_id', $coupon->user_id)
                        ->get();
                    $coupon_discount = 0;

                    if ($coupon->type == 'cart_base') {
                        $subtotal = 0;
                        $tax = 0;
                        $shipping = 0;
                        foreach ($carts as $key => $cartItem) {
                            $product = Product::find($cartItem['product_id']);
                            $subtotal += cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
                            $tax += cart_product_tax($cartItem, $product, false) * $cartItem['quantity'];
                            $shipping += $cartItem['shipping_cost'];
                        }
                        $sum = $subtotal + $tax + $shipping;
                        if ($sum >= $coupon_details->min_buy) {
                            if ($coupon->discount_type == 'percent') {
                                $coupon_discount = ($sum * $coupon->discount) / 100;
                                if ($coupon_discount > $coupon_details->max_discount) {
                                    $coupon_discount = $coupon_details->max_discount;
                                }
                            } elseif ($coupon->discount_type == 'amount') {
                                $coupon_discount = $coupon->discount;
                            }
                        }
                    } elseif ($coupon->type == 'product_base') {
                        foreach ($carts as $key => $cartItem) {
                            $product = Product::find($cartItem['product_id']);
                            foreach ($coupon_details as $key => $coupon_detail) {
                                if ($coupon_detail->product_id == $cartItem['product_id']) {
                                    if ($coupon->discount_type == 'percent') {
                                        $coupon_discount += (cart_product_price($cartItem, $product, false, false) * $coupon->discount / 100) * $cartItem['quantity'];
                                    } elseif ($coupon->discount_type == 'amount') {
                                        $coupon_discount += $coupon->discount * $cartItem['quantity'];
                                    }
                                }
                            }
                        }
                    }
                    if ($coupon_discount > 0) {
                        Cart::where('user_id', Auth::user()->id)
                            ->where('owner_id', $coupon->user_id)
                            ->update(
                                [
                                    'discount' => $coupon_discount / count($carts),
                                    'coupon_code' => $request->code,
                                    'coupon_applied' => 1
                                ]
                            );
                        $response_message['response'] = 'success';
                        $response_message['message'] = translate('Coupon has been applied');
                    } else {
                        $response_message['response'] = 'warning';
                        $response_message['message'] = translate('This coupon is not applicable to your cart products!');
                    }
                } else {
                    $response_message['response'] = 'warning';
                    $response_message['message'] = translate('You already used this coupon!');
                }
            } else {
                $response_message['response'] = 'warning';
                $response_message['message'] = translate('Coupon expired!');
            }
        } else {
            $response_message['response'] = 'danger';
            $response_message['message'] = translate('Invalid coupon!');
        }
        $carts = Cart::where('user_id', Auth::user()->id)
            ->get();
        $shipping_info = $this->cartShippingAddress($carts, $buyer);
        $returnHTML = view('frontend.partials.cart_summary', compact('coupon', 'carts', 'shipping_info'))->render();
        return response()->json(array('response_message' => $response_message, 'html' => $returnHTML));
    }
    public function remove_coupon_code(Request $request)
    {
        $buyer = app(AddressAccess::class)->user($request->user());
        $this->cartShippingAddress(Cart::where('user_id', $buyer->getAuthIdentifier())->get(), $buyer);
        Cart::where('user_id', Auth::user()->id)
            ->update(
                [
                    'discount' => 0.00,
                    'coupon_code' => '',
                    'coupon_applied' => 0
                ]
            );
        $coupon = Coupon::where('code', $request->code)->first();
        $carts = Cart::where('user_id', Auth::user()->id)
            ->get();
        $shipping_info = $this->cartShippingAddress($carts, $buyer);
        return view('frontend.partials.cart_summary', compact('coupon', 'carts', 'shipping_info'));
    }
    private function checkoutCartItem($cartItem): array
    {
        $product = Product::find($cartItem->product_id);
        return [
            'id' => $cartItem->id,
            'productId' => $cartItem->product_id,
            'name' => $product?->getTranslation('name'),
            'variation' => $cartItem->variation,
            'imageUrl' => $product ? uploaded_asset($product->thumbnail_img) : null,
            'quantity' => (int) $cartItem->quantity,
            'price' => $product ? html_entity_decode(strip_tags((string) cart_product_price($cartItem, $product, true, false)), ENT_QUOTES, 'UTF-8') : null,
            'tax' => $product ? html_entity_decode(strip_tags((string) cart_product_tax($cartItem, $product, true)), ENT_QUOTES, 'UTF-8') : null,
            'shippingCost' => single_price($cartItem->shipping_cost),
            'shippingType' => $cartItem->shipping_type,
            'sellerId' => $product?->user_id,
            'checked' => (int) $cartItem->checked,
        ];
    }

    private function checkoutSummaryProps($carts, $shippingInfo, float $total): array
    {
        $subtotal = 0;
        $tax = 0;
        $shipping = 0;
        $couponDiscount = 0;
        foreach ($carts as $cartItem) {
            $product = Product::find($cartItem->product_id);
            if (! $product) {
                continue;
            }
            $subtotal += cart_product_price($cartItem, $product, false, false) * $cartItem->quantity;
            $tax += cart_product_tax($cartItem, $product, false) * $cartItem->quantity;
            $shipping += $cartItem->shipping_cost;
            if (get_setting('coupon_system') == 1 && $cartItem->coupon_applied == 1) {
                $couponDiscount = $carts->sum('discount');
            }
        }
        return [
            'pageTitle' => translate('Payment'),
            'carts' => $carts->map(fn ($c) => $this->checkoutCartItem($c))->values(),
            'shippingInfo' => $shippingInfo ? [
                'id' => $shippingInfo->id,
                'name' => $shippingInfo->name,
                'address' => $shippingInfo->address,
                'city' => $shippingInfo->city->name ?? null,
                'state' => $shippingInfo->state->name ?? null,
                'country' => $shippingInfo->country->name ?? null,
                'phone' => $shippingInfo->phone,
                'postalCode' => $shippingInfo->postal_code,
            ] : null,
            'summary' => [
                'subtotal' => single_price($subtotal),
                'tax' => single_price($tax),
                'shipping' => single_price($shipping),
                'couponDiscount' => single_price($couponDiscount),
                'total' => single_price($total),
            ],
            'paymentMethods' => [
                ['value' => 'cash_on_delivery', 'label' => translate('Cash on delivery'), 'default' => true],
                ['value' => 'wallet', 'label' => translate('Wallet'), 'default' => false],
            ],
            'walletBalance' => single_price((float) (Wallet::where('user_id', Auth::id())->orderByDesc('id')->value('amount') ?? 0)),
            'routes' => [
                'payment' => route('payment.checkout'),
                'cart' => route('cart'),
                'shippingInfo' => route('checkout.shipping_info'),
                'refreshPaymentActions' => route('checkout.refresh_payment_actions'),
            ],
            'labels' => [
                'orderSummary' => translate('Order Summary'),
                'subtotal' => translate('Subtotal'),
                'tax' => translate('Tax'),
                'shipping' => translate('Shipping'),
                'couponDiscount' => translate('Coupon Discount'),
                'total' => translate('Total'),
                'selectPayment' => translate('Select Payment Option'),
                'payNow' => translate('Pay Now'),
                'cart' => translate('Cart'),
                'shippingAddress' => translate('Shipping Address'),
            ],
        ];
    }

    private function cartShippingAddress($carts, $buyer): ?Address
    {
        $first = null;
        foreach ($carts as $cart) {
            if ($cart->address_id) {
                $address = app(AddressAccess::class)->owned($buyer, $cart->address_id);
                $first ??= $address;
            }
        }

        return $first;
    }

    public function apply_club_point(Request $request)
    {
        if (addon_is_activated('club_point')) {
            $point = $request->point;
            if (Auth::user()->point_balance >= $point) {
                $request->session()->put('club_point', $point);
                flash(translate('Point has been redeemed'))->success();
            } else {
                flash(translate('Invalid point!'))->warning();
            }
        }
        return back();
    }
    public function remove_club_point(Request $request)
    {
        $request->session()->forget('club_point');
        return back();
    }
    // public function order_confirmed()
    // {
    //     dd(Session::get(Session::get('combined_order_id')));
    //     die;

    //     $combined_order = CombinedOrder::findOrFail(Session::get('combined_order_id'));


    //     Cart::where('user_id', $combined_order->user_id)
    //         ->delete();
    //     //Session::forget('club_point');
    //     //Session::forget('combined_order_id');

    //     // foreach($combined_order->orders as $order){
    //     //     NotificationUtility::sendOrderPlacedNotification($order);
    //     // }
    //     session()->forget(['payment_type', 'payment_option', 'payment_data', 'combined_order_id']);
    //     return view('frontend.order_confirmed', compact('combined_order'));
    // }
    public function thank_you(Request $request, $id)
    {
        $id = intval(str_replace('BH', "",  $id));
        // dd($id);
        $order = CombinedOrder::where('id', $id)->first();
        // dd($order);
        return Inertia::render('Storefront/Checkout/ThankYou', [
            'pageTitle' => translate('Thank You'),
            'orderId' => $id,
            'order' => $order ? [
                'id' => $order->id,
                'grandTotal' => single_price($order->grand_total),
                'orders' => $order->orders->map(static fn ($o) => [
                    'code' => $o->code,
                    'grandTotal' => single_price($o->grand_total),
                    'paymentType' => $o->payment_type,
                    'deliveryStatus' => translate(ucfirst(str_replace('_', ' ', $o->delivery_status))),
                ])->values(),
            ] : null,
            'routes' => [
                'home' => route('home'),
                'purchaseHistory' => route('purchase_history.index'),
                'uploadReceipts' => route('orders.uploadReceipts'),
            ],
            'labels' => [
                'success' => translate('Your order has been placed successfully!'),
                'orderId' => translate('Order ID'),
                'grandTotal' => translate('Grand Total'),
                'orderCode' => translate('Order Code'),
                'paymentType' => translate('Payment Type'),
                'deliveryStatus' => translate('Delivery Status'),
                'backToHome' => translate('Back to Home'),
                'viewOrders' => translate('View Orders'),
                'uploadReceipts' => translate('Upload Payment Receipts'),
            ],
        ]);
    }
    public function uploadReceipts(Request $request)
    {
        $request->validate([
            'payment_receipts.*' => 'required|mimes:jpg,jpeg,png,pdf|max:5120'
        ]);

        $uploadedFiles = [];

        if ($request->hasFile('payment_receipts')) {
            foreach ($request->file('payment_receipts') as $file) {
                $path = $file->store('payment_receipts', 'public');
                $uploadedFiles[] = $path;
            }
        }

        // Assuming you're storing the receipts in an order
        $order = CombinedOrder::find($request->order_id);
        $order->payment_receipts = $uploadedFiles;
        $order->save();

        return back()->with('success', 'Receipts uploaded successfully!');
    }
    public function payment_actions(Request $request)
    {
        $address_type = $request->address_type ?? '';
        $addresses = Address::where('user_id', auth()->user()->id)->where('address_type', $address_type)->get();
        $data = [
            'addresses' => $addresses
        ];
        $returnHTML = view('frontend.checkout.inc.place_order', $data)->render();
        return response()->json(array('html' => $returnHTML));
    }
}
