<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ManualCodPaymentConfirmation
{
    public function canConfirm(Order $order): bool
    {
        if ($order->payment_status === 'paid' || $order->payment_type !== 'cash_on_delivery'
            || !Schema::hasTable('courier_cod_collections')) {
            return false;
        }

        $collection = DB::table('courier_cod_collections')
            ->where('order_id', $order->id)
            ->where('delivery_boy_id', $order->assign_delivery_boy)
            ->first();

        $collectedMinor = $collection ? $this->minorUnits($collection->amount) : null;
        $orderMinor = $this->minorUnits($order->grand_total);

        return $collectedMinor !== null && $orderMinor !== null && $orderMinor > 0 && $collectedMinor === $orderMinor;
    }

    public function confirm(int $orderId, User $actor): array
    {
        return DB::transaction(function () use ($orderId, $actor): array {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();

            if ($order->payment_status === 'paid') {
                return ['order' => $order, 'changed' => false];
            }

            if ($order->payment_type !== 'cash_on_delivery') {
                throw ValidationException::withMessages([
                    'payment' => 'Manual confirmation is limited to collected cash-on-delivery orders.',
                ]);
            }

            if (!Schema::hasTable('courier_cod_collections')) {
                throw ValidationException::withMessages([
                    'payment' => 'Cash collection evidence is unavailable.',
                ]);
            }

            $collection = DB::table('courier_cod_collections')
                ->where('order_id', $order->id)
                ->where('delivery_boy_id', $order->assign_delivery_boy)
                ->lockForUpdate()
                ->first();

            $collectedMinor = $collection ? $this->minorUnits($collection->amount) : null;
            $orderMinor = $this->minorUnits($order->grand_total);
            if ($collectedMinor === null || $orderMinor === null || $orderMinor <= 0 || $collectedMinor !== $orderMinor) {
                throw ValidationException::withMessages([
                    'payment' => 'A matching courier cash-collection record is required before confirming payment.',
                ]);
            }

            if (Schema::hasTable('payment_intents')) {
                $intent = DB::table('payment_intents')->where('order_id', $order->id)->lockForUpdate()->first();
                if ($intent) {
                    if ($intent->method !== 'cash_on_delivery' || !in_array($intent->status, ['pending', 'paid'], true)) {
                        throw ValidationException::withMessages(['payment' => 'The payment intent does not match cash-on-delivery confirmation.']);
                    }
                    if ($intent->status !== 'paid') {
                        $history = json_decode($intent->history, true) ?: [];
                        $history[] = [
                            'status' => 'paid',
                            'source' => 'courier_cod_collection',
                            'collection_id' => (int) $collection->id,
                            'confirmed_by' => (int) $actor->id,
                            'at' => now()->toDateTimeString(),
                        ];
                        DB::table('payment_intents')->where('id', $intent->id)->update([
                            'status' => 'paid',
                            'history' => json_encode($history),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            $order->payment_status = 'paid';
            $order->payment_status_viewed = '0';
            $order->save();

            foreach ($order->orderDetails as $detail) {
                $detail->payment_status = 'paid';
                $detail->save();
            }

            if ($order->combined_order_id) {
                $combined = $order->combinedOrder()->lockForUpdate()->first();
                if ($combined) {
                    $allPaid = Order::query()
                        ->where('combined_order_id', $combined->id)
                        ->where('payment_status', '!=', 'paid')
                        ->doesntExist();
                    if ($allPaid) {
                        $combined->payment_status = 'paid';
                        $combined->save();
                    }
                }
            }

            app(DeliveryEarning::class)->releaseDelivered($order, $actor);

            return ['order' => $order, 'changed' => true];
        }, 3);
    }

    private function minorUnits(mixed $amount): ?int
    {
        $value = trim((string) $amount);
        if (!preg_match('/^(0|[1-9]\d*)(?:\.(\d{1,2}))?$/', $value, $matches)) {
            return null;
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
    }
}
