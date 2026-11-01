<?php

namespace App\Services;

use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\RefundAllocationSnapshot;
use App\Models\RefundEntitlement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Internal boundary for verified payment and delivery adapters.
 * Never pass browser callbacks, request amounts, or unverified webhook bodies here.
 */
class RefundEntitlementIssuer
{
    public function __construct(private ?RefundPolicy $policy = null)
    {
        $this->policy ??= new RefundPolicy();
    }

    public function issueDeliveredOrder(int $orderId, array $capture, array $delivery): array
    {
        abort_unless(Schema::hasTable('refund_allocation_snapshots') && Schema::hasTable('refund_entitlements'), 409, 'Refund snapshot storage is not ready.');
        $capture = $this->capture($capture);
        $delivery = $this->delivery($delivery);

        return DB::transaction(function () use ($orderId, $capture, $delivery) {
            $order = Order::whereKey($orderId)->lockForUpdate()->firstOrFail();
            abort_unless((int) $order->combined_order_id === $capture['combined_order_id'], 409, 'Capture does not belong to this order.');
            abort_unless($order->payment_status === 'paid' && $order->delivery_status === 'delivered', 409, 'Paid and delivered order required.');
            $combined = CombinedOrder::whereKey($order->combined_order_id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $combined->user_id === (int) $order->user_id, 409, 'Combined order identity requires reconciliation.');
            abort_unless($this->minor($combined->getRawOriginal('grand_total')) === $capture['total_minor'], 409, 'Capture total does not match the saved combined order.');

            $lines = OrderDetail::where('order_id', $order->id)->orderBy('id')->lockForUpdate()->get();
            abort_unless($lines->isNotEmpty(), 409, 'Order lines required.');
            $weights = [];
            foreach ($lines as $line) { $weights[(string) $line->id] = $this->minor($line->getRawOriginal('price')); }
            $discounts = $this->policy->allocate($this->minor($order->getRawOriginal('coupon_discount') ?? '0'), $weights);

            $snapshots = []; $orderNet = '0';
            foreach ($lines as $line) {
                $gross = $weights[(string) $line->id];
                $discount = $discounts[(string) $line->id];
                $tax = $this->minor($line->getRawOriginal('tax') ?? '0');
                $shipping = $this->minor($line->getRawOriginal('shipping_cost') ?? '0');
                abort_unless(bccomp($discount, $gross, 0) <= 0, 409, 'Saved discount exceeds merchandise value.');
                $net = bcadd(bcsub($gross, $discount, 0), bcadd($tax, $shipping, 0), 0);
                abort_unless(bccomp($net, '0', 0) > 0, 409, 'A refundable line must have positive saved net value.');
                $quantity = filter_var($line->getRawOriginal('quantity'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                abort_unless($quantity !== false && $quantity <= 100000, 409, 'Saved quantity requires review.');
                $unitWeights = array_fill(0, $quantity, '1');
                $units = array_values($this->policy->allocate($net, $unitWeights));
                $canonical = [
                    'order_detail_id' => (int) $line->id, 'quantity' => $quantity,
                    'gross_minor' => $gross, 'discount_minor' => $discount, 'tax_minor' => $tax,
                    'shipping_minor' => $shipping, 'net_minor' => $net, 'unit_net_minor' => $units,
                    'currency' => $capture['currency'], 'policy_reference' => RefundPolicy::REFERENCE,
                    'payment_reference' => $capture['payment_reference'], 'capture_reference' => $capture['capture_reference'],
                    'delivery_reference' => $delivery['reference'],
                ];
                $allocationReference = 'allocation:sha256:'.hash('sha256', json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
                $eligibleUntil = $this->policy->automaticDeadline($delivery['verified_at']);
                $existing = RefundAllocationSnapshot::where('order_detail_id', $line->id)->lockForUpdate()->first();
                if ($existing) {
                    abort_unless($existing->allocation_reference === $allocationReference, 409, 'Existing refund allocation differs; reconciliation required.');
                    $entitlement = RefundEntitlement::where('order_detail_id', $line->id)->lockForUpdate()->first();
                    abort_unless($entitlement && $entitlement->allocation_reference === $allocationReference
                        && $entitlement->net_minor === $existing->net_minor && $entitlement->payment_reference === $capture['payment_reference'],
                        409, 'Existing refund entitlement differs; reconciliation required.');
                    $snapshots[] = $existing; $orderNet = bcadd($orderNet, $existing->net_minor, 0); continue;
                }
                $id = DB::table('refund_allocation_snapshots')->insertGetId([
                    'order_detail_id' => $line->id, 'order_id' => $order->id, 'user_id' => $order->user_id, 'seller_id' => $line->seller_id,
                    'quantity' => $quantity, 'gross_minor' => $gross, 'discount_minor' => $discount, 'tax_minor' => $tax,
                    'shipping_minor' => $shipping, 'net_minor' => $net, 'unit_net_minor' => json_encode($units, JSON_THROW_ON_ERROR),
                    'currency' => $capture['currency'], 'currency_exponent' => 2, 'policy_reference' => RefundPolicy::REFERENCE,
                    'payment_reference' => $capture['payment_reference'], 'capture_reference' => $capture['capture_reference'],
                    'delivery_reference' => $delivery['reference'], 'allocation_reference' => $allocationReference,
                    'eligible_until' => $eligibleUntil, 'verified_at' => $capture['verified_at'], 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('refund_entitlements')->insert([
                    'order_detail_id' => $line->id, 'order_id' => $order->id, 'user_id' => $order->user_id, 'seller_id' => $line->seller_id,
                    'currency' => $capture['currency'], 'currency_exponent' => 2, 'net_minor' => $net,
                    'payment_reference' => $capture['payment_reference'], 'allocation_reference' => $allocationReference,
                    'policy_reference' => RefundPolicy::REFERENCE, 'eligibility_reference' => $delivery['reference'],
                    'eligible_until' => $eligibleUntil, 'verified_at' => $capture['verified_at'], 'created_at' => now(), 'updated_at' => now(),
                ]);
                $snapshots[] = RefundAllocationSnapshot::findOrFail($id); $orderNet = bcadd($orderNet, $net, 0);
            }
            abort_unless($orderNet === $this->minor($order->getRawOriginal('grand_total')), 409, 'Saved line allocation does not conserve the order total.');
            return $snapshots;
        }, 3);
    }

    private function capture(array $capture): array
    {
        foreach (['provider', 'provider_account_reference', 'payment_reference', 'capture_reference', 'total_minor', 'currency', 'status', 'verified_at'] as $field) {
            abort_unless(isset($capture[$field]) && is_scalar($capture[$field]) && trim((string) $capture[$field]) !== '', 422, "Verified capture $field is required.");
        }
        abort_unless(($capture['status'] ?? null) === 'captured', 409, 'Authoritative captured payment required.');
        abort_unless(($capture['currency'] ?? null) === 'PKR', 409, 'Policy v1 supports PKR only.');
        abort_unless(preg_match('/^[1-9][0-9]{0,17}$/D', (string) $capture['total_minor']) === 1, 409);
        abort_unless(filter_var($capture['combined_order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false, 422);
        foreach (['provider', 'provider_account_reference', 'payment_reference', 'capture_reference'] as $field) {
            abort_unless(strlen((string) $capture[$field]) <= 255, 422);
        }
        $capture['combined_order_id'] = (int) $capture['combined_order_id'];
        $capture['total_minor'] = (string) $capture['total_minor'];
        $capture['verified_at'] = CarbonImmutable::parse($capture['verified_at']);
        return $capture;
    }

    private function delivery(array $delivery): array
    {
        abort_unless(($delivery['status'] ?? null) === 'delivered' && isset($delivery['reference'], $delivery['verified_at']), 409, 'Verified delivery evidence required.');
        abort_unless(is_string($delivery['reference']) && trim($delivery['reference']) !== '' && strlen($delivery['reference']) <= 255, 422);
        $delivery['verified_at'] = CarbonImmutable::parse($delivery['verified_at']);
        return $delivery;
    }

    private function minor($decimal): string
    {
        $value = (string) $decimal;
        abort_unless(preg_match('/^(?:0|[1-9][0-9]{0,15})(?:\.([0-9]{1,2}))?$/D', $value, $matches) === 1, 409, 'Saved decimal amount requires reconciliation.');
        $fraction = str_pad($matches[1] ?? '', 2, '0');
        return ltrim(strtok($value, '.').$fraction, '0') ?: '0';
    }
}
