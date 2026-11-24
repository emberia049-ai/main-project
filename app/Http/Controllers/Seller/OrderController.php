<?php

namespace App\Http\Controllers\Seller;

use App\Enums\DeliveryStatus;
use App\Models\Order;
use App\Models\ProductStock;
use App\Models\SmsTemplate;
use App\Models\User;
use App\Utility\NotificationUtility;
use App\Utility\SmsUtility;
use Illuminate\Http\Request;
use App\Models\OrdersExport;
use App\Utility\EmailUtility;
use Maatwebsite\Excel\Facades\Excel;
use Auth;
use DB;
use Inertia\Inertia;
use App\Services\DeliveryEarning;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource to seller.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $authUser = Auth::user();
        $query = $this->restrictToSeller(
            Order::with('orderDetails.product.main_category')->orderBy('id', 'desc'),
            $authUser
        );

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }
    
        if ($request->filled('delivery_status')) {
            $query->where('delivery_status', $request->delivery_status);
        }
    
        if ($request->filled('search')) {
            $query->where('code', 'like', '%' . $request->search . '%');
        }
        
        // Filtering by Product's Main Category (Using Relationship)
        if ($request->filled('category_id')) {
            if(!empty($request->category_id) ) {
                $query->whereHas('orderdetails.product.main_category', function ($q) use ($request) {
                    $q->where('id', $request->category_id); // Filter by category ID
                });
            }
        }
    
        $orders = $query->paginate(15);
    
        // Mark all orders as viewed in one query instead of looping
        Order::whereIn('id', $orders->pluck('id'))->update(['viewed' => 1]);
    
        return Inertia::render('Seller/Orders/Index', [
            'pageTitle' => translate('Orders'),
            'filters' => [
                'paymentStatus' => $request->payment_status,
                'deliveryStatus' => $request->delivery_status,
                'search' => $request->search,
                'category' => $request->category_id,
            ],
            'categories' => get_seller_category_preferences()->map(static fn ($category): array => [
                'id' => $category->id, 'name' => $category->getTranslation('name'),
            ])->values()->all(),
            'orders' => collect($orders->through(fn ($order): array => $this->serializeOrderRow($order, $authUser))->items())->values(),
            'pagination' => [
                'links' => $orders->linkCollection()->map(static fn ($link): array => [
                    'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'url' => $link['url'], 'active' => (bool) $link['active'],
                ])->values(),
            ],
            'sellerType' => $authUser->seller_type,
            'routes' => [
                'bulkExport' => route('seller.order-bulk-export'),
            ],
            'labels' => array_map(static fn ($v): string => translate($v), [
                'bulkAction' => 'Bulk Action', 'export' => 'Export', 'category' => 'Category', 'paymentStatus' => 'Payment Status',
                'paid' => 'Paid', 'unpaid' => 'Unpaid', 'deliveryStatus' => 'Deliver Status', 'pending' => 'Pending', 'confirmed' => 'Confirmed',
                'onTheWay' => 'On The Way', 'delivered' => 'Delivered', 'searchPlaceholder' => 'Type Order No. & hit Enter', 'orderNo' => 'Order #',
                'product' => 'Product', 'quantity' => 'Quantity', 'customer' => 'Customer', 'price' => 'Price', 'yourSale' => 'Your Sale',
                'profit' => 'Profit', 'platformFee' => 'Platform Fee', 'options' => 'Options', 'guest' => 'Guest', 'pos' => 'POS',
                'orderDetails' => 'Order Details', 'downloadInvoice' => 'Download Invoice', 'thermalPrinter' => 'Thermal Printer',
                'empty' => 'No orders found', 'pagination' => 'Order pages',
            ]),
        ]);
    }
    

    public function show($id)
    {
        $order = $this->restrictToSeller(Order::query(), Auth::user())->findOrFail(decrypt($id));
        $order_shipping_address = json_decode($order->shipping_address);
        $delivery_boys = User::where('city', $order_shipping_address->city)
            ->where('user_type', 'delivery_boy')
            ->get();

        $order->viewed = 1;
        $order->save();
        return Inertia::render('Seller/Orders/Show', [
            'pageTitle' => translate('Order Details').' - BHP0000'.$order->id,
            'order' => $this->serializeOrderDetail($order, auth()->user()),
            'deliveryBoys' => $delivery_boys->map(static fn ($boy): array => ['id' => $boy->id, 'name' => $boy->name])->values()->all(),
            'routes' => [
                'orders' => route('seller.orders.index'),
                'invoiceDownload' => route('seller.invoice.download', $order->id),
                'updateDeliveryStatus' => route('seller.orders.update_delivery_status'),
            ],
            'labels' => array_map(static fn ($v): string => translate($v), [
                'backToOrders' => 'Orders', 'customer' => 'Customer', 'email' => 'Email', 'phone' => 'Phone',
                'shippingAddress' => 'Shipping Address', 'billingAddress' => 'Billing Address', 'paymentStatus' => 'Payment Status',
                'deliveryStatus' => 'Delivery Status', 'paid' => 'Paid', 'unpaid' => 'Unpaid', 'pending' => 'Pending', 'confirmed' => 'Confirmed',
                'pickedUp' => 'Picked Up', 'onTheWay' => 'On The Way', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled',
                'grandTotal' => 'Grand Total', 'subtotal' => 'Subtotal', 'tax' => 'Tax', 'shipping' => 'Shipping', 'discount' => 'Discount',
                'product' => 'Product', 'quantity' => 'Quantity', 'price' => 'Price', 'total' => 'Total',
                'orderSummary' => 'Order Summary', 'orderItems' => 'Order Items', 'guest' => 'Guest', 'emptyItems' => 'No items found',
                'advanceDelivery' => 'Advance delivery', 'markDelivered' => 'Mark delivered',
                'variation' => 'Variation', 'itemDeliveryStatus' => 'Delivery', 'itemPaymentStatus' => 'Payment',
            ]),
        ]);
    }

    private function serializeOrderRow($order, $authUser): array
    {
        $detail = $order->orderDetails->first();
        $product = $detail?->product;
        $sellerType = $authUser->seller_type;
        return [
            'id' => $order->id,
            'code' => 'BHP0000'.$order->id,
            'showUrl' => route('seller.orders.show', encrypt($order->id)),
            'invoiceUrl' => route('seller.invoice.download', $order->id),
            'thermalUrl' => ($order->order_from === 'pos' && addon_is_activated('pos_system')) ? route('seller.invoice.thermal_printer', $order->id) : null,
            'isPos' => $order->order_from === 'pos' && addon_is_activated('pos_system'),
            'productName' => $product?->getTranslation('name'),
            'productImage' => $product?->thumbnail_img ? uploaded_asset($product->thumbnail_img) : null,
            'category' => $product?->main_category?->getTranslation('name'),
            'skin' => $detail?->item_enc_skin,
            'quantity' => $detail?->quantity,
            'customer' => $order->user_id ? optional($order->user)->name : translate('Guest').' ('.$order->guest_id.')',
            'price' => $product ? home_base_price($product) : null,
            'sale' => $this->orderSaleCell($detail, $sellerType, $authUser),
            'profit' => $this->orderProfitCell($detail, $sellerType, $authUser),
            'platformFee' => $this->orderFeeCell($detail, $sellerType, $authUser),
            'deliveryStatus' => $order->delivery_status,
            'deliveryStatusLabel' => translate(ucfirst(str_replace('_', ' ', (string) $order->delivery_status))),
        ];
    }

    private function orderSaleCell($detail, string $sellerType, $authUser): ?array
    {
        if (! $detail) { return null; }
        if ($sellerType === 'brand_partner') {
            return ['amount' => single_price($detail->source_seller_profit_amount)];
        }
        if ($sellerType === 'seller_partner') {
            if ($authUser->id == $detail->source_seller_id) {
                return ['amount' => single_price($detail->source_seller_profit_amount / max(1, $detail->quantity)), 'quantity' => $detail->quantity, 'total' => single_price($detail->source_seller_profit_amount)];
            }
            return ['amount' => empty($detail->seller_profit_amount) ? single_price($detail->source_seller_profit_amount) : '-'];
        }
        return ['amount' => '-'];
    }

    private function orderProfitCell($detail, string $sellerType, $authUser): ?array
    {
        if (! $detail || ($sellerType !== 'seller_partner' && $sellerType !== 'store_partner')) { return ['amount' => '-']; }
        if ($authUser->id != $detail->source_seller_id) {
            return ['amount' => $detail->seller_profit_amount > 0 ? single_price($detail->seller_profit_amount) : '-', 'percent' => $detail->seller_profit_per];
        }
        return ['amount' => '-'];
    }

    private function orderFeeCell($detail, string $sellerType, $authUser): ?array
    {
        if (! $detail) { return null; }
        if ($authUser->id == $detail->source_seller_id) {
            return ['amount' => single_price($detail->admin_profit_amount), 'quantity' => $detail->quantity, 'total' => single_price($detail->admin_profit_amount * $detail->quantity), 'percent' => $detail->admin_profit_per];
        }
        if ($sellerType !== 'store_partner') {
            return ['amount' => empty($detail->seller_profit_amount) ? '- '.single_price($detail->admin_profit_amount) : '-', 'percent' => $detail->admin_profit_per];
        }
        return null;
    }

    private function serializeOrderDetail($order, $authUser): array
    {
        $shipping = is_array($order->shipping_address) ? $order->shipping_address : json_decode((string) $order->shipping_address, true);
        $address = $shipping ? trim(($shipping['address'] ?? '').', '.($shipping['city'] ?? '').', '.($shipping['country'] ?? '')) : null;
        $items = $order->orderDetails->map(static fn ($detail): array => [
            'id' => $detail->id,
            'productName' => $detail->product?->getTranslation('name'),
            'productImage' => $detail->product?->thumbnail_img ? uploaded_asset($detail->product->thumbnail_img) : null,
            'variation' => $detail->variation,
            'quantity' => $detail->quantity,
            'price' => single_price($detail->price),
            'tax' => single_price($detail->tax),
            'total' => single_price($detail->price * $detail->quantity + $detail->tax),
            'deliveryStatus' => $detail->delivery_status,
            'paymentStatus' => $detail->payment_status,
        ])->values()->all();
        return [
            'id' => $order->id,
            'code' => 'BHP0000'.$order->id,
            'customer' => $order->user_id ? optional($order->user)->name : translate('Guest').' ('.$order->guest_id.')',
            'email' => optional($order->user)->email,
            'phone' => $shipping['phone'] ?? null,
            'shippingAddress' => $address,
            'billingAddress' => $address,
            'paymentStatus' => $order->payment_status,
            'deliveryStatus' => $order->delivery_status,
            'nextDeliveryStatus' => $this->nextForwardDeliveryStatus($order->delivery_status),
            'paymentMethod' => $order->payment_method,
            'grandTotal' => single_price($order->grand_total),
            'subtotal' => single_price($order->orderDetails->sum(fn ($detail) => $detail->price * $detail->quantity)),
            'tax' => single_price($order->orderDetails->sum('tax')),
            'shippingCost' => single_price($order->shipping_cost ?? 0),
            'discount' => single_price($order->coupon_discount ?? 0),
            'createdAt' => optional($order->created_at)->format('d M, Y h:i A'),
            'items' => $items,
        ];
    }

    // Update Delivery Status
    public function update_delivery_status(Request $request, DeliveryEarning $deliveryEarning)
    {   
        $authUser = Auth::user();
        $request->validate([
            'order_id' => ['required', 'integer'],
            'status' => ['required', 'in:pending,confirmed,picked_up,on_the_way,delivered,cancelled'],
        ]);
        $order = Order::query()
            ->whereHas('orderDetails', fn ($query) => $query->where('seller_id', $authUser->id))
            ->findOrFail($request->order_id);

        $current = DeliveryStatus::tryFromLoose((string) $order->delivery_status);
        $sellerMayDeliverConfirmed = $current === DeliveryStatus::Confirmed && $request->status === DeliveryStatus::Delivered->value;
        if ($current === null || (!$current->canTransitionTo((string) $request->status) && !$sellerMayDeliverConfirmed)) {
            abort(422, 'This delivery status change is not allowed.');
        }

        if($request->status == 'delivered' && !$sellerMayDeliverConfirmed){
            $order = $deliveryEarning->deliver((int) $order->id, $authUser);
        } else {
            $order->delivery_viewed = '0';
            $order->delivery_status = $request->status;
            $order->save();
        }

        if ($request->status == 'cancelled' && $order->payment_type == 'wallet') {
            $user = User::where('id', $order->user_id)->first();
            $user->balance += $order->grand_total;
            $user->save();
        }

        // If the order is cancelled and the seller commission is calculated, deduct seller earning
        if($request->status == 'cancelled' && $order->payment_status == 'paid' && $order->commission_calculated == 1){
            $sellerEarning = $order->commissionHistory->seller_earning;
            $shop = $order->shop;
            $shop->admin_to_pay -= $sellerEarning;
            $shop->save();
        }

        foreach ($order->orderDetails->where('seller_id', $authUser->id) as $key => $orderDetail) {
            $orderDetail->delivery_status = $request->status;
            // $orderDetail->save();

            $orderDetail->save();
            if ($request->status == 'cancelled') {
                product_restock($orderDetail);
            }
        }


        


        $combinedOrder = $order->combinedOrder; // This gets the related model

        if ($combinedOrder) {
            $statusWeights = [
                'pending'    => 1,
                'confirmed'  => 2,
                'picked_up'  => 3,
                'on_the_way' => 4,
                'delivered'  => 5,
            ];

            $orders = $combinedOrder->orders()->pluck('delivery_status')->toArray();

            // Convert all statuses to weights
            $weights = array_map(function ($status) use ($statusWeights) {
               
                return $statusWeights[$status] ?? 1;
            }, $orders);

            // Get the minimum status weight (i.e. the lowest progressed order)
            $minWeight = min($weights);

            // Now filter all statuses that are <= this minWeight
            // and then pick the **highest common status**
            $highestCommonStage = $minWeight;

            $reverseMap = array_flip($statusWeights);
            $new_status = $reverseMap[$highestCommonStage] ?? 'pending';
           
            $combinedOrder->status = $new_status;
            // dd($new_status);
            $combinedOrder->save();
        }
        
        // // Delivery Status change email notification to Admin, seller, Customer
        // EmailUtility::order_email($order, $request->status); 


        // Delivery Status change SMS notification
        if (addon_is_activated('otp_system') && SmsTemplate::where('identifier', 'delivery_status_change')->first()->status == 1) {
            try {
                SmsUtility::delivery_status_change(json_decode($order->shipping_address)->phone, $order);
            } catch (\Exception $e) {}
        }

        //Sends Web Notifications to user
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
            if ($authUser->user_type == 'delivery_boy') {
                $deliveryBoyController = new DeliveryBoyController;
                $deliveryBoyController->store_delivery_history($order);
            }
        }

        return 1;
    }

    private function restrictToSeller($query, $authUser)
    {
        return $query->whereHas('orderDetails', function ($detail) use ($authUser) {
            if ($authUser->seller_type === 'brand_partner') {
                $detail->where('source_seller_id', $authUser->id);
                return;
            }
            if ($authUser->seller_type === 'seller_partner') {
                $detail->where(function ($owned) use ($authUser) {
                    $owned->where('seller_id', $authUser->id)->orWhere('source_seller_id', $authUser->id);
                });
                return;
            }
            $detail->where('seller_id', $authUser->id);
        });
    }

    private function nextForwardDeliveryStatus(?string $status): ?string
    {
        $current = DeliveryStatus::tryFromLoose($status);
        if ($current === null) {
            return null;
        }

        foreach ($current->allowedTransitions() as $candidate) {
            if ($candidate !== DeliveryStatus::Cancelled) {
                return $candidate->value;
            }
        }

        return null;
    }

    // Update Payment Status
    public function update_payment_status(Request $request, DeliveryEarning $deliveryEarning)
    {
        $order = Order::findOrFail($request->order_id);
        $wasUnpaid = $order->payment_status !== 'paid';
        $order->payment_status_viewed = '0';
        $order->save();

        foreach ($order->orderDetails->where('seller_id', Auth::user()->id) as $key => $orderDetail) {
            $orderDetail->payment_status = $request->status;
            $orderDetail->save();
        }
        
        $status = 'paid';
        foreach ($order->orderDetails as $key => $orderDetail) {
            if ($orderDetail->payment_status != 'paid') {
                $status = 'unpaid';
            }
        }
        $order->payment_status = $status;
        $order->save();


        if ($order->payment_status == 'paid' && $order->commission_calculated == 0) {
            calculateCommissionAffilationClubPoint($order);
        }

        if ($wasUnpaid && $order->payment_status === 'paid') {
            foreach ($order->orderDetails->where('seller_id', Auth::user()->id) as $orderDetail) {
                if ($orderDetail->delivery_status === 'delivered') {
                    $deliveryEarning->releaseDetail((int) $order->id, (int) $orderDetail->id, Auth::user());
                }
            }
        }

        // Payment Status change email notification to Admin, seller, Customer
        if($request->status == 'paid'){
            EmailUtility::order_email($order, $request->status);  
        }

        //Sends Firebase Notifications to Admin, seller, Customer
        NotificationUtility::sendNotification($order, $request->status);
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


        if (addon_is_activated('otp_system') && SmsTemplate::where('identifier', 'payment_status_change')->first()->status == 1) {
            try {
                SmsUtility::payment_status_change(json_decode($order->shipping_address)->phone, $order);
            } catch (\Exception $e) {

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

}
