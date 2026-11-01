<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DeliveryEarning
{
    public function deliver(int $orderId, User $actor): Order
    {
        return DB::transaction(function () use ($orderId, $actor) {
            $order = Order::query()
                ->whereKey($orderId)
                ->whereHas('orderDetails', fn ($query) => $query->where('seller_id', $actor->id))
                ->lockForUpdate()
                ->firstOrFail();

            $details = OrderDetail::query()
                ->where('order_id', $order->id)
                ->where('seller_id', $actor->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($details->isEmpty()) {
                abort(404);
            }

            foreach ($details as $detail) {
                if ($order->payment_status === 'paid') {
                    $this->creditSavedEntitlements($order, $detail, $actor);
                    $detail->payment_status = 'paid';
                }

                $detail->delivery_status = 'delivered';
                $detail->save();
            }

            $remaining = OrderDetail::query()
                ->where('order_id', $order->id)
                ->where('delivery_status', '!=', 'delivered')
                ->exists();

            if (!$remaining) {
                $order->delivery_status = 'delivered';
                $order->delivery_viewed = '0';
                $order->delivered_date = $order->delivered_date ?: now();
                $order->save();
            }

            return $order->fresh();
        }, 3);
    }

    private function creditSavedEntitlements(Order $order, OrderDetail $detail, User $actor): void
    {
        $entries = [
            ['kind' => 'seller', 'user_id' => (int) $detail->seller_id, 'amount' => $detail->seller_profit_amount],
            ['kind' => 'source_seller', 'user_id' => (int) $detail->source_seller_id, 'amount' => $detail->source_seller_profit_amount],
        ];

        $adminMinor = $this->toMinor($detail->admin_profit_amount);
        if (bccomp($adminMinor, '0', 0) === 1) {
            $entries[] = ['kind' => 'admin', 'user_id' => $this->adminUserId(), 'amount' => $detail->admin_profit_amount];
        }

        $entries = array_values(array_filter($entries, fn ($entry) => $entry['user_id'] > 0 && bccomp($this->toMinor($entry['amount']), '0', 0) === 1));
        $userIds = array_values(array_unique(array_column($entries, 'user_id')));
        sort($userIds, SORT_NUMERIC);

        // Lock beneficiary identities in deterministic order. This also serializes
        // first-wallet creation for two different details benefiting the same user.
        $users = User::query()->whereIn('id', $userIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        if ($users->count() !== count($userIds)) {
            throw new HttpException(409, 'An earning beneficiary no longer exists.');
        }

        foreach ($entries as $entry) {
            $minor = $this->toMinor($entry['amount']);
            $reference = "delivery:{$detail->id}:{$entry['kind']}:{$entry['user_id']}";

            if (DB::table('delivery_earning_operations')->where('reference', $reference)->exists()) {
                continue;
            }

            $wallet = Wallet::query()->where('user_id', $entry['user_id'])->latest('id')->lockForUpdate()->first();
            if (!$wallet) {
                $wallet = new Wallet();
                $wallet->user_id = $entry['user_id'];
                $wallet->amount = '0.00';
                $wallet->save();
                $wallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            }

            $newBalanceMinor = bcadd($this->toMinor($wallet->amount), $minor, 0);
            $wallet->amount = $this->fromMinor($newBalanceMinor);
            $wallet->save();

            DB::table('wallet_transactions')->insert([
                'wallet_id' => $wallet->id,
                'user_id' => $entry['user_id'],
                'order_id' => $order->id,
                'amount' => $this->fromMinor($minor),
                'type' => 'credit',
                'source' => $reference,
                'source_user_id' => $actor->id,
                'description' => "{$entry['kind']} delivery earning for order detail #{$detail->id}",
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('delivery_earning_operations')->insert([
                'order_id' => $order->id,
                'order_detail_id' => $detail->id,
                'beneficiary_user_id' => $entry['user_id'],
                'wallet_id' => $wallet->id,
                'kind' => $entry['kind'],
                'amount_minor' => $minor,
                'currency' => 'PKR',
                'triggered_by_user_id' => $actor->id,
                'reference' => $reference,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function adminUserId(): int
    {
        $configured = (int) config('commerce.earning_admin_user_id', 0);
        if ($configured > 0) {
            return $configured;
        }

        $admins = User::query()->where('user_type', 'admin')->orderBy('id')->limit(2)->pluck('id');
        if ($admins->count() !== 1) {
            throw new HttpException(409, 'A unique earning administrator is not configured.');
        }

        return (int) $admins->first();
    }

    private function toMinor($value): string
    {
        $value = trim((string) ($value ?? '0'));
        if (!preg_match('/^(0|[1-9][0-9]{0,15})(?:\.([0-9]{1,2}))?$/', $value, $matches)) {
            throw new HttpException(409, 'Saved earning amount is not an exact non-negative two-decimal value.');
        }

        return bcadd(bcmul($matches[1], '100', 0), str_pad($matches[2] ?? '', 2, '0'), 0);
    }

    private function fromMinor(string $minor): string
    {
        return bcdiv($minor, '100', 2);
    }
}
