<?php

namespace App\Services;

use App\Models\Order;
use App\Services\PaymentGateway\GatewayResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentIntentRecorder
{
    public const METHODS = ['cash_on_delivery', 'manual'];

    public function create(Order $order): object
    {
        $this->ensureTable();
        if ($order->delivery_status !== 'pending' || $order->payment_status !== 'unpaid') {
            throw ValidationException::withMessages([
                'order' => 'This order is not pending.',
            ]);
        }
        $existing = DB::table('payment_intents')->where('order_id', $order->id)->first();
        if ($existing) {
            if ($existing->method === $order->payment_type && $existing->status === 'pending'
                && (float) $existing->amount === (float) ($order->grand_total ?? 0)) {
                return $existing;
            }
            throw ValidationException::withMessages(['order' => 'A payment intent already exists for this order.']);
        }

        // Determine method and gateway from the order's payment_type
        // Gateway types (stripe, razorpay) are online methods
        // Offline types (cash_on_delivery, manual) are offline methods
        $method = $order->payment_type;
        $isOnline = $this->isOnlineMethod($method);
        $gateway = $isOnline ? $method : null;

        $now = now();
        $id = DB::table('payment_intents')->insertGetId([
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'method' => $method,
            'gateway' => $gateway,
            'status' => 'pending',
            'amount' => $order->grand_total ?? 0,
            'history' => json_encode([['status' => 'pending', 'at' => $now->toDateTimeString()]]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return DB::table('payment_intents')->where('id', $id)->first();
    }

    public function transition(Order $order, string $status): object
    {
        $this->ensureTable();
        $intent = DB::table('payment_intents')->where('order_id', $order->id)->first();
        if (!$intent) {
            throw ValidationException::withMessages([
                'payment' => 'This order has no payment intent.',
            ]);
        }
        if ($intent->status === 'paid' && $status === 'paid') {
            throw ValidationException::withMessages([
                'payment' => 'This payment is already paid.',
            ]);
        }
        if (!$this->allowed($intent->status, $status)) {
            throw ValidationException::withMessages([
                'payment' => 'That payment status change is not allowed.',
            ]);
        }

        $history = json_decode($intent->history, true) ?: [];
        $history[] = ['status' => $status, 'at' => now()->toDateTimeString()];
        DB::transaction(function () use ($order, $intent, $status, $history) {
            DB::table('payment_intents')->where('id', $intent->id)->update([
                'status' => $status,
                'history' => json_encode($history),
                'updated_at' => now(),
            ]);

            if ($status !== 'paid') {
                return;
            }

            $order->payment_status = 'paid';
            $order->save();
            foreach ($order->orderDetails as $detail) {
                $detail->payment_status = 'paid';
                $detail->save();
            }

            $actor = auth()->user();
            if ($actor) {
                app(DeliveryEarning::class)->releaseDelivered($order, $actor);
            }
        });

        return DB::table('payment_intents')->where('id', $intent->id)->first();
    }

    public function present(Order $order): ?array
    {
        $this->ensureTable();
        $intent = DB::table('payment_intents')->where('order_id', $order->id)->first();
        if (!$intent) {
            return null;
        }
        $history = json_decode($intent->history, true) ?: [];

        return [
            'id' => $intent->id,
            'method' => $intent->method,
            'methodLabel' => $intent->method === 'manual' ? 'Manual transfer' : 'Cash on delivery',
            'status' => $intent->status,
            'amount' => $intent->amount,
            'summary' => 'Payment intent '.$intent->status,
            'history' => array_map(static fn (array $entry): array => [
                'status' => $entry['status'],
                'label' => 'Payment history '.$entry['status'].' '.$entry['at'],
            ], $history),
        ];
    }

    public function isOnlineMethod(string $paymentType): bool
    {
        return !in_array($paymentType, self::METHODS, true);
    }

    public function attachGatewayReference(object $intent, string $gateway, string $reference): void
    {
        DB::table('payment_intents')->where('id', $intent->id)->update([
            'gateway' => $gateway,
            'gateway_reference' => $reference,
            'updated_at' => now(),
        ]);
    }

    public function discardUnstarted(object $intent): void
    {
        DB::table('payment_intents')->where('id', $intent->id)->delete();
    }

    public function applyGatewayStatus(Order $order, object $intent, string $gateway, GatewayResult $result): object
    {
        $this->ensureTable();

        $status = $result->status;
        $history = json_decode($intent->history, true) ?: [];
        $history[] = ['status' => $status, 'at' => now()->toDateTimeString()];

        DB::transaction(function () use ($order, $intent, $status, $gateway, $history) {
            DB::table('payment_intents')->where('id', $intent->id)->update([
                'status' => $status,
                'gateway' => $gateway,
                'updated_at' => now(),
            ]);

            if ($status !== 'paid') {
                $order->payment_status = $status === 'failed' || $status === 'cancelled' ? 'unpaid' : $status;
                $order->save();
                return;
            }

            // Payment is confirmed - update order status
            $order->payment_status = 'paid';
            $order->save();

            // Update order details payment status
            foreach ($order->orderDetails as $detail) {
                $detail->payment_status = 'paid';
                $detail->save();
            }

            // Release delivery earnings for delivered lines when payment is confirmed
            $actor = auth()->user();
            if ($actor && $status === 'paid') {
                app(DeliveryEarning::class)->releaseDelivered($order, $actor);
            }
        });

        return DB::table('payment_intents')->where('id', $intent->id)->first();
    }

    private function allowed(string $from, string $to): bool
    {
        return $from === 'pending' && in_array($to, ['paid', 'failed', 'cancelled'], true);
    }

    private function ensureTable(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('payment_intents')) {
            (require database_path('migrations/2026_11_24_190000_create_payment_intents.php'))->up();
        }
    }
}
