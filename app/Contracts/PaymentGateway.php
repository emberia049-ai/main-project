<?php

namespace App\Contracts;

use App\Models\Order;
use App\Services\PaymentGateway\GatewayResult;

/**
 * A hosted online payment gateway.
    10| *
 * Implementations are fail-closed: when the gateway is disabled or its
 * credentials are absent they throw instead of pretending a payment happened.
 * Every returned reference is opaque and safe to store.
 */
interface PaymentGateway
{
    /** Stable gateway key stored on the payment intent, e.g. "stripe". */
    public function name(): string;

    /**
     * Create (or reuse) a gateway-side payment session for this order.
     * Must be safe to call again for the same order.
     */
    public function createReference(Order $order, object $intent): GatewayResult;

    /** Ask the gateway for the authoritative status of a stored reference. */
    public function fetch(string $reference): GatewayResult;

    /**
     * Verify a raw webhook body against its signature header and translate it
     * to a normalized result. Throws when the signature cannot be verified.
     */
    public function verifyWebhook(string $rawBody, array $headers): GatewayResult;
}