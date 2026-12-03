<?php

namespace App\Services\PaymentGateway;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Razorpay adapter for hosted payment flow.
 *
 * Uses the Razorpay Orders API to create an order, then renders checkout.
 * Payment confirmation is done via the redirect callback in CustomerGatewayPaymentController.
 * The gateway is fail-closed: disabled or unconfigured calls throw before any network call.
 */
class RazorpayGateway implements PaymentGateway
{
    protected ?Api $apiClient;

    public function __construct(?Api $client = null)
    {
        $this->apiClient = $client;
    }

    public function name(): string
    {
        return 'razorpay';
    }

    public function createReference(Order $order, object $intent): GatewayResult
    {
        $amountMinor = $this->amountInMinorUnits($intent->amount);
        $currency = (string) config('payments.razorpay.currency', 'PKR');

        $metadata = [
            'order_id' => (string) $order->id,
            'order_code' => (string) $order->code,
            'payment_intent_id' => (string) $intent->id,
        ];

        try {
            $api = $this->client();
            $receipt = $this->receiptForIntent($intent);
            if (!empty($intent->gateway_reference)) {
                $existing = $api->order->fetch($intent->gateway_reference);
                if ($this->matchesOrder($existing, $receipt, $metadata, $amountMinor, $currency, false)) {
                    return new GatewayResult('pending', (string) $existing->id, $this->checkoutUrl($order, (string) $existing->id), $metadata);
                }
                throw new \RuntimeException('Stored Razorpay order does not match the local payment intent.');
            }

            try {
                $razorpayOrder = $api->order->create([
                'amount' => $amountMinor,
                'currency' => $currency,
                'receipt' => $receipt,
                'notes' => $metadata,
                ]);
            } catch (\Throwable $createException) {
                $message = strtolower($createException->getMessage());
                $isDuplicateReceipt = str_contains($message, 'receipt')
                    && (str_contains($message, 'already') || str_contains($message, 'duplicate'));
                if (!$isDuplicateReceipt) {
                    throw $createException;
                }
                $matches = $api->order->all(['receipt' => $receipt, 'count' => 1]);
                $items = (array) ($matches->items ?? []);
                $razorpayOrder = reset($items);
                if (!$razorpayOrder || !$this->matchesOrder($razorpayOrder, $receipt, $metadata, $amountMinor, $currency)) {
                    throw new \RuntimeException('Razorpay could not recover the existing order for this payment intent.', 0, $createException);
                }
            }
        } catch (\Throwable $e) {
            Log::error('Razorpay order creation failed', ['exception' => $e]);
            throw new HttpException(502, 'The payment gateway call failed.', $e);
        }

        $reference = (string) ($razorpayOrder->id ?? '');
        if ($reference === '') {
            throw new HttpException(502, 'The payment gateway returned an unusable order.');
        }
        $redirectUrl = $this->checkoutUrl($order, $reference);

        return new GatewayResult('pending', $reference, $redirectUrl, $metadata);
    }

    public function fetch(string $reference): GatewayResult
    {
        try {
            $api = $this->client();
            $order = $api->order->fetch($reference);
        } catch (\Throwable $e) {
            throw new HttpException(502, 'The payment gateway lookup failed.', $e);
        }

        $metadata = $this->notesArray($order->notes ?? []);
        if (empty($metadata['order_id'])) {
            return new GatewayResult('pending', $reference);
        }

        $metadata['amount_minor'] = $order->amount_paid ?? null;
        $metadata['currency'] = $order->currency ?? null;
        $status = $this->checkStatus($order);

        return new GatewayResult($status, $reference, null, $metadata);
    }

    /**
     * Verify a webhook signature (Razorpay sends signature in X-Razorpay-Signature header).
     */
    public function verifyWebhook(string $rawBody, array $headers): GatewayResult
    {
        $signature = $headers['X-Razorpay-Signature'] ?? $headers['x-razorpay-signature'] ?? '';
        $secret = (string) config('payments.razorpay.webhook_secret', '');

        if ($secret === '') {
            throw new HttpException(503, 'The payment gateway webhook is not configured.');
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);
        if (!hash_equals($expected, $signature)) {
            throw new HttpException(400, 'The payment gateway signature is invalid.');
        }

        $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        return $this->fromWebhookPayload($payload);
    }

    private function client(): Api
    {
        if ($this->apiClient) {
            return $this->apiClient;
        }

        if (!(bool) config('payments.razorpay.enabled', false)) {
            throw new HttpException(503, 'The payment gateway is disabled.');
        }

        $key = (string) config('payments.razorpay.key', '');
        $secret = (string) config('payments.razorpay.secret', '');

        if ($key === '' || $secret === '') {
            throw new HttpException(503, 'The payment gateway is not configured.');
        }

        return new Api($key, $secret);
    }

    private function amountInMinorUnits(float $amount): int
    {
        // PKR uses 2 decimal places
        return (int) round($amount * 100);
    }

    private function receiptForIntent(object $intent): string
    {
        return 'bgh-'.substr(hash('sha256', (string) $intent->id), 0, 32);
    }

    private function matchesOrder($providerOrder, string $receipt, array $metadata, int $amount, string $currency, bool $requireReceipt = true): bool
    {
        $notes = $this->notesArray($providerOrder->notes ?? []);

        return (!$requireReceipt || (string) ($providerOrder->receipt ?? '') === $receipt)
            && (int) ($providerOrder->amount ?? 0) === $amount
            && strtoupper((string) ($providerOrder->currency ?? '')) === strtoupper($currency)
            && (string) ($notes['order_id'] ?? '') === (string) ($metadata['order_id'] ?? '')
            && (string) ($notes['payment_intent_id'] ?? '') === (string) ($metadata['payment_intent_id'] ?? '');
    }

    private function notesArray($notes): array
    {
        if (is_object($notes) && method_exists($notes, 'toArray')) {
            $notes = $notes->toArray();
        }

        return is_array($notes) ? $notes : (array) $notes;
    }

    private function checkoutUrl(Order $order, string $reference): string
    {
        return route('razorpay.redirect', [
            'order_id' => $order->id,
            'razorpay_order_id' => $reference,
        ]);
    }

    /**
     * Check order status from Razorpay response.
     */
    private function checkStatus($razorpayOrder): string
    {
        if (isset($razorpayOrder->status) && $razorpayOrder->status === 'paid') {
            return 'paid';
        }

        return 'pending';
    }

    /**
     * Parse Razorpay webhook payload and extract normalized result.
     */
    private function fromWebhookPayload(array $payload): GatewayResult
    {
        $eventType = $payload['event'] ?? '';
        $payloadData = $payload['payload'] ?? [];
        $orderData = $payloadData['order']['entity'] ?? ($payloadData['order'] ?? null);
        $paymentData = $payloadData['payment']['entity'] ?? ($payloadData['payment'] ?? null);

        $orderId = $orderData['id'] ?? ($paymentData['order_id'] ?? null);
        $notes = $orderData['notes'] ?? ($paymentData['notes'] ?? []);

        if ($paymentData && isset($paymentData['status'])) {
            $status = match ($paymentData['status']) {
                'captured' => 'paid',
                'failed' => 'failed',
                'cancelled' => 'cancelled',
                default => 'pending',
            };
        } elseif ($orderData && isset($orderData['status'])) {
            $status = match ($orderData['status']) {
                'paid' => 'paid',
                'failed' => 'failed',
                'cancelled' => 'cancelled',
                default => 'pending',
            };
        } else {
            $status = 'pending';
        }

        $metadata = [
            'order_id' => $notes['order_id'] ?? null,
            'payment_intent_id' => $notes['payment_intent_id'] ?? null,
            'amount_minor' => $paymentData['amount'] ?? ($orderData['amount_paid'] ?? null),
            'currency' => $paymentData['currency'] ?? ($orderData['currency'] ?? null),
            'webhook_id' => $payload['id'] ?? null,
        ];

        return new GatewayResult($status, $orderId, null, $metadata);
    }
}
