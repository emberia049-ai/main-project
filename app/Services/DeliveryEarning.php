<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DeliveryEarning
{
    private PlatformLedger $ledger;
    private $platformFee;
    private bool $ledgerApplied = false;

    public function __construct(?PlatformLedger $ledger = null, ?callable $platformFee = null)
    {
        $this->ledger = $ledger ?? new PlatformLedger();
        $this->platformFee = $platformFee;
    }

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

    public function releaseDelivered(Order $order, User $actor): void
    {
        $detailIds = OrderDetail::query()
            ->where('order_id', $order->id)
            ->where('delivery_status', 'delivered')
            ->orderBy('id')
            ->pluck('id');

        foreach ($detailIds as $detailId) {
            $this->releaseDetail((int) $order->id, (int) $detailId, $actor);
        }
    }

    public function releaseDetail(int $orderId, int $detailId, User $actor): void
    {
        DB::transaction(function () use ($orderId, $detailId, $actor) {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            $detail = OrderDetail::query()
                ->whereKey($detailId)
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->payment_status !== 'paid' || $detail->delivery_status !== 'delivered') {
                return;
            }

            $this->creditSavedEntitlements($order, $detail, $actor);
            $detail->payment_status = 'paid';
            $detail->save();
        }, 3);
    }

    private function creditSavedEntitlements(Order $order, OrderDetail $detail, User $actor): void
    {
        $this->ledgerApplied = false;
        if ($this->hasMerchandiseSnapshot($detail)) {
            $this->applyPlatformLedger($order, $detail);
            $this->ledgerApplied = true;
        }

        $storeBeneficiary = (int) ($detail->store_partner_id ?: $detail->seller_id);
        $entries = [
            ['kind' => 'seller', 'user_id' => $storeBeneficiary, 'amount' => $detail->seller_profit_amount],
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
                'description' => $this->ledgerApplied
                    ? "platform ledger {$entry['kind']} for order detail #{$detail->id}"
                    : "{$entry['kind']} delivery earning for order detail #{$detail->id}",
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

    private function hasMerchandiseSnapshot(OrderDetail $detail): bool
    {
        $attrs = $detail->getAttributes();

        return array_key_exists('upstream_merchandise_paisa', $attrs)
            && $attrs['upstream_merchandise_paisa'] !== null
            && array_key_exists('store_merchandise_paisa', $attrs)
            && $attrs['store_merchandise_paisa'] !== null;
    }

    private function applyPlatformLedger(Order $order, OrderDetail $detail): void
    {
        $qty = max(1, (int) ($detail->quantity ?? 1));
        $customer = (int) $detail->store_merchandise_paisa * $qty;
        $upstream = (int) $detail->upstream_merchandise_paisa * $qty;
        $fee = $this->feeMinor($detail, $upstream, $qty);

        try {
            $split = $this->ledger->settle($customer, $upstream, $fee, $this->discountMinor($order, $detail));
        } catch (InvalidArgumentException $e) {
            throw new HttpException(409, $e->getMessage());
        }

        $detail->seller_profit_amount = $this->fromMinor((string) $split['store_minor']);
        $detail->source_seller_profit_amount = $this->fromMinor((string) $split['upstream_minor']);
        $detail->admin_profit_amount = $this->fromMinor((string) $split['platform_minor']);
    }

    private function feeMinor(OrderDetail $detail, int $upstreamLine, int $qty): int
    {
        if ($this->platformFee) {
            return (int) ($this->platformFee)($detail, $upstreamLine, $qty);
        }

        $product = Product::query()->find($detail->product_id);
        if (!$product) {
            throw new HttpException(409, 'Platform ledger requires the ordered product.');
        }

        return app(CommissionResolverService::class)->platformFeeMinor(
            $product,
            (int) $detail->source_seller_id,
            $upstreamLine,
            $qty
        );
    }

    private function discountMinor(Order $order, OrderDetail $detail): int
    {
        $attrs = $detail->getAttributes();
        if (array_key_exists('discount', $attrs)) {
            $lineDiscount = $this->rupeesToMinor($attrs['discount']);
            if ($lineDiscount > 0) {
                return $lineDiscount;
            }
        }

        $orderAttrs = $order->getAttributes();
        if (!array_key_exists('coupon_discount', $orderAttrs)) {
            return 0;
        }

        $coupon = $this->rupeesToMinor($orderAttrs['coupon_discount']);
        if ($coupon <= 0) {
            return 0;
        }

        $siblings = OrderDetail::query()
            ->where('order_id', $order->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        $weights = [];
        foreach ($siblings as $sibling) {
            $siblingAttrs = $sibling->getAttributes();
            if (!array_key_exists('store_merchandise_paisa', $siblingAttrs) || $siblingAttrs['store_merchandise_paisa'] === null) {
                continue;
            }
            $qty = max(1, (int) ($sibling->quantity ?? 1));
            $weights[(int) $sibling->id] = (int) $siblingAttrs['store_merchandise_paisa'] * $qty;
        }

        if (!isset($weights[(int) $detail->id]) || array_sum($weights) <= 0) {
            return 0;
        }

        return $this->allocateDiscount($coupon, $weights)[(int) $detail->id] ?? 0;
    }

    private function allocateDiscount(int $couponMinor, array $weights): array
    {
        $total = array_sum($weights);
        $shares = [];
        $remainders = [];
        $assigned = 0;
        foreach ($weights as $id => $weight) {
            $shares[$id] = intdiv($couponMinor * $weight, $total);
            $remainders[$id] = ($couponMinor * $weight) % $total;
            $assigned += $shares[$id];
        }

        arsort($remainders);
        $left = $couponMinor - $assigned;
        foreach ($remainders as $id => $remainder) {
            if ($left <= 0) {
                break;
            }
            $shares[$id]++;
            $left--;
        }

        return $shares;
    }

    private function rupeesToMinor($value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        if ((float) $value < 0) {
            throw new HttpException(409, 'Discount is not an exact non-negative rupee amount.');
        }

        $normalized = number_format((float) $value, 2, '.', '');
        [$rupees, $paisa] = explode('.', $normalized);

        return ((int) $rupees * 100) + (int) $paisa;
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
