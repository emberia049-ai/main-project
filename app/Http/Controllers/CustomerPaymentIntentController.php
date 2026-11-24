<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PaymentIntentRecorder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CustomerPaymentIntentController extends Controller
{
    public function show(Order $order, PaymentIntentRecorder $recorder)
    {
        $this->owned($order);

        return Inertia::render('Storefront/Checkout/Payment', [
            'pageTitle' => 'Payment intent',
            'notice' => session('success'),
            'order' => [
                'id' => $order->id,
                'code' => $order->code,
                'paymentStatus' => $order->payment_status,
                'deliveryStatus' => $order->delivery_status,
            ],
            'intent' => $recorder->present($order),
            'routes' => [
                'create' => route('customer.payment.store', $order->id),
                'status' => route('customer.payment.status', $order->id),
                'orders' => route('customerorders.index'),
            ],
        ]);
    }

    public function store(Order $order, PaymentIntentRecorder $recorder)
    {
        $this->owned($order);
        $recorder->create($order);

        return back()->with('success', 'Payment intent created. Status is pending.');
    }

    public function update(Request $request, Order $order, PaymentIntentRecorder $recorder)
    {
        $this->owned($order);
        $data = $request->validate([
            'status' => 'required|in:paid,failed,cancelled',
        ], [
            'status.required' => 'Choose a payment status.',
            'status.in' => 'That payment status change is not allowed.',
        ]);

        try {
            $recorder->transition($order, $data['status']);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', 'Payment intent is '.$data['status'].'.');
    }

    private function owned(Order $order): void
    {
        if ((int) $order->user_id !== (int) auth()->id()) {
            abort(404);
        }
    }
}
