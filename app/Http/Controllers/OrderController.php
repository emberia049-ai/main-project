<?php

namespace App\Http\Controllers;

use App\Http\Controllers\AffiliateController;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Cart;
use App\Models\Address;
use App\Models\Product;
use App\Models\OrderDetail;
use App\Models\CouponUsage;
use App\Models\Coupon;
use App\Models\User;
use App\Models\CombinedOrder;
use App\Models\SmsTemplate;
use Auth;
use Mail;
use App\Mail\InvoiceEmailManager;
use App\Models\OrdersExport;
use App\Utility\NotificationUtility;
use CoreComponentRepository;
use App\Utility\SmsUtility;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Notification;
use App\Notifications\OrderNotification;
use App\Utility\EmailUtility;
use App\Models\Wallet;
use App\Models\ProductSellerMap;
use App\Models\Category;
use App\Services\CheckoutStock;
use App\Exceptions\StockUnavailable;
use App\Exceptions\CheckoutRejected;

class OrderController extends Controller
{

    public function __construct()
    {
        // Staff Permission Check
        $this->middleware(['permission:view_all_orders|view_inhouse_orders|view_seller_orders|view_pickup_point_orders|view_all_offline_payment_orders'])->only('all_orders');
        $this->middleware(['permission:view_order_details'])->only('show');
        $this->middleware(['permission:delete_order'])->only('destroy','bulk_order_delete');
    }

    // All Orders
    public function all_orders(Request $request)
    {
        CoreComponentRepository::instantiateShopRepository();
    
        $date = $request->date;
        $sort_search = null;
        $delivery_status = null;
        $payment_status = '';
        $order_type = '';
        $authUser = Auth::user();
        $seller_id = !empty($request->seller_id) ? $request->seller_id : null;
        // Fetch only Combined Orders (Main Orders)
        if($seller_id){
            $combinedOrders = CombinedOrder::whereHas(['orders', 'orders.orderdetails'], function ($q) use ($authUser, $seller_id) {
                $seller = User::find($seller_id);
                if ($seller->seller_type == 'brand_partner') {
                    $q->where('source_seller_id', $seller_id);
                }
            
                if ($seller->seller_type == 'seller_partner') {
                    $q->where(function ($q) use ($seller_id) {
                        $q->where('seller_id', $seller_id)
                        ->orWhere('source_seller_id', $seller_id);
                    });
                }
            
                if ($seller->seller_type == 'store_partner') {
                    $q->where('seller_id', $seller_id);
                }
            })->orderBy('id', 'desc');
        } else {
            $combinedOrders = CombinedOrder::whereHas('orders')->orderBy('id', 'desc');
        }


        if ($request->search) {
            $sort_search = $request->search;
            $combinedOrders = $combinedOrders->whereHas('orders', function ($query) use ($sort_search) {
                $query->where('code', 'like', '%' . $sort_search . '%');
            });
        }
        
        if ($request->payment_status != null) {
            $combinedOrders = $combinedOrders->whereHas('orders', function ($query) use ($request) {
                $query->where('payment_status', $request->payment_status);
            });
            $payment_status = $request->payment_status;
        }
    
        if ($request->delivery_status != null) {
            $combinedOrders = $combinedOrders->whereHas('orders', function ($query) use ($request) {
                $query->where('delivery_status', $request->delivery_status);
            });
            $delivery_status = $request->delivery_status;
        }
    
        if ($date != null) {
            $startDate = date('Y-m-d', strtotime(explode(" to ", $date)[0])) . ' 00:00:00';
            $endDate = date('Y-m-d', strtotime(explode(" to ", $date)[1])) . ' 23:59:59';
            $combinedOrders = $combinedOrders->whereHas('orders', function ($query) use ($startDate, $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            });
        }
    
        $combinedOrders = $combinedOrders->paginate(10);
    
        // Load sub-orders (child orders) for each Combined Order
        foreach ($combinedOrders as $combinedOrder) {
            $combinedOrder->sub_orders = Order::where('combined_order_id', $combinedOrder->id)->get();
        }
        $orders = $combinedOrders;
        // dd($orders);
        $unpaid_order_payment_notification = get_notification_type('complete_unpaid_order_payment', 'type');
    
        return view('backend.sales.index', compact('combinedOrders', 'sort_search', 'order_type', 'payment_status', 'delivery_status', 'date', 'unpaid_order_payment_notification', 'orders', 'seller_id'));
    }
    

    public function show($id)
    {
        $combined_order = CombinedOrder::findOrFail(decrypt($id));
        
        $order_shipping_address = json_decode($combined_order->shipping_address);
        $delivery_boys = User::where('user_type', 'delivery_boy')
                ->get();
                
        if(env('DEMO_MODE') != 'On') {
            // $order->viewed = 1;
            $combined_order->save();
        }

        return view('backend.sales.show', compact('combined_order', 'delivery_boys'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            return \DB::transaction(function () use ($request) {
        $carts = Cart::where('user_id', Auth::user()->id)->active()->get();

        if ($carts->isEmpty()) {
            flash(translate('Your cart is empty'))->warning();
            return redirect()->route('home');
        }
        if(empty($request->payment_method)){
            flash(translate('Please choose Payment Method'))->error();
            return redirect()->back();
        }
        app(CheckoutStock::class)->reserve($carts);
        $address = Address::where('id', $carts[0]['address_id'])->first();
        $shippingAddress = !empty($request->shipping_address) ? $request->shipping_address : false;
        if(!$shippingAddress) {

            if ($address != null) {
                $shippingAddress['name']        = $request->first_name." ".$request->last_name;
                $shippingAddress['email']       = Auth::user()->email;
                $shippingAddress['address']     = $address->address;
                $shippingAddress['country']     = $address->country->name;
                $shippingAddress['state']       = $address->state->name;
                $shippingAddress['city']        = $address->city->name;
                $shippingAddress['postal_code'] = $address->postal_code;
                $shippingAddress['phone']       = $request->full_phone;
                if ($address->latitude || $address->longitude) {
                    $shippingAddress['lat_lang'] = $address->latitude . ',' . $address->longitude;
                }

                $shippingAddress = json_encode($shippingAddress);
            }
        }

        $combined_order = new CombinedOrder;
        $combined_order->user_id = Auth::user()->id;
        $combined_order->shipping_address = $shippingAddress;
        $combined_order->payment_method = $request->payment_method;
        $combined_order->payment_transfer_method = $request->payment_transfer_method ?? null; 
        $combined_order->status = 'pending';
        $combined_order->order_type = $request->address_type;
        $combined_order->save();

        $seller_products = array();
        foreach ($carts as $cartItem) {
            $product_ids = array();
            $product = Product::find($cartItem['product_id']);
            if (isset($seller_products[$product->user_id])) {
                $product_ids = $seller_products[$product->user_id];
            }
            array_push($product_ids, $cartItem);
            $seller_products[$product->user_id] = $product_ids;
        }

        foreach ($seller_products as $seller_product) {
            $order = new Order;
            $order->combined_order_id = $combined_order->id;
            $order->user_id = Auth::user()->id;
            $order->shipping_address = $combined_order->shipping_address;
            $order->additional_info = $request->additional_info;
            $order->payment_type = $request->payment_option;
            $order->delivery_viewed = '0';
            $order->payment_status_viewed = '0';
            $order->code = date('Ymd-His') . rand(10, 99);
            $order->date = strtotime('now');
            $order->save();

            $subtotal = 0;
            $tax = 0;
            $shipping = 0;
            $coupon_discount = 0;

            //Order Details Storing
            foreach ($seller_product as $cartItem) {
                $product = Product::find($cartItem['product_id']);

                

                $item_price =discount_in_percentage($product) > 0 ? home_discounted_base_price($product, false)  * $cartItem['quantity'] : home_base_price($product, false) * $cartItem['quantity'] ;
                $subtotal += $item_price;
                $tax +=  cart_product_tax($cartItem, $product, false) * $cartItem['quantity'];
                $coupon_discount += $cartItem['discount'];

                $product_variation = $cartItem['variation'];

                $order_detail = new OrderDetail;
                $order_detail->order_id = $order->id;
                $order_detail->seller_id = $product->user_id;
                $order_detail->product_id = $product->id;
                $order_detail->variation = $product_variation;
                $order_detail->price = $item_price;
                $order_detail->tax = cart_product_tax($cartItem, $product, false) * $cartItem['quantity'];
                $order_detail->shipping_type = $cartItem['shipping_type'];
                $order_detail->product_referral_code = $cartItem['product_referral_code'];
                $order_detail->shipping_cost = $cartItem['shipping_cost'];

                $shipping += $order_detail->shipping_cost;
                //End of storing shipping cost

                $order_detail->quantity = $cartItem['quantity'];

                if (addon_is_activated('club_point')) {
                    $order_detail->earn_point = $product->earn_point;
                }
                $product_seller_map = ProductSellerMap::where('original_skin', $cartItem['skin_code'])->first();
                if( $product_seller_map ) {

                    $order_detail->item_skin = $product_seller_map->original_skin;
                    $order_detail->item_enc_skin = $product_seller_map->encrypted_hash;


                    
                    $source_seller_id = $product_seller_map->source_seller_id ?? null;
                    $seller_id = $product_seller_map->seller_id ?? null;
                    $admin_user = User::where('email', 'admin@bighouz.com')->first();
                    $admin_id = $admin_user->id;

                    $target_cat = Category::where("id",$product->category_id)->first();
                    // dd($target_cat);
                    $admin_commission_type = null;
                    $seller_commission_type = null;
                    
                    $admin_commission_rate = null;
                    $seller_commission_rate = null;
                    $seller_profit_per_amount = null;

                    $brand_profit_amount = null;
                    $seller_profit = null;
                    $admin_profit_per_amount = null;
                    $admin_profit_final_amount = null;
                    $commission = 0;

                    if($target_cat->commission == 1){
                        $commission = 1;
                        $admin_commission_type = $target_cat->commission_rate_type;
                        $seller_commission_type = $target_cat->seller_commission_rate_type;

                        $admin_commission_rate = (float) $target_cat->commision_rate;
                        $seller_commission_rate = (float)  $target_cat->seller_commission_rate;

                    } else {

                        if($product->commission == 1){
                            $commission = 1;
                            $admin_commission_type = $product->admin_commission_type;
                            $seller_commission_type = $product->seller_commission_type;
                            
                            $admin_commission_rate = (float)  $product->admin_commission_rate;
                            $seller_commission_rate = (float)  $product->seller_commission_rate;
                        }
                        

                    }
                    
                    $order_detail->source_seller_id = $source_seller_id;
                    $order_detail->seller_id = $seller_id;
            

                    if($commission ) {
                        
                        if( !empty($admin_commission_type) && !empty($admin_commission_rate)  ){

                            // Calculate admin profit per amount depending on the commission type (percentage or fixed amount)
                            if ($admin_commission_type === 'percentage') {
                                $admin_profit_per_amount = $cartItem['quantity'] *  get_percentage_amount($admin_commission_rate, $item_price);
                            } else {
                                // If it's an amount, use it directly
                                $admin_profit_per_amount =  $cartItem['quantity'] *  $admin_commission_rate;
                            }
                            
                            $brand_profit_amount = $item_price - $admin_profit_per_amount ;
                          
                            // if( $source_seller_id != $seller_id   ){
                                $order_detail->source_seller_profit_per = null ;
                            // }
                            
                            $order_detail->source_seller_profit_amount = $brand_profit_amount;
                            
                            
                            $seller_profit = 0;
                            if ($source_seller_id != $seller_id) {

                                if( !empty($seller_commission_type) && !empty($seller_commission_rate)  ){
                                    // Handle seller commission
                                    if ($seller_commission_type === 'percentage') {
                                        $seller_profit_per_amount = get_percentage_amount($seller_commission_rate, $admin_profit_per_amount);
                                        $seller_profit = (int) ($seller_commission_rate / 100) * $admin_profit_per_amount;
                                    } else {
                                        // If it's a fixed amount, use the fixed value
                                        $seller_profit_per_amount = $seller_commission_rate;
                                        $seller_profit =  (int) $cartItem['quantity'] * $seller_commission_rate; // Fixed amount, so no percentage calculation needed
                                    }
                                }
                            } 
                            
                            // Final admin profit after subtracting seller's profit
                            $admin_profit_final_amount = $admin_profit_per_amount - $seller_profit;

                            //   echo $admin_profit_per_amount." - ".$seller_profit." = ".$admin_profit_final_amount;
                            
                            // Assign final admin profit to order detail
                            $order_detail->admin_profit_per = $admin_commission_type === 'percentage' ? $admin_commission_rate : null;
                            $order_detail->admin_profit_amount = $admin_profit_final_amount;
                            
                            
                            

                        } 
                    }
                    // dd($item_price, $cartItem['quantity'], $brand_profit_amount, $admin_profit_per_amount, $seller_profit, $admin_profit_final_amount, $product_seller_map);
                    

                    // No profit for the seller if they are the same
                    if ($source_seller_id != $seller_id) {
                        $order_detail->seller_profit_per = $seller_commission_type === 'percentage' ? $seller_profit_per_amount  : null;
                        $order_detail->seller_profit_amount = $seller_profit ;
                    }
                }
                // echo "<pre>";

                // print_r($product_seller_map->toArray());
                // print_r($order_detail->toArray());
                
                // echo "</pre>";
                $order_detail->save();

                $product->num_of_sale += $cartItem['quantity'];
                $product->save();

                $order->seller_id = $product->user_id;
                $order->shipping_type = $cartItem['shipping_type'];

                if ($cartItem['shipping_type'] == 'pickup_point') {
                    $order->pickup_point_id = $cartItem['pickup_point'];
                }
                if ($cartItem['shipping_type'] == 'carrier') {
                    $order->carrier_id = $cartItem['carrier_id'];
                }

                if ($product->added_by == 'seller' && $product->user->seller != null) {
                    $seller = $product->user->seller;
                    $seller->num_of_sale += $cartItem['quantity'];
                    $seller->save();
                }

                if (addon_is_activated('affiliate_system')) {
                    if ($order_detail->product_referral_code) {
                        $referred_by_user = User::where('referral_code', $order_detail->product_referral_code)->first();

                        $affiliateController = new AffiliateController;
                        $affiliateController->processAffiliateStats($referred_by_user->id, 0, $order_detail->quantity, 0, 0);
                    }
                }
            }

            $order->grand_total = $subtotal + $tax + $shipping;

            if ($seller_product[0]->coupon_code != null) {
                $order->coupon_discount = $coupon_discount;
                $order->grand_total -= $coupon_discount;

                $coupon_usage = new CouponUsage;
                $coupon_usage->user_id = Auth::user()->id;
                $coupon_usage->coupon_id = Coupon::where('code', $seller_product[0]->coupon_code)->first()->id;
                $coupon_usage->save();
            }

            $combined_order->grand_total += $order->grand_total;

            $order->save();
        }

        // die();

        if($combined_order->payment_method == 'bighouz_wallet'){
            $wallet = auth()->user()->wallets()->first(); // or ->latest()->first() if multiple wallets
            $order_total = $combined_order->grand_total; // assuming 'amount' exists in payment_data
            
            if ($wallet) {
                $deduct_status = \App\Models\Wallet::debit([
                    'wallet_id' => $wallet->id,
                    'amount' => $order_total,
                    'source' => 'order_checkout',
                    'description' => "Payment of PKR $order_total for Order # BH000".$combined_order." has been deducted from wallet",
                    'sourceUserId' => 0,
                    'order_id' => $combined_order->id
                ]);
            
                if (!$deduct_status) {
                    throw new CheckoutRejected('Wallet deduction failed. Check balance.');
                }
            }
        }

        $combined_order->save();

        Cart::where('user_id', Auth::user()->id)->active()->delete();
        $request->session()->put('combined_order_id', $combined_order->id);
        return true;
            }, 3);
        } catch (StockUnavailable|CheckoutRejected $exception) {
            flash(translate($exception->getMessage()))->error();
            return false;
        }
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */


    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        // dd($id);
        $order = CombinedOrder::findOrFail($id);

        if ($order != null) {
            
            foreach($order->orders as $c_order){
                $c_order->commissionHistory()->delete();
                foreach ($c_order->orderDetails as $key => $orderDetail) {
                    try {
                        product_restock($orderDetail);
                    } catch (\Exception $e) {
                    }
    
                    $orderDetail->delete();
                }

                $c_order->delete();

            }
           
            $order->delete();
            flash(translate('Order has been deleted successfully'))->success();
        } else {
            flash(translate('Something went wrong'))->error();
        }
        return back();
    }

    public function bulk_order_delete(Request $request)
    {
        if ($request->id) {
            foreach ($request->id as $order_id) {
                $this->destroy($order_id);
            }
        }

        return 1;
    }

    public function order_details(Request $request)
    {
        $order = Order::findOrFail($request->order_id);
        $order->save();
        return view('seller.order_details_seller', compact('order'));
    }

    public function update_delivery_status(Request $request)
    {
        $order = Order::findOrFail($request->order_id);
        $order->delivery_viewed = '0';
        $order->delivery_status = $request->status;
        $order->save();

        if($request->status == 'delivered'){
            $order->delivered_date = date("Y-m-d H:i:s");
            $order->save();
        }
        
        if ($request->status == 'cancelled' && $order->payment_type == 'wallet') {
            $user = User::where('id', $order->user_id)->first();
            $user->balance += $order->grand_total;
            $user->save();
        }

        // If the order is cancelled and the seller commission is calculated, deduct seller earning
        if($request->status == 'cancelled' && $order->user->user_type == 'seller' && $order->payment_status == 'paid' && $order->commission_calculated == 1){
            $sellerEarning = $order->commissionHistory->seller_earning;
            $shop = $order->shop;
            $shop->admin_to_pay -= $sellerEarning;
            $shop->save();
        }

        if (Auth::user()->user_type == 'seller') {
            foreach ($order->orderDetails->where('seller_id', Auth::user()->id) as $key => $orderDetail) {
                $orderDetail->delivery_status = $request->status;
                $orderDetail->save();

                if ($request->status == 'cancelled') {
                    product_restock($orderDetail);
                }
            }
        } else {
            foreach ($order->orderDetails as $key => $orderDetail) {

                $orderDetail->delivery_status = $request->status;
                $orderDetail->save();

                if ($request->status == 'cancelled') {
                    product_restock($orderDetail);
                }

                if (addon_is_activated('affiliate_system')) {
                    if (($request->status == 'delivered' || $request->status == 'cancelled') &&
                        $orderDetail->product_referral_code
                    ) {

                        $no_of_delivered = 0;
                        $no_of_canceled = 0;

                        if ($request->status == 'delivered') {
                            $no_of_delivered = $orderDetail->quantity;
                        }
                        if ($request->status == 'cancelled') {
                            $no_of_canceled = $orderDetail->quantity;
                        }

                        $referred_by_user = User::where('referral_code', $orderDetail->product_referral_code)->first();

                        $affiliateController = new AffiliateController;
                        $affiliateController->processAffiliateStats($referred_by_user->id, 0, 0, $no_of_delivered, $no_of_canceled);
                    }
                }
            }
        }
        // Delivery Status change email notification to Admin, seller, Customer
        EmailUtility::order_email($order, $request->status);  

        // Delivery Status change SMS notification
        if (addon_is_activated('otp_system') && SmsTemplate::where('identifier', 'delivery_status_change')->first()->status == 1) {
            try {
                SmsUtility::delivery_status_change(json_decode($order->shipping_address)->phone, $order);
            } catch (\Exception $e) {}
        }

        //Send web Notifications to user
        NotificationUtility::sendNotification($order, $request->status);

        //Sends Firebase Notifications to user
        if (get_setting('google_firebase') == 1 && $order->user->device_token != null) {
            $request->device_token = $order->user->device_token;
            $request->title = "Order updated !";
            $status = str_replace("_", "", $order->delivery_status);
            $request->text = " Your order {$order->code} has been {$status}";

            $request->type = "order";
            $request->id = $order->id;
            $request->user_id = $order->user->id;

            NotificationUtility::sendFirebaseNotification($request);
        }


        if (addon_is_activated('delivery_boy')) {
            if (Auth::user()->user_type == 'delivery_boy') {
                $deliveryBoyController = new DeliveryBoyController;
                $deliveryBoyController->store_delivery_history($order);
            }
        }

        return 1;
    }

    public function update_tracking_code(Request $request)
    {
        $order = Order::findOrFail($request->order_id);
        $order->tracking_code = $request->tracking_code;
        $order->save();

        return 1;
    }

    public function update_payment_status(Request $request)
    {
        $order = CombinedOrder::find($request->order_id);
       
        // if (Auth::user()->user_type == 'seller') {
        //     foreach ($order->orderDetails->where('seller_id', Auth::user()->id) as $key => $orderDetail) {
        //         $orderDetail->payment_status = $request->status;
        //         $orderDetail->save();
        //     }
        // } else {
        //     foreach ($order->orderDetails as $key => $orderDetail) {
        //         $orderDetail->payment_status = $request->status;
        //         $orderDetail->save();
        //     }
        // }

        $status = $request->status;
        // foreach ($order->orderDetails as $key => $orderDetail) {
        //     if ($orderDetail->payment_status != 'paid') {
        //         $status = 'unpaid';
        //     }
        // }
        $order->payment_status = $status;
        $order->save();


        // if (
        //     $order->payment_status == 'paid' &&
        //     $order->commission_calculated == 0
        // ) {
        //     calculateCommissionAffilationClubPoint($order);
        // }

        // // Payment Status change email notification to Admin, seller, Customer
        // if($request->status == 'paid'){
        //     EmailUtility::order_email($order, $request->status);  
        // }

        // //Sends Web Notifications to Admin, seller, Customer
        // NotificationUtility::sendNotification($order, $request->status);

        //Sends Firebase Notifications to Admin, seller, Customer
        if (get_setting('google_firebase') == 1 && $order->user->device_token != null) {
            $request->device_token = $order->user->device_token;
            $request->title = "Order updated !";
            $status = str_replace("_", "", $order->payment_status);
            $request->text = " Your order {$order->code} has been {$status}";

            $request->type = "order";
            $request->id = $order->id;
            $request->user_id = $order->user->id;

            NotificationUtility::sendFirebaseNotification($request);
        }

        foreach ($order->orderDetails as $key => $orderDetail) {
           
            // $orderDetail->save();

            if($order->payment_status == 'paid'){
                if ($orderDetail->delivery_status == 'delivered' && $orderDetail->payment_status != 'paid') {
                    // Credit Seller Wallet
                    $seller = \App\Models\User::find($orderDetail->seller_id);
                    if ($seller && $orderDetail->seller_profit_amount > 0) {
                        $seller_Wallet = $seller->wallets()->firstOrCreate([], [
                            'user_id' => $seller->id,
                            'amount' => 0,
                        ]);
                        if ($seller_Wallet) {
                            \App\Models\Wallet::credit([
                                'amount' => ($orderDetail->seller_profit_amount),
                                'user_id' => $seller->id,
                                'wallet_id' => $seller_Wallet->id,
                                'source' => 'system',
                                'description' => 'Seller profit from order detail #' . $orderDetail->id,
                                'sourceUserId' => auth()->id(),
                            ]);
                        }
                    }

                    // Credit Seller Wallet
                    $source_seller = \App\Models\User::find($orderDetail->source_seller_id);
                    if ($source_seller && $orderDetail->source_seller_profit_amount > 0) {
                    
                        $source_seller_Wallet = $source_seller->wallets()->firstOrCreate([], [
                            'user_id' => $source_seller->id,
                            'amount' => 0,
                        ]);
                        if ($source_seller_Wallet) {
                            \App\Models\Wallet::credit([
                                'amount' => $orderDetail->source_seller_profit_amount,
                                'user_id' => $source_seller->id,
                                'wallet_id' => $source_seller_Wallet->id,
                                'source' => 'system',
                                'description' => 'Brand Sale from order detail #' . $orderDetail->id,
                                'sourceUserId' => auth()->id(),
                            ]);
                        }
                    }

                    // Credit Admin Wallet
                    $admin = \App\Models\User::where('user_type', 'admin')->where('email', 'admin@bighouz.com')->first(); // Adjust this condition as needed
                    if ($admin && $orderDetail->admin_profit_amount > 0) {
                        $adminWallet = $admin->wallets()->firstOrCreate([], [
                            'user_id' => $admin->id,
                            'amount' => 0,
                        ]);

                        if ($adminWallet) {
                            \App\Models\Wallet::credit([
                                'amount' => floatval($orderDetail->admin_profit_amount),
                                'user_id' => $admin->id,
                                'wallet_id' => $adminWallet->id,
                                'source' => 'order#' . $order->id,
                                'description' => 'Admin profit from order detail #' . $orderDetail->id,
                                'sourceUserId' => auth()->id(),
                            ]);
                        }
                    }

                    // Mark as paid to avoid reprocessing
                    $orderDetail->payment_status = 'paid';
                    
                }
            }
            
            $orderDetail->save();
        }


        if (addon_is_activated('otp_system') && SmsTemplate::where('identifier', 'payment_status_change')->first()->status == 1) {
            try {
                SmsUtility::payment_status_change(json_decode($order->shipping_address)->phone, $order);
            } catch (\Exception $e) {
            }
        }
        return 1;
    }

    public function assign_delivery_boy(Request $request)
    {
        if (addon_is_activated('delivery_boy')) {

            $order = Order::findOrFail($request->order_id);
            $order->assign_delivery_boy = $request->delivery_boy;
            $order->delivery_history_date = date("Y-m-d H:i:s");
            $order->save();

            $delivery_history = \App\Models\DeliveryHistory::where('order_id', $order->id)
                ->where('delivery_status', $order->delivery_status)
                ->first();

            if (empty($delivery_history)) {
                $delivery_history = new \App\Models\DeliveryHistory;

                $delivery_history->order_id = $order->id;
                $delivery_history->delivery_status = $order->delivery_status;
                $delivery_history->payment_type = $order->payment_type;
            }
            $delivery_history->delivery_boy_id = $request->delivery_boy;

            $delivery_history->save();

            if (env('MAIL_USERNAME') != null && get_setting('delivery_boy_mail_notification') == '1') {
                $array['view'] = 'emails.invoice';
                $array['subject'] = translate('You are assigned to delivery an order. Order code') . ' - ' . $order->code;
                $array['from'] = env('MAIL_FROM_ADDRESS');
                $array['order'] = $order;

                try {
                    Mail::to($order->delivery_boy->email)->queue(new InvoiceEmailManager($array));
                } catch (\Exception $e) {
                }
            }

            if (addon_is_activated('otp_system') && SmsTemplate::where('identifier', 'assign_delivery_boy')->first()->status == 1) {
                try {
                    SmsUtility::assign_delivery_boy($order->delivery_boy->phone, $order->code);
                } catch (\Exception $e) {
                }
            }
        }

        return 1;
    }

    public function orderBulkExport(Request $request)
    {
        if($request->id){
          return Excel::download(new OrdersExport($request->id), 'orders.xlsx');
        }
        return back();
    }

    public function unpaid_order_payment_notification_send(Request $request){
        if($request->order_ids != null){
            $notificationType = get_notification_type('complete_unpaid_order_payment', 'type');
            foreach (explode(",",$request->order_ids) as $order_id) {
                $order = Order::where('id', $order_id)->first();
                $user = $order->user;
                if($notificationType->status == 1 && $order->payment_status == 'unpaid'){
                    $order_notification['order_id']     = $order->id;
                    $order_notification['order_code']   = $order->code;
                    $order_notification['user_id']      = $order->user_id;
                    $order_notification['seller_id']    = $order->seller_id;
                    $order_notification['status']       = $order->payment_status;
                    $order_notification['notification_type_id'] = $notificationType->id;
                    Notification::send($user, new OrderNotification($order_notification));
                }
            }
            flash(translate('Notification Sent Successfully.'))->success();
        }
        else{
            flash(translate('Something went wrong!.'))->warning();
        }
        return back();
    }
}
