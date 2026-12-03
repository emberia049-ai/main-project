<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\ProductStock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderCancellationService
{
    /**
     * Cancel an order and restore its recorded inventory pools exactly once.
     *
     * Returns false when another request has already cancelled this order.
     */
    public function cancel(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId): bool {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $current = DeliveryStatus::tryFromLoose((string) $order->delivery_status);

            if ($current === DeliveryStatus::Cancelled) {
                return false;
            }

            if ($current === null || !$current->canTransitionTo(DeliveryStatus::Cancelled)) {
                throw ValidationException::withMessages([
                    'delivery' => 'This order cannot be cancelled.',
                ]);
            }

            $details = OrderDetail::query()
                ->where('order_id', $order->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($details as $detail) {
                $status = DeliveryStatus::tryFromLoose((string) $detail->delivery_status);
                if ($status === DeliveryStatus::Delivered) {
                    throw ValidationException::withMessages([
                        'delivery' => 'An order with a delivered line cannot be cancelled as a whole.',
                    ]);
                }
                if ($status === null) {
                    throw ValidationException::withMessages([
                        'delivery' => 'An order line has an unknown fulfillment status.',
                    ]);
                }
            }

            $restorableDetails = $details->filter(static fn (OrderDetail $detail): bool => DeliveryStatus::tryFromLoose((string) $detail->delivery_status) !== DeliveryStatus::Cancelled);
            $this->restoreInventory($restorableDetails);

            $order->delivery_viewed = '0';
            $order->delivery_status = DeliveryStatus::Cancelled->value;
            $order->save();
            $this->refundWalletIfPaid($order);

            return true;
        }, 3);
    }

    /**
     * Cancel only the lines owned by one seller. The parent order remains open
     * while any other seller line is still active.
     */
    public function cancelSellerLines(int $orderId, int $sellerId): bool
    {
        return DB::transaction(function () use ($orderId, $sellerId): bool {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $current = DeliveryStatus::tryFromLoose((string) $order->delivery_status);
            if ($current === null || !$current->canTransitionTo(DeliveryStatus::Cancelled)) {
                throw ValidationException::withMessages([
                    'delivery' => 'This order cannot be cancelled.',
                ]);
            }

            $details = OrderDetail::query()
                ->where('order_id', $order->id)
                ->where('seller_id', $sellerId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'delivery' => 'This seller has no lines on the order.',
                ]);
            }

            $pendingDetails = $details->filter(function (OrderDetail $detail): bool {
                $status = DeliveryStatus::tryFromLoose((string) $detail->delivery_status);
                if ($status === DeliveryStatus::Cancelled) {
                    return false;
                }
                if ($status === null || !$status->canTransitionTo(DeliveryStatus::Cancelled)) {
                    throw ValidationException::withMessages([
                        'delivery' => 'An order line cannot be cancelled from its current state.',
                    ]);
                }
                return true;
            });

            if ($pendingDetails->isEmpty()) {
                return false;
            }

            $this->restoreInventory($pendingDetails);

            if (!OrderDetail::query()->where('order_id', $order->id)->where('delivery_status', '!=', DeliveryStatus::Cancelled->value)->exists()) {
                $order->delivery_viewed = '0';
                $order->delivery_status = DeliveryStatus::Cancelled->value;
                $order->save();
                $this->refundWalletIfPaid($order);
            }

            return true;
        }, 3);
    }

    /**
     * Locks inventory in checkout's product -> stock -> seller-pool order.
     * Missing or duplicate physical stock rows fail the whole cancellation.
     *
     * @param Collection<int, OrderDetail> $details
     */
    private function restoreInventory(Collection $details): void
    {
        if ($details->isEmpty()) {
            return;
        }

        $productIds = $details->pluck('product_id')->map(static fn ($id): int => (int) $id)->unique()->sort()->values();
        $products = Product::query()
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($products->count() !== $productIds->count()) {
            throw ValidationException::withMessages([
                'delivery' => 'A recorded product is unavailable; inventory was not restored.',
            ]);
        }

        $physicalDetails = $details->filter(static fn (OrderDetail $detail): bool => (int) $products->get((int) $detail->product_id)->digital !== 1);
        $stockKeys = $physicalDetails->map(static fn (OrderDetail $detail): array => [
            'product_id' => (int) $detail->product_id,
            'variant' => (string) ($detail->variation ?? ''),
        ])->unique(static fn (array $key): string => $key['product_id']."\x1f".$key['variant'])->values();

        $stocks = collect();
        if ($stockKeys->isNotEmpty()) {
            $stockRows = ProductStock::query()
                ->where(function ($query) use ($stockKeys): void {
                    foreach ($stockKeys->values() as $index => $key) {
                        $whereMethod = $index === 0 ? 'where' : 'orWhere';
                        $query->{$whereMethod}(function ($match) use ($key): void {
                            $match->where('product_id', $key['product_id'])->where('variant', $key['variant']);
                        });
                    }
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $stocks = $stockRows->groupBy(static fn (ProductStock $stock): string => (int) $stock->product_id."\x1f".(string) $stock->variant);
        }

        $sellerMapIds = $details->filter(static fn (OrderDetail $detail): bool => (bool) $detail->commercial_stock_consumed)
            ->pluck('seller_map_id')
            ->filter()
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->sort()
            ->values();
        $sellerMaps = $sellerMapIds->isEmpty()
            ? collect()
            : ProductSellerMap::query()->whereIn('id', $sellerMapIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($details as $detail) {
            $product = $products->get((int) $detail->product_id);
            if ((int) $product->digital !== 1) {
                $key = (int) $detail->product_id."\x1f".(string) ($detail->variation ?? '');
                $matchingStocks = $stocks->get($key, collect());
                if ($matchingStocks->count() !== 1) {
                    throw ValidationException::withMessages([
                        'delivery' => 'The exact physical stock row is missing or ambiguous; inventory was not restored.',
                    ]);
                }

                $stock = $matchingStocks->first();
                $stock->qty = (int) $stock->qty + (int) $detail->quantity;
                $stock->save();

                $product->num_of_sale = max(0, (int) $product->num_of_sale - (int) $detail->quantity);
                $product->save();
            }

            if ((bool) $detail->commercial_stock_consumed) {
                $sellerMap = $detail->seller_map_id ? $sellerMaps->get((int) $detail->seller_map_id) : null;
                if (!$sellerMap) {
                    throw ValidationException::withMessages([
                        'delivery' => 'The recorded seller stock pool is unavailable; inventory was not restored.',
                    ]);
                }

                if ($sellerMap->commercial_stock !== null) {
                    $sellerMap->commercial_stock = (int) $sellerMap->commercial_stock + (int) $detail->quantity;
                    $sellerMap->save();
                }
            }

            $detail->delivery_status = DeliveryStatus::Cancelled->value;
            $detail->save();
        }
    }

    private function refundWalletIfPaid(Order $order): void
    {
        if ($order->payment_type !== 'wallet' || $order->payment_status !== 'paid') {
            return;
        }

        if (!app(WalletOrderRefund::class)->refundIfWalletPaid($order, auth()->user())) {
            throw ValidationException::withMessages([
                'payment' => 'The wallet refund could not be recorded; cancellation was rolled back.',
            ]);
        }
    }
}
