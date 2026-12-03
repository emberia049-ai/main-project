<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\Services\PaymentGateway\GatewayResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The single place where an authorized payment confirmation is applied.
 *
 * Confirmation never trusts the caller: it re-reads the intent under a row
 * lock, refuses to touch an intent that is not pending, and is idempotent, so
 * a replayed webhook or a refreshed return URL credits the wallet once.
 */
class PaymentConfirmation
{
    public function __construct(private PaymentIntentRecorder $recorder)
    {
    }

    public function confirm(string $gateway, string $reference, GatewayResult $result): object
    {
        return DB::transaction(function () use ($gateway, $reference, $result) {
        $intent = DB::table('payment_intents')->where('gateway_reference', $reference)->lockForUpdate()->first();

        if (!$intent || $intent->gateway !== $gateway) {
            throw ValidationException::withMessages([
                'payment' => 'That payment reference is not known.',
            ]);
        }

        if (!$this->matchesOrderIdentity($intent, $result)) {
            throw ValidationException::withMessages(['payment' => 'The gateway result does not match this order.']);
        }

        if ($result->status === 'paid' && !$this->matchesAmountAndCurrency($gateway, $intent, $result)) {
            throw ValidationException::withMessages(['payment' => 'The gateway amount or currency does not match this order.']);
        }

        if ($intent->status === $result->status) {
            return $intent;
        }

        if ($intent->status !== 'pending') {
            throw ValidationException::withMessages([
                'payment' => 'This payment can no longer change status.',
            ]);
        }

        $order = Order::query()->find($intent->order_id);
        if (!$order) {
            throw ValidationException::withMessages([
                'payment' => 'The order for this payment no longer exists.',
            ]);
        }

        return $this->recorder->applyGatewayStatus($order, $intent, $gateway, $result);
        }, 3);
    }

    private function matchesOrderIdentity(object $intent, GatewayResult $result): bool
    {
        $reportedOrderId = $result->orderId();

        return $reportedOrderId !== null && $reportedOrderId === (int) $intent->order_id;
    }

    private function matchesAmountAndCurrency(string $gateway, object $intent, GatewayResult $result): bool
    {
        $currency = strtoupper((string) ($result->meta['currency'] ?? ''));
        $expectedCurrency = strtoupper((string) config('payments.'.$gateway.'.currency', ''));
        $amountMinor = $result->meta['amount_minor'] ?? null;
        $unit = $gateway === 'stripe'
            ? (int) config('payments.stripe.minor_unit', 100)
            : 100;

        if ($currency === '' || $expectedCurrency === '' || $currency !== $expectedCurrency
            || !is_numeric($amountMinor) || $unit < 1) {
            return false;
        }

        return (int) $amountMinor === (int) round((float) $intent->amount * $unit);
    }

    public function processWebhook(PaymentGateway $gateway, string $rawBody, array $headers): GatewayResult
    {
        $result = $gateway->verifyWebhook($rawBody, $headers);
        if ($result->orderId() === null || $result->status === 'pending') {
            return $result;
        }

        $this->confirm($gateway->name(), (string) $result->reference, $result);
        $this->recordEvent($gateway->name(), $result, $rawBody);

        return $result;
    }

    private function recordEvent(string $gateway, GatewayResult $result, string $rawBody): void
    {
        if (!DB::getSchemaBuilder()->hasTable('payment_gateway_events')) {
            return;
        }

        $eventId = (string) ($result->meta['webhook_id'] ?? $result->reference.'|'.$result->status);
        if (DB::table('payment_gateway_events')->where(['gateway' => $gateway, 'event_id' => $eventId])->exists()) {
            return;
        }

        DB::table('payment_gateway_events')->insertOrIgnore([
            'gateway' => $gateway,
            'event_id' => $eventId,
            'status' => $result->status,
            'payload_sha256' => hash('sha256', $rawBody),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
