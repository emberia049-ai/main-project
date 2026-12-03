<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\Services\PaymentConfirmation;
use App\Services\PaymentGateway\GatewayResult;
use App\Services\PaymentIntentRecorder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Drives the customer-facing part of a hosted gateway payment: start the
 * session, then verify the outcome when the gateway sends the buyer back.
 *
 * The return URL is a UX confirmation only; the webhook remains authoritative.
 * Both paths funnel into PaymentConfirmation, which is idempotent.
 */
class CustomerGatewayPaymentController extends Controller
{
    protected array $gateways = [
        'stripe' => 'stripe',
        'razorpay' => 'razorpay',
    ];

    protected function resolveGateway(string $type): PaymentGateway
    {
        $gatewayKey = $this->gateways[$type] ?? null;

        if ($gatewayKey === null) {
            abort(503, 'Unsupported payment gateway: ' . $type);
        }

        try {
            $gateway = app(PaymentGateway::class);
            if ($gateway->name() === $type) {
                return $gateway;
            }
        } catch (\Throwable $e) {
            // Fall back to concrete gateway if resolution fails
        }

        // Fall back to real gateway implementation
        return match ($type) {
            'razorpay' => app(\App\Services\PaymentGateway\RazorpayGateway::class),
            default => app(\App\Services\PaymentGateway\StripeGateway::class),
        };
    }

    public function start(Order $order, PaymentIntentRecorder $recorder)
    {
        $this->owned($order);
        if (!$recorder->isOnlineMethod($order->payment_type)) {
            return back()->withErrors(['payment' => 'This order does not use an online gateway.']);
        }

        $intent = $recorder->create($order);

        $gateway = $this->resolveGateway($order->payment_type);

        try {
            $result = $gateway->createReference($order, $intent);
        } catch (\Throwable $exception) {
            // Do not leave a half-started intent behind: without a gateway
            // reference the order must stay payable and retryable.
            $recorder->discardUnstarted($intent);
            throw $exception;
        }

        $recorder->attachGatewayReference($intent, $gateway->name(), (string) $result->reference);

        if (!$result->redirectUrl) {
            return back()->withErrors(['payment' => 'The payment gateway did not return a checkout page.']);
        }

        return redirect()->away($result->redirectUrl);
    }

    public function return(Request $request, Order $order, PaymentConfirmation $confirmation)
    {
        $this->owned($order);
        // Accept both 'reference' and 'session_id' (alias) for gateway callbacks
        $reference = (string) $request->query('reference', $request->query('session_id', ''));

        if ($reference === '') {
            return redirect()
                ->route('customer.payment.show', $order->id)
                ->withErrors(['payment' => 'The payment gateway returned no reference.']);
        }

        $gateway = $this->resolveGateway($order->payment_type);

        try {
            $result = $gateway->fetch($reference);
            $confirmation->confirm($gateway->name(), $reference, $result);
        } catch (ValidationException $exception) {
            return redirect()->route('customer.payment.show', $order->id)->withErrors($exception->errors());
        }

        $message = $result->isConfirmed()
            ? 'Payment confirmed. Your order is paid.'
            : 'Payment is '.$result->status.'.';

        return redirect()->route('customer.payment.show', $order->id)->with('success', $message);
    }

    /**
     * Display Razorpay checkout page.
     */
    public function razorpayshow(Request $request, $orderId = null)
    {
        if ($orderId === null && $request->has('order_id')) {
            $orderId = $request->get('order_id');
        }

        $order = Order::findOrFail($orderId);

        if (!auth()->check() || (int) auth()->id() !== (int) $order->user_id) {
            abort(404);
        }

        $intent = \DB::table('payment_intents')->where('order_id', $order->id)->first();
        if (!$intent) {
            abort(404, 'Payment intent not found');
        }

        $razorpayOrderId = $intent->gateway_reference ?? '';
        $amount = $order->grand_total;

        return view('frontend.razorpay.checkout', compact('order', 'razorpayOrderId', 'amount'));
    }

    private function owned(Order $order): void
    {
        if ((int) $order->user_id !== (int) auth()->id()) {
            abort(404);
        }
    }
}