<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AdminInertiaChrome;
use App\Services\PaymentIntentRecorder;
use App\Services\OrderCancellationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class OrderFulfillmentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:view_all_orders|view_inhouse_orders|view_seller_orders|view_pickup_point_orders|view_all_offline_payment_orders'])->only(['index', 'show']);
        $this->middleware(['permission:update_order_payment_status'])->only(['markPaid', 'markPaymentFailed', 'markPaymentCancelled']);
        $this->middleware(['permission:update_order_delivery_status'])->only(['markDelivered', 'cancel']);
    }

    public function index(Request $request)
    {
        $orders = $this->filtered($request)->paginate(15)->withQueryString();

        return Inertia::render('Admin/Orders/FulfillmentIndex', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Order fulfillment',
            'filters' => [
                'search' => (string) $request->search,
                'paymentStatus' => (string) $request->payment_status,
                'deliveryStatus' => (string) $request->delivery_status,
            ],
            'orders' => $orders->through(fn (Order $order): array => [
                'id' => $order->id,
                'code' => $order->code,
                'customer' => optional($order->user)->name ?: 'Guest',
                'paymentStatus' => $order->payment_status,
                'deliveryStatus' => $order->delivery_status,
                'courier' => optional($order->delivery_boy)->name ?: 'Unassigned',
                'showUrl' => route('admin.fulfillment.orders.show', $order->id),
            ]),
            'routes' => ['index' => route('admin.fulfillment.orders')],
        ]));
    }

    public function show(Order $order, PaymentIntentRecorder $recorder)
    {
        $order->load(['user', 'orderDetails.product', 'delivery_boy']);
        $intent = $recorder->present($order);

        return Inertia::render('Admin/Orders/FulfillmentShow', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Order '.$order->code,
            'notice' => session('success'),
            'order' => [
                'id' => $order->id,
                'code' => $order->code,
                'customer' => optional($order->user)->name ?: 'Guest',
                'email' => optional($order->user)->email,
                'paymentStatus' => $order->payment_status,
                'canConfirmPayment' => auth()->user()?->can('update_order_payment_status')
                    && app(\App\Services\ManualCodPaymentConfirmation::class)->canConfirm($order),
                'deliveryStatus' => $order->delivery_status,
                'courier' => optional($order->delivery_boy)->name ?: 'Unassigned',
                'items' => $order->orderDetails->map(static fn ($detail): array => [
                    'name' => $detail->product?->getTranslation('name') ?: 'Item',
                    'quantity' => $detail->quantity,
                    'price' => $detail->price,
                ])->values()->all(),
                'paymentIntent' => $intent ? $intent['summary'] : 'No payment intent',
                'paymentMethod' => $intent['methodLabel'] ?? '',
                'paymentHistory' => $intent['history'] ?? [],
            ],
            'routes' => [
                'index' => route('admin.fulfillment.orders'),
                'paid' => route('admin.fulfillment.orders.paid', $order->id),
                'failed' => route('admin.fulfillment.orders.payment_failed', $order->id),
                'paymentCancelled' => route('admin.fulfillment.orders.payment_cancelled', $order->id),
                'delivered' => route('admin.fulfillment.orders.delivered', $order->id),
                'cancel' => route('admin.fulfillment.orders.cancel', $order->id),
            ],
        ]));
    }

    public function markPaid(Order $order, PaymentIntentRecorder $recorder)
    {
        if ($order->payment_status === 'paid') {
            return back()->withErrors(['payment' => 'This order is already paid.']);
        }
        if ($recorder->present($order)) {
            if ($order->payment_type === 'cash_on_delivery') {
                app(\App\Services\ManualCodPaymentConfirmation::class)->confirm((int) $order->id, auth()->user());
                return back()->with('success', 'Collected cash-on-delivery payment confirmed.');
            }
            abort(403, 'Payments must be confirmed by the verified gateway callback.');
        }
        app(\App\Services\ManualCodPaymentConfirmation::class)->confirm((int) $order->id, auth()->user());
        return back()->with('success', 'Collected cash-on-delivery payment confirmed.');
    }

    public function markPaymentFailed(Order $order, PaymentIntentRecorder $recorder)
    {
        return $this->intentStatus($order, $recorder, 'failed', 'Payment intent failed.');
    }

    public function markPaymentCancelled(Order $order, PaymentIntentRecorder $recorder)
    {
        return $this->intentStatus($order, $recorder, 'cancelled', 'Payment intent cancelled.');
    }

    public function markDelivered(Order $order)
    {
        if ($order->delivery_status === 'delivered') {
            return back()->withErrors(['delivery' => 'This order is already delivered.']);
        }

        $current = DeliveryStatus::tryFromLoose((string) $order->delivery_status);
        if ($current === null || !$current->canTransitionTo(DeliveryStatus::Delivered)) {
            return back()->withErrors(['delivery' => 'This delivery status change is not allowed.']);
        }

        $this->writeDeliveryStatus($order, 'delivered');

        return back()->with('success', 'Order marked delivered.');
    }

    public function cancel(Order $order)
    {
        $current = DeliveryStatus::tryFromLoose((string) $order->delivery_status);
        if ($current === DeliveryStatus::Cancelled) {
            return back()->withErrors(['delivery' => 'Order is already cancelled.']);
        }
        if ($current === null || !$current->canTransitionTo(DeliveryStatus::Cancelled)) {
            return back()->withErrors(['delivery' => 'This order cannot be cancelled.']);
        }

        try {
            app(OrderCancellationService::class)->cancel((int) $order->id);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', 'Order cancelled.');
    }

    private function filtered(Request $request)
    {
        $orders = Order::query()->with(['user', 'delivery_boy'])->orderByDesc('id');
        if ($request->filled('search')) {
            $search = $request->search;
            $orders->where(function ($query) use ($search) {
                $query->where('code', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%'));
            });
        }
        if ($request->filled('payment_status')) {
            $orders->where('payment_status', $request->payment_status);
        }
        if ($request->filled('delivery_status')) {
            $orders->where('delivery_status', $request->delivery_status);
        }

        return $orders;
    }

    private function intentStatus(Order $order, PaymentIntentRecorder $recorder, string $status, string $notice)
    {
        try {
            $recorder->transition($order, $status);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', $notice);
    }

    private function writeDeliveryStatus(Order $order, string $status): void
    {
        $order->delivery_status = $status;
        $order->save();
        foreach ($order->orderDetails as $detail) {
            $detail->delivery_status = $status;
            $detail->save();
        }
    }
}
