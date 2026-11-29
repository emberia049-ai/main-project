<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AdminInertiaChrome;
use App\Services\DeliveryEarning;
use App\Services\PaymentIntentRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class OrderFulfillmentController extends Controller
{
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
            return $this->intentStatus($order, $recorder, 'paid', 'Order marked paid.');
        }

        DB::transaction(function () use ($order) {
            $order->payment_status = 'paid';
            $order->save();
            foreach ($order->orderDetails as $detail) {
                $detail->payment_status = 'paid';
                $detail->save();
            }
            app(DeliveryEarning::class)->releaseDelivered($order, auth()->user());
        });

        return back()->with('success', 'Order marked paid.');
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
        if ($current === null || !$current->canTransitionTo(DeliveryStatus::Cancelled)) {
            return back()->withErrors(['delivery' => 'This order cannot be cancelled.']);
        }

        $this->writeDeliveryStatus($order, 'cancelled');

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
