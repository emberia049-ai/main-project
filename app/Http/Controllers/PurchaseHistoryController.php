<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CombinedOrder;
use DB;
use Auth;
use App\Models\Order;
use App\Models\Upload;
use App\Models\Product;
use App\Utility\CartUtility;
use App\Utility\EmailUtility;
use App\Services\OrderCancellationService;
use Illuminate\Validation\ValidationException;
use Cookie;
use Carbon\Carbon;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\URL;

class PurchaseHistoryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $combined_orders = CombinedOrder::with('orders')->where('user_id', Auth::user()->id)->whereIn('status', ['delivered', 'completed'])->orderBy('created_at', 'desc')->paginate(10);

        return Inertia::render('Customer/Orders/PurchaseHistory', [
            'pageTitle' => translate('Purchase History'),
            'refundHistoryUrl' => route('customer.refunds.index'),
            'refundHistoryLabel' => 'Refund requests',
            'orders' => $this->combinedOrderRows($combined_orders),
            'pagination' => ['links' => $this->paginationLinks($combined_orders)],
            'labels' => $this->orderListLabels(),
            'variant' => 'history',
        ]);
    }
    public function customerorders()
    {
        $combined_orders = CombinedOrder::with('orders')->where('user_id', Auth::user()->id)->where('status', 'pending')->orderBy('created_at', 'desc')->paginate(10);

        return Inertia::render('Customer/Orders/Index', [
            'pageTitle' => translate('Orders'),
            'refundHistoryUrl' => route('customer.refunds.index'),
            'refundHistoryLabel' => 'Refund requests',
            'notice' => session('success'),
            'orders' => $this->combinedOrderRows($combined_orders, true),
            'pagination' => ['links' => $this->paginationLinks($combined_orders)],
            'labels' => $this->orderListLabels(),
            'variant' => 'pending',
        ]);
    }

    public function digital_index()
    {
        $orders = DB::table('orders')
            ->orderBy('code', 'desc')
            ->join('order_details', 'orders.id', '=', 'order_details.order_id')
            ->join('products', 'order_details.product_id', '=', 'products.id')
            ->where('orders.user_id', Auth::user()->id)
            ->where('products.digital', '1')
            ->where('order_details.payment_status', 'paid')
            ->select('order_details.id')
            ->paginate(15);

        $items = collect($orders->items())->map(function ($row) {
            $detail = get_order_details($row->id);
            $product = $detail->product;
            return [
                'id' => $detail->id,
                'productName' => $product?->getTranslation('name'),
                'productSlug' => $product?->slug,
                'thumbnail' => $product ? uploaded_asset($product->thumbnail_img) : static_asset('assets/img/placeholder.jpg'),
                'downloadUrl' => $product ? route('digital-products.download', encrypt($product->id)) : null,
            ];
        })->values()->all();

        return Inertia::render('Customer/Orders/Digital', [
            'pageTitle' => translate('Download Your Products'),
            'orders' => $items,
            'pagination' => ['links' => $this->paginationLinks($orders)],
            'labels' => [
                'product' => translate('Product'),
                'option' => translate('Option'),
                'download' => translate('Download'),
                'pagination' => translate('Pagination'),
            ],
        ]);
    }

    public function purchase_history_details($id)
    {
        $buyer = request()->user();
        abort_unless(
            $buyer && $buyer->user_type === 'customer'
                && $buyer->getAuthIdentifier() !== null && !$buyer->banned,
            403
        );

        try {
            $orderId = decrypt($id);
        } catch (DecryptException $exception) {
            abort(404);
        }

        abort_unless(
            (is_int($orderId) || is_string($orderId))
                && filter_var($orderId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false,
            404
        );

        $order = Order::where('user_id', $buyer->getAuthIdentifier())->findOrFail($orderId);
        if(env('DEMO_MODE') != 'On'){            
            $order->delivery_viewed = 1;
            $order->payment_status_viewed = 1;
            $order->save();
        }
        return Inertia::render('Customer/Orders/Details', [
            'pageTitle' => translate('Order id') . ': ' . $order->code,
            'order' => $this->orderPayload($order),
            'labels' => $this->orderDetailLabels(),
            'flags' => [
                'refundAddon' => (bool) addon_is_activated('refund_request'),
                'offlinePaymentAddon' => (bool) addon_is_activated('offline_payment'),
            ],
            'routes' => [
                'rePayment' => route('order.re_payment'),
                'offlineRePaymentModal' => $this->getOfflineRePaymentRoute(),
                'productReviewModal' => route('product_review_modal'),
            ],
        ]);
    }

    public function download(Request $request)
    {
        $product = Product::findOrFail(decrypt($request->id));
        $downloadable = false;
        foreach (Auth::user()->orders as $key => $order) {
            foreach ($order->orderDetails as $key => $orderDetail) {
                if ($orderDetail->product_id == $product->id && $orderDetail->payment_status == 'paid') {
                    $downloadable = true;
                    break;
                }
            }
        }
        if ($downloadable) {
            $upload = Upload::findOrFail($product->file_name);
            if (env('FILESYSTEM_DRIVER') == "s3") {
                return \Storage::disk('s3')->download($upload->file_name, $upload->file_original_name . "." . $upload->extension);
            } else {
                if (file_exists(base_path('public/' . $upload->file_name))) {
                    return response()->download(base_path('public/' . $upload->file_name));
                }
            }
        } else {
            flash(translate('You cannot download this product.'))->success();
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function order_cancel($id)
    {
        $order = Order::where('id', $id)->where('user_id', auth()->user()->id)->first();
        if ($order && ($order->delivery_status == 'pending' && $order->payment_status == 'unpaid')) {
            try {
                $cancelled = app(OrderCancellationService::class)->cancel((int) $order->id);
            } catch (ValidationException $exception) {
                $cancelled = false;
            }

            if ($cancelled) {
                // Order cancellation notification to Customer, Seller, & Admin
                EmailUtility::order_email($order, 'cancelled');

                flash(translate('Order has been canceled successfully'))->success();
            } else {
                flash(translate('Something went wrong'))->error();
            }
        } else {
            flash(translate('Something went wrong'))->error();
        }

        return back();
    }

    public function re_order($id)
    {
        $user_id = Auth::user()->id;

        // if Cart has auction product check
        $carts = Cart::where('user_id', $user_id)->get();
        foreach ($carts as $cartItem) {
            $cart_product = Product::where('id', $cartItem['product_id'])->first();
            if ($cart_product->auction_product == 1) {
                flash(translate('Remove auction product from cart to add products.'))->error();
                return back();
            }
        }

        $order = Order::findOrFail(decrypt($id));
        $success_msgs = [];
        $failed_msgs = [];
        $data['user_id'] = $user_id;
        foreach ($order->orderDetails as $key => $orderDetail) {
            $product = $orderDetail->product;

            if (
                !$product || $product->published == 0 ||
                $product->approved == 0 || ($product->wholesale_product && !addon_is_activated("wholesale"))
            ) {
                array_push($failed_msgs, translate('An item from this order is not available now.'));
                continue;
            }

            if ($product->auction_product == 0) {

                // If product min qty is greater then the ordered qty, then update the order qty 
                $order_qty = $orderDetail->quantity;
                if ($product->digital == 0 && $order_qty < $product->min_qty) {
                    $order_qty = $product->min_qty;
                }

                $cart = Cart::firstOrNew([
                    'variation' => $orderDetail->variation,
                    'user_id' => auth()->user()->id,
                    'product_id' => $product->id
                ]);

                $product_stock = $product->stocks->where('variant', $orderDetail->variation)->first();
                if ($product_stock) {
                    $quantity = 1;
                    if ($product->digital != 1) {
                        $quantity = $product_stock->qty;
                        if ($quantity > 0) {
                            if ($cart->exists) {
                                $order_qty = $cart->quantity + $order_qty;
                            }
                            //If order qty is greater then the product stock, set order qty = current product stock qty
                            $quantity = $quantity >= $order_qty ? $order_qty : $quantity;
                        } else {
                            array_push($failed_msgs, $product->getTranslation('name') . ' ' . translate(' is stock out.'));
                            continue;
                        }
                    }
                    $price = CartUtility::get_price($product, $product_stock, $quantity);
                    $tax = CartUtility::tax_calculation($product, $price);

                    CartUtility::save_cart_data($cart, $product, $price, $tax, $quantity);
                    array_push($success_msgs, $product->getTranslation('name') . ' ' . translate('added to cart.'));
                } else {
                    array_push($failed_msgs, $product->getTranslation('name') . ' ' . translate('is stock out.'));
                }
            } else {
                array_push($failed_msgs, translate('You can not re order an auction product.'));
                break;
            }
        }

        foreach ($failed_msgs as $msg) {
            flash($msg)->warning();
        }
        foreach ($success_msgs as $msg) {
            flash($msg)->success();
        }

        return redirect()->route('cart');
    }

    private function combinedOrderRows($paginator, bool $withCancel = false): array
    {
        return collect($paginator->items())->map(function ($combined) use ($withCancel) {
            $order = $combined->orders->first();
            if (! $order || count($order->orderDetails) === 0) {
                return null;
            }
            return [
                'id' => $combined->id,
                'code' => 'BH000' . $combined->id,
                'orderType' => ucfirst(str_replace('_', ' ', $combined->order_type)),
                'grandTotal' => single_price($combined->grand_total),
                'status' => translate(ucfirst(str_replace('_', ' ', $combined->status))),
                'paymentMethod' => translate(ucfirst(str_replace('_', ' ', $combined->payment_method))),
                'date' => date('d-m-Y', $order->date),
                'paymentStatus' => $order->payment_status,
                'paymentStatusViewed' => (int) $order->payment_status_viewed,
                'deliveryStatus' => $order->delivery_status,
                'detailsUrl' => route('purchase_history.details', encrypt($order->id)),
                'refundRequestUrl' => $order->delivery_status === 'delivered' ? route('customer.refunds.create', $order->id) : null,
                'reorderUrl' => route('re_order', encrypt($order->id)),
                'receivedUrl' => url('order-received/BH000' . $combined->id),
                'invoiceUrl' => url('invoice/' . $combined->id),
                'receiptUrl' => route('download_order_receipt', $combined->id),
                'cancelUrl' => $withCancel ? route('purchase_history.destroy', $order->id) : null,
            ];
        })->filter()->values()->all();
    }

    private function paginationLinks($paginator): array
    {
        if (! $paginator->hasPages()) {
            return [];
        }
        $links = [];
        foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url) {
            $links[] = ['label' => (string) $page, 'url' => $url, 'active' => $page === $paginator->currentPage()];
        }
        return $links;
    }

    private function orderListLabels(): array
    {
        return [
            'code' => translate('Code'),
            'date' => translate('Date'),
            'orderType' => translate('Order Type'),
            'amount' => translate('Amount'),
            'paymentMethod' => translate('Payment Method'),
            'deliveryStatus' => translate('Delivery Status'),
            'paymentStatus' => translate('Payment Status'),
            'options' => translate('Options'),
            'paid' => translate('Paid'),
            'unpaid' => translate('Unpaid'),
            'reorder' => translate('Reorder'),
            'orderDetails' => translate('Order Details'),
            'downloadInvoice' => translate('Download Invoice'),
            'cancel' => translate('Cancel'),
            'confirmCancel' => translate('Are you sure you want to cancel this order?'),
            'confirmDelete' => translate('Are you sure you want to delete this?'),
            'pagination' => translate('Pagination'),
        ];
    }

    private function orderPayload(Order $order): array
    {
        $shipping = json_decode($order->shipping_address);
        $refundAddon = (bool) addon_is_activated('refund_request');
        $noOfMaxDay = (int) get_setting('refund_request_time');
        $lastRefundDate = Carbon::parse($order->delivered_date)->addDays($noOfMaxDay);
        $today = Carbon::now();

        $details = $order->orderDetails->map(function ($detail) use ($order, $refundAddon, $lastRefundDate, $today) {
            $product = $detail->product;
            $refund = ['state' => 'non_refundable', 'url' => null];
            if ($refundAddon) {
                if ($product && $product->refundable != 0 && $detail->refund_request === null
                    && $today <= $lastRefundDate && $order->payment_status == 'paid' && $order->delivery_status == 'delivered') {
                    $refund = ['state' => 'send', 'url' => route('refund_request_send_page', $detail->id)];
                } elseif ($detail->refund_request && (int) $detail->refund_request->refund_status === 0) {
                    $refund = ['state' => 'pending', 'url' => null];
                } elseif ($detail->refund_request && (int) $detail->refund_request->refund_status === 2) {
                    $refund = ['state' => 'rejected', 'url' => null];
                } elseif ($detail->refund_request && (int) $detail->refund_request->refund_status === 1) {
                    $refund = ['state' => 'approved', 'url' => null];
                } elseif ($product && $product->refundable != 0) {
                    $refund = ['state' => 'na', 'url' => null];
                }
            }
            return [
                'id' => $detail->id,
                'productId' => $detail->product_id,
                'productName' => $product?->getTranslation('name'),
                'productSlug' => $product?->slug,
                'isAuction' => (bool) ($product && $product->auction_product == 1),
                'productAvailable' => (bool) $product,
                'variation' => $detail->variation,
                'quantity' => $detail->quantity,
                'price' => single_price($detail->price),
                'deliveryStatus' => $detail->delivery_status,
                'refund' => $refund,
            ];
        })->values()->all();

        $shippingType = null;
        if ($order->shipping_type == 'home_delivery') {
            $shippingType = ['label' => translate('Home Delivery')];
        } elseif ($order->shipping_type == 'pickup_point') {
            $shippingType = ['label' => ($order->pickup_point ? $order->pickup_point->name . ' (' . translate('Pickip Point') . ')' : translate('Pickup Point'))];
        } elseif ($order->shipping_type == 'carrier') {
            $shippingType = ['label' => $order->carrier
                ? $order->carrier->name . ' (' . translate('Carrier') . ')<br>' . translate('Transit Time') . ' - ' . $order->carrier->transit_time
                : translate('Carrier')];
        }

        return [
            'id' => $order->id,
            'userId' => (int) $order->user_id,
            'code' => $order->code,
            'date' => date('d-m-Y H:i A', $order->date),
            'deliveryStatus' => translate(ucfirst(str_replace('_', ' ', $order->delivery_status))),
            'paymentType' => ucfirst(translate(str_replace('_', ' ', $order->payment_type))),
            'paymentStatus' => $order->payment_status,
            'manualPayment' => (int) $order->manual_payment,
            'additionalInfo' => $order->additional_info,
            'trackingCode' => $order->tracking_code,
            'customerName' => $shipping->name ?? null,
            'customerEmail' => $order->user_id != null ? ($order->user->email ?? null) : null,
            'shippingAddress' => trim(($shipping->address ?? '') . ', ' . ($shipping->city ?? '') . ', '
                . (isset($shipping->state) ? $shipping->state . ' - ' : '')
                . ($shipping->postal_code ?? '') . ', ' . ($shipping->country ?? ''), ', '),
            'totalAmount' => single_price($order->orderDetails->sum('price') + $order->orderDetails->sum('tax')),
            'subtotal' => single_price($order->orderDetails->sum('price')),
            'shipping' => single_price($order->orderDetails->sum('shipping_cost')),
            'tax' => single_price($order->orderDetails->sum('tax')),
            'coupon' => single_price($order->coupon_discount),
            'grandTotal' => single_price($order->grand_total),
            'shippingType' => $shippingType,
            'details' => $details,
            'showPayButton' => $order->payment_status == 'unpaid' && $order->delivery_status == 'pending' && $order->manual_payment == 0,
            'refundRequestUrl' => $order->delivery_status === 'delivered' ? route('customer.refunds.create', $order->id) : null,
            'refundRequestLabel' => $order->delivery_status === 'delivered' ? 'Request a refund' : null,
            'refundHistoryUrl' => route('customer.refunds.index'),
            'refundHistoryLabel' => 'Refund requests',
        ];
    }

    private function orderDetailLabels(): array
    {
        return [
            'orderId' => translate('Order id'),
            'orderSummary' => translate('Order Summary'),
            'orderCode' => translate('Order Code'),
            'customer' => translate('Customer'),
            'email' => translate('Email'),
            'shippingAddress' => translate('Shipping address'),
            'orderDate' => translate('Order date'),
            'orderStatus' => translate('Order status'),
            'paymentStatus' => translate('Payment status'),
            'totalOrderAmount' => translate('Total order amount'),
            'shippingMethod' => translate('Shipping method'),
            'flatShippingRate' => translate('Flat shipping rate'),
            'paymentMethod' => translate('Payment method'),
            'additionalInfo' => translate('Additional Info'),
            'trackingCode' => translate('Tracking code'),
            'orderDetails' => translate('Order Details'),
            'no' => '#',
            'product' => translate('Product'),
            'variation' => translate('Variation'),
            'quantity' => translate('Quantity'),
            'deliveryType' => translate('Delivery Type'),
            'price' => translate('Price'),
            'refund' => translate('Refund'),
            'review' => translate('Review'),
            'productUnavailable' => translate('Product Unavailable'),
            'send' => translate('Send'),
            'pending' => translate('Pending'),
            'rejected' => translate('Rejected'),
            'approved' => translate('Approved'),
            'na' => translate('N/A'),
            'nonRefundable' => translate('Non-refundable'),
            'reviewBtn' => translate('Review'),
            'notDeliveredYet' => translate('Not Delivered Yet'),
            'orderAmount' => translate('Order Ammount'),
            'subtotal' => translate('Subtotal'),
            'shipping' => translate('Shipping'),
            'tax' => translate('Tax'),
            'coupon' => translate('Coupon'),
            'total' => translate('Total'),
            'makePayment' => translate('Make Payment'),
            'selectPaymentType' => translate('Select Payment Type'),
            'paymentType' => translate('Payment Type'),
            'selectOne' => translate('Select One'),
            'onlinePayment' => translate('Online payment'),
            'offlinePayment' => translate('Offline payment'),
            'cancel' => translate('Cancel'),
            'confirm' => translate('Confirm'),
            'offlineOrderPayment' => translate('Offline Order Payment'),
        ];
    }

    private function getOfflineRePaymentRoute(): ?string
    {
        try {
            return route('offline_order_re_payment_modal');
        } catch (\Exception $e) {
            return null;
        }
    }
}
