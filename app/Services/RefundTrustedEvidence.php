<?php

namespace App\Services;

use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\RefundOperation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Internal-only producer for immutable payment and delivery evidence. No HTTP route calls its writers. */
class RefundTrustedEvidence
{
    public function __construct(private SafepayWebhookInbox $inbox, private RefundEntitlementIssuer $issuer, private RefundAllowance $allowance)
    {
    }

    public function bindPayment(int $combinedOrderId, array $binding): object
    {
        $this->ready();
        foreach (['provider_account_reference', 'payment_reference', 'amount_minor', 'currency', 'binding_reference'] as $field) {
            abort_unless(isset($binding[$field]) && is_string($binding[$field]) && trim($binding[$field]) !== '' && strlen($binding[$field]) <= 255, 422, "Payment binding $field is required.");
        }
        $this->amount($binding['amount_minor']);
        abort_unless($binding['currency'] === 'PKR', 409, 'Refund policy v1 supports PKR only.');

        return DB::transaction(function () use ($combinedOrderId, $binding) {
            $combined = CombinedOrder::whereKey($combinedOrderId)->lockForUpdate()->firstOrFail();
            abort_unless($this->minor($combined->getRawOriginal('grand_total')) === $binding['amount_minor'], 409, 'Payment binding amount does not match the saved order.');
            $rows = DB::table('refund_payment_bindings');
            $existing = $rows->where('combined_order_id', $combinedOrderId)->orWhere('payment_reference', $binding['payment_reference'])->lockForUpdate()->first();
            if ($existing) {
                foreach (['combined_order_id', 'provider_account_reference', 'payment_reference', 'amount_minor', 'currency', 'binding_reference'] as $field) {
                    $expected = $field === 'combined_order_id' ? $combinedOrderId : $binding[$field];
                    abort_unless((string) $existing->$field === (string) $expected, 409, 'Payment binding conflict.');
                }
                return $existing;
            }
            $id = $rows->insertGetId([
                'combined_order_id' => $combinedOrderId,
                'provider_account_reference' => $binding['provider_account_reference'],
                'payment_reference' => $binding['payment_reference'],
                'amount_minor' => $binding['amount_minor'], 'currency' => $binding['currency'],
                'binding_reference' => $binding['binding_reference'], 'created_at' => now(),
            ]);
            return $rows->where('id', $id)->first();
        }, 3);
    }

    public function recordDelivery(int $orderId, array $evidence, ?array $config = null): object
    {
        $this->ready();
        $config ??= config('refunds.delivery', []);
        foreach (['source', 'reference'] as $field) {
            abort_unless(isset($evidence[$field]) && is_string($evidence[$field]) && trim($evidence[$field]) !== '', 422, "Delivery $field is required.");
        }
        abort_unless(isset($evidence['verified_at']) && (is_scalar($evidence['verified_at']) || $evidence['verified_at'] instanceof \DateTimeInterface), 422, 'Delivery verified_at is required.');
        abort_unless(in_array($evidence['source'], $config['trusted_sources'] ?? [], true), 403, 'Delivery source is not trusted.');
        abort_unless(strlen($evidence['source']) <= 64 && strlen($evidence['reference']) <= 255, 422);
        try { $verifiedAt = CarbonImmutable::parse($evidence['verified_at']); } catch (\Throwable) { abort(422, 'Invalid delivery timestamp.'); }

        $row = DB::transaction(function () use ($orderId, $evidence, $verifiedAt) {
            $order = Order::whereKey($orderId)->lockForUpdate()->firstOrFail();
            abort_unless($order->delivery_status === 'delivered', 409, 'Saved delivered order required.');
            $rows = DB::table('refund_delivery_evidence');
            $existing = $rows->where('order_id', $orderId)->lockForUpdate()->first();
            if ($existing) {
                abort_unless($existing->source === $evidence['source'] && $existing->reference === $evidence['reference']
                    && CarbonImmutable::parse($existing->verified_at)->equalTo($verifiedAt), 409, 'Delivery evidence conflict.');
                return $existing;
            }
            $id = $rows->insertGetId(['order_id' => $orderId, 'source' => $evidence['source'], 'reference' => $evidence['reference'],
                'verified_at' => $verifiedAt, 'created_at' => now()]);
            return $rows->where('id', $id)->first();
        }, 3);
        $this->issueIfReady($orderId);
        return $row;
    }

    public function processWebhook(object $event, ?array $config = null): bool
    {
        $this->ready();
        $config ??= config('refunds.safepay.webhook', []);
        abort_unless(isset($event->id) && filter_var($event->id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false, 409);
        return DB::transaction(function () use ($event, $config) {
            $stored = DB::table('safepay_webhook_events')->where('id', (int) $event->id)->lockForUpdate()->first();
            abort_unless($stored, 404, 'Safepay inbox event not found.');
            abort_unless(isset($event->event_id) && hash_equals($stored->event_id, (string) $event->event_id), 409, 'Safepay inbox identity mismatch.');
            if ($stored->processed_at !== null) { return true; }
            $payload = $this->inbox->payload($stored);
            $processed = match ($stored->event_type) {
                'payment.completed' => $this->capture($stored, $payload, $config),
                'refund.completed' => $this->refundOutcome($stored, $payload, $config, 'confirmed'),
                'refund.failed', 'refund.canceled' => $this->refundOutcome($stored, $payload, $config, 'failed'),
                default => false,
            };
            abort_unless($processed, 409, 'Safepay event is not actionable under the confirmed contract.');
            DB::table('safepay_webhook_events')->where('id', $stored->id)
                ->update(['processed_at' => now(), 'processing_error' => null, 'next_attempt_at' => null]);
            return true;
        }, 3);
    }

    private function capture(object $event, array $payload, array $config): bool
    {
        $reference = $this->path($payload, $config['payment_reference_path'] ?? null);
        $amount = $this->path($payload, $config['payment_amount_path'] ?? null);
        $currency = $this->path($payload, $config['payment_currency_path'] ?? null);
        abort_unless(is_string($reference) && $reference !== '' && is_int($amount) && is_string($currency), 409, 'Confirmed Safepay payment payload mapping is required.');
        $amount = (string) $amount; $this->amount($amount);

        $binding = DB::table('refund_payment_bindings')->where('payment_reference', $reference)->first();
        abort_unless($binding && (string) $binding->amount_minor === $amount && $binding->currency === $currency
            && $binding->provider_account_reference === $event->aggregator_id, 409, 'Safepay capture does not match its server payment binding.');
        $captureReference = 'safepay-event:'.$event->event_id;

        DB::transaction(function () use ($binding, $reference, $amount, $currency, $captureReference, $event) {
            $rows = DB::table('refund_payment_captures');
            $existing = $rows->where('combined_order_id', $binding->combined_order_id)->lockForUpdate()->first();
            if ($existing) {
                abort_unless($existing->payment_reference === $reference && (string) $existing->amount_minor === $amount
                    && $existing->currency === $currency && $existing->capture_reference === $captureReference, 409, 'Safepay capture conflict.');
                return;
            }
            $rows->insert(['combined_order_id' => $binding->combined_order_id, 'provider_account_reference' => $binding->provider_account_reference,
                'payment_reference' => $reference, 'capture_reference' => $captureReference, 'amount_minor' => $amount,
                'currency' => $currency, 'verified_at' => $event->signed_at, 'created_at' => now()]);
        }, 3);

        foreach (Order::where('combined_order_id', $binding->combined_order_id)->where('delivery_status', 'delivered')->pluck('id') as $orderId) {
            $this->issueIfReady((int) $orderId);
        }
        return true;
    }

    private function refundOutcome(object $event, array $payload, array $config, string $outcome): bool
    {
        $providerOperation = $this->path($payload, $config['refund_operation_path'] ?? null);
        abort_unless(is_string($providerOperation) && $providerOperation !== '', 409, 'Confirmed Safepay refund payload mapping is required.');
        $submission = DB::table('refund_submission_evidence')->where('provider_account_reference', $event->aggregator_id)
            ->where('provider_operation_reference', $providerOperation)->first();
        abort_unless($submission, 409, 'Safepay outcome has no original refund attempt.');
        $operation = RefundOperation::findOrFail($submission->refund_operation_id);
        $entitlement = DB::table('refund_entitlements')->where('id', $operation->refund_entitlement_id)->first();
        abort_unless($entitlement, 409);
        $reference = 'safepay-event:'.$event->event_id;
        DB::table('refund_execution_evidence')->insertOrIgnore([
            'refund_operation_id' => $operation->id, 'amount_minor' => $submission->amount_minor, 'currency' => $submission->currency,
            'provider_account_reference' => $submission->provider_account_reference, 'provider_operation_reference' => $providerOperation,
            'payment_reference' => $submission->payment_reference, 'outcome' => $outcome, 'reference' => $reference, 'verified_at' => $event->signed_at,
        ]);
        $next = $outcome === 'confirmed' ? 'confirmed' : 'released';
        $this->allowance->transition((int) $entitlement->order_detail_id, $operation->operation_key, $next,
            'provider:'.$event->event_id, $reference);
        return true;
    }

    private function issueIfReady(int $orderId): void
    {
        $order = Order::findOrFail($orderId);
        $capture = DB::table('refund_payment_captures')->where('combined_order_id', $order->combined_order_id)->first();
        $delivery = DB::table('refund_delivery_evidence')->where('order_id', $orderId)->first();
        if (!$capture || !$delivery) { return; }
        $this->issuer->issueDeliveredOrder($orderId, [
            'provider' => 'safepay', 'provider_account_reference' => $capture->provider_account_reference,
            'payment_reference' => $capture->payment_reference, 'capture_reference' => $capture->capture_reference,
            'combined_order_id' => (int) $capture->combined_order_id, 'total_minor' => (string) $capture->amount_minor,
            'currency' => $capture->currency, 'status' => 'captured', 'verified_at' => $capture->verified_at,
        ], ['status' => 'delivered', 'reference' => $delivery->reference, 'verified_at' => $delivery->verified_at]);
    }

    private function ready(): void
    {
        foreach (['safepay_webhook_events', 'refund_payment_bindings', 'refund_payment_captures', 'refund_delivery_evidence'] as $table) {
            abort_unless(Schema::hasTable($table), 503, 'Refund provider evidence storage is not ready.');
        }
    }

    private function path(array $payload, ?string $path): mixed
    {
        if (!is_string($path) || !preg_match('/^[A-Za-z0-9_.-]{1,191}$/D', $path)) { return null; }
        $value = $payload;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) { return null; }
            $value = $value[$segment];
        }
        return $value;
    }

    private function amount(string $amount): void
    {
        abort_unless(preg_match('/^[1-9][0-9]{0,17}$/D', $amount) === 1, 409, 'Positive integer minor-unit amount required.');
    }

    private function minor($decimal): string
    {
        abort_unless(preg_match('/^(?:0|[1-9][0-9]{0,15})(?:\.([0-9]{1,2}))?$/D', (string) $decimal, $matches) === 1, 409);
        return ltrim(strtok((string) $decimal, '.').str_pad($matches[1] ?? '', 2, '0'), '0') ?: '0';
    }
}
