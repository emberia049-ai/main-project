<?php

namespace App\Services\PaymentGateway;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\Services\PaymentGateway\GatewayResult;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use Symfony\Component\HttpKernel\Exception\HttpException;
use UnexpectedValueException;

/**
 * Stripe adapter using hosted Checkout Sessions.
 *
 * The gateway is created only from environment-backed config and is
 * fail-closed: a disabled or unconfigured gateway throws before any network
 * call. The Stripe client is injectable so tests can mock the SDK.
 */
class StripeGateway implements PaymentGateway
{
    public function __construct(private ?StripeClient $client = null)
    {
    }

    public function name(): string
    {
        return 'stripe';
    }

    public function createReference(Order $order, object $intent): GatewayResult
    {
        $stripe = $this->client();
        $amount = $this->minorUnits($intent->amount);
        $currency = strtolower((string) config('payments.stripe.currency', 'pkr'));

        $metadata = [
            'order_id' => (string) $order->id,
            'order_code' => (string) $order->code,
            'payment_intent_id' => (string) $intent->id,
        ];

        try {
            if (!empty($intent->gateway_reference)) {
                $session = $stripe->checkout->sessions->retrieve($intent->gateway_reference);
                if (($session->status ?? null) === 'open' && !empty($session->url)) {
                    return new GatewayResult('pending', (string) $session->id, (string) $session->url, $metadata);
                }
            }

            $session = $stripe->checkout->sessions->create([
                'mode' => 'payment',
                'client_reference_id' => (string) $order->id,
                'metadata' => $metadata,
                'payment_intent_data' => ['metadata' => $metadata],
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => $currency,
                        'unit_amount' => $amount,
                        'product_data' => ['name' => 'Order '.$order->code],
                    ],
                ]],
                'success_url' => route('customer.payment.gateway.return', $order->id).'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('customer.payment.show', $order->id),
            ], ['idempotency_key' => 'bighouz-payment-intent-'.$intent->id]);
        } catch (UnexpectedValueException $e) {
            throw new HttpException(503, 'The payment gateway is not configured.');
        } catch (\Throwable $e) {
            report($e);

            throw new HttpException(502, 'The payment gateway call failed.');
        }

        if (empty($session->url) || empty($session->id)) {
            throw new HttpException(502, 'The payment gateway returned an unusable session.');
        }

        return new GatewayResult('pending', (string) $session->id, (string) $session->url, $metadata);
    }

    public function fetch(string $reference): GatewayResult
    {
        try {
            $session = $this->client()->checkout->sessions->retrieve($reference);
        } catch (UnexpectedValueException $e) {
            throw new HttpException(503, 'The payment gateway is not configured.');
        } catch (\Throwable $e) {
            report($e);

            throw new HttpException(502, 'The payment gateway lookup failed.');
        }

        $metadata = (array) ($session->metadata ?? []);
        if (empty($metadata['order_id'])) {
            $metadata['order_id'] = $session->client_reference_id ?? null;
        }

        $status = match (true) {
            ($session->payment_status ?? null) === 'paid' => 'paid',
            ($session->status ?? null) === 'expired' => 'cancelled',
            default => 'pending',
        };

        $metadata['amount_minor'] = $session->amount_total ?? null;
        $metadata['currency'] = $session->currency ?? null;

        return new GatewayResult($status, (string) ($session->id ?? $reference), null, $metadata);
    }

    public function verifyWebhook(string $rawBody, array $headers): GatewayResult
    {
        $secret = (string) config('payments.stripe.webhook_secret', '');
        if ($secret === '') {
            throw new HttpException(503, 'The payment gateway webhook is not configured.');
        }

        try {
            $event = Webhook::constructEvent($rawBody, $this->signature($headers), $secret);
        } catch (SignatureVerificationException $e) {
            throw new HttpException(400, 'The payment gateway signature is invalid.');
        } catch (\Throwable $e) {
            throw new HttpException(400, 'The payment gateway event could not be parsed.');
        }

        return $this->fromEvent($event);
    }

    public function parseWebhook(string $rawBody): GatewayResult
    {
        try {
            $event = Event::constructFrom(json_decode($rawBody, true, 64, JSON_THROW_ON_ERROR));
        } catch (\Throwable $e) {
            throw new HttpException(400, 'The payment gateway event could not be parsed.');
        }

        return $this->fromEvent($event);
    }

    private function fromEvent(Event $event): GatewayResult
    {
        $object = (object) ($event->data->object ?? []);
        $metadata = (array) ($object->metadata ?? []);
        if (empty($metadata['order_id'])) {
            $metadata['order_id'] = $object->client_reference_id ?? null;
        }

        $status = match ($event->type) {
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => 'paid',
            'checkout.session.async_payment_failed' => 'failed',
            'checkout.session.expired' => 'cancelled',
            default => 'pending',
        };

        $metadata['amount_minor'] = $object->amount_total ?? null;
        $metadata['currency'] = $object->currency ?? null;
        $metadata['webhook_id'] = $event->id ?? null;

        return new GatewayResult($status, (string) ($object->id ?? ''), null, $metadata);
    }

    private function client(): StripeClient
    {
        if (!(bool) config('payments.stripe.enabled', false)) {
            throw new HttpException(503, 'The payment gateway is disabled.');
        }

        $secret = (string) config('payments.stripe.secret', '');
        if ($secret === '') {
            throw new HttpException(503, 'The payment gateway is not configured.');
        }

        return $this->client ?? new StripeClient($secret);
    }

    private function signature(array $headers): string
    {
        foreach ($headers as $name => $value) {
            if (strtolower((string) $name) === 'stripe-signature') {
                return is_array($value) ? (string) reset($value) : (string) $value;
            }
        }

        return '';
    }

    private function minorUnits($amount): int
    {
        $unit = max(1, (int) config('payments.stripe.minor_unit', 100));

        return (int) round((float) $amount * $unit);
    }
}
