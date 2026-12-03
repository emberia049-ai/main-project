<?php

namespace App\Services\PaymentGateway;

/**
 * Normalized outcome of a gateway interaction, independent of the provider.
 *
 * Statuses map one-to-one onto the payment_intents status vocabulary:
 * pending, paid, failed, cancelled. Anything not understood stays "pending",
 * so an unknown event can never confirm a payment.
 */
final class GatewayResult
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $reference = null,
        public readonly ?string $redirectUrl = null,
        public readonly array $meta = [],
    ) {
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'paid';
    }

    public function orderId(): ?int
    {
        $orderId = $this->meta['order_id'] ?? null;

        return $orderId === null ? null : (int) $orderId;
    }
}
