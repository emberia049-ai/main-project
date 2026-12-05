<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\ProductStock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class CustomerCheckout
{
    public function assertPurchasable(?Product $product, ?ProductSellerMap $map, string $field = 'skin_code'): ProductSellerMap
    {
        if (!$product) {
            throw ValidationException::withMessages([
                $field => 'That product was not found.',
            ]);
        }
        if (!$map || (int) $map->product_id !== (int) $product->id) {
            throw ValidationException::withMessages([
                $field => 'That SKIN was not found.',
            ]);
        }
        if ((int) $product->approved !== 1) {
            throw ValidationException::withMessages([
                $field => 'That product is not approved.',
            ]);
        }
        if ((int) $product->published !== 1) {
            throw ValidationException::withMessages([
                $field => 'That product is not published.',
            ]);
        }
        if ((int) $map->imported !== 1 || $map->is_live === false) {
            throw ValidationException::withMessages([
                $field => 'That store listing is not available.',
            ]);
        }
        $this->assertLineage($map);

        return $map;
    }

    public function assertQuantity($quantity): int
    {
        if (is_string($quantity)) {
            $quantity = trim($quantity);
        }
        if (!is_numeric($quantity) || (string) (int) $quantity !== (string) $quantity || (int) $quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Enter a quantity of at least 1.',
            ]);
        }

        return (int) $quantity;
    }

    public function assertStock(?Product $product, ?ProductSellerMap $map, int $quantity, string $variation = ''): void
    {
        $available = $this->availableStock($product, $map, $variation);
        if ($available !== null && $quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => 'The requested quantity is greater than the available quantity.',
            ]);
        }
    }

    public function availableStock(?Product $product, ?ProductSellerMap $map, string $variation = ''): ?int
    {
        if (!$product) {
            return null;
        }
        $catalog = null;
        if ((int) $product->digital !== 1) {
            $matchingStocks = ProductStock::query()
                ->where('product_id', $product->id)
                ->where('variant', $variation)
                ->orderBy('id')
                ->get();
            if ($matchingStocks->count() > 1) {
                throw ValidationException::withMessages(['quantity' => 'The requested product variant has ambiguous stock records.']);
            }
            if ($matchingStocks->isNotEmpty()) {
                $catalog = (int) $matchingStocks->first()->qty;
            } elseif (ProductStock::query()->where('product_id', $product->id)->exists()) {
                $catalog = 0;
            }
        }
        $commercial = null;
        if ($map !== null && $map->commercial_stock !== null) {
            $commercial = (int) $map->commercial_stock;
        }
        if ($catalog === null && $commercial === null) {
            return null;
        }
        if ($catalog === null) {
            return $commercial;
        }
        if ($commercial === null) {
            return $catalog;
        }

        return min($catalog, $commercial);
    }

    public function unitPrice(Product $product, ?ProductSellerMap $map): float
    {
        if ($map !== null) {
            $store = $map->customerUnitPriceRupees();
            if ($store !== null) {
                return (float) $store;
            }
        }
        if (discount_in_percentage($product) > 0) {
            return (float) home_discounted_base_price($product, false);
        }

        return (float) home_base_price($product, false);
    }

    public function place(User $customer, array $shipping, ?string $checkoutKey = null): CombinedOrder
    {
        $method = $shipping['payment_method'] ?? null;
        if (!is_string($method) || !in_array($method, $this->allowedPaymentMethods(), true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Choose an approved, enabled payment method.',
            ]);
        }

        return $this->placeOrder($customer, $shipping, $method, $checkoutKey);
    }

    public function allowedPaymentMethods(): array
    {
        if (config('commerce.customer_checkout_cod_only')) {
            return ['cash_on_delivery'];
        }

        $enabledMethods = [];
        foreach (config('payments', []) as $key => $paymentConfig) {
            if (is_array($paymentConfig) && ($paymentConfig['type'] ?? null) === 'gateway' && ($paymentConfig['enabled'] ?? false)) {
                $enabledMethods[] = (string) $key;
            }
        }
        return $enabledMethods;
    }

    private function placeOrder(User $customer, array $shipping, string $method, ?string $checkoutKey): CombinedOrder
    {
        try {
            return DB::transaction(function () use ($customer, $shipping, $method, $checkoutKey) {
            if ($checkoutKey !== null) {
                $existing = CombinedOrder::query()
                    ->where('user_id', $customer->id)
                    ->where('checkout_key', $checkoutKey)
                    ->first();
                if ($existing) {
                    if ($existing->payment_method !== $method) {
                        throw ValidationException::withMessages(['checkout_key' => 'This checkout request was already used with another payment method.']);
                    }
                    return $existing->fresh('orders');
                }
            }
            $carts = Cart::query()
                ->where('user_id', $customer->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($carts->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is empty.',
                ]);
            }

            $mapIds = [];
            $candidateMapIds = [];
            foreach ($carts as $item) {
                $quantity = $this->assertQuantity($item->quantity);
                $candidate = ProductSellerMap::resolveByCartSkin($item->skin_code);
                if (!$candidate) {
                    throw ValidationException::withMessages(['skin_code' => 'That SKIN was not found.']);
                }
                $mapIds[] = (int) $candidate->id;
                $candidateMapIds[(int) $item->id] = (int) $candidate->id;
            }

            $productIds = $carts->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->sort()->values();
            $products = Product::query()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $maps = ProductSellerMap::query()->whereIn('id', array_values(array_unique($mapIds)))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $prepared = [];
            $stockRequirements = [];
            $mapRequirements = [];

            foreach ($carts as $item) {
                $product = $products->get((int) $item->product_id);
                $map = $maps->get($candidateMapIds[(int) $item->id] ?? 0);
                $map = $this->assertPurchasable($product, $map);
                $quantity = $this->assertQuantity($item->quantity);
                $variation = (string) ($item->variation ?? '');
                $stock = null;

                if ((int) $product->digital !== 1) {
                    $matchingStocks = ProductStock::query()
                        ->where('product_id', $product->id)
                        ->where('variant', $variation)
                        ->orderBy('id')
                        ->get();
                    if ($matchingStocks->count() > 1) {
                        throw ValidationException::withMessages(['quantity' => 'The requested product variant has ambiguous stock records.']);
                    }
                    if ($matchingStocks->isEmpty() && ProductStock::query()->where('product_id', $product->id)->exists()) {
                        throw ValidationException::withMessages(['quantity' => 'The requested product variant is unavailable.']);
                    }
                    $stock = $matchingStocks->first();
                    if ($stock) {
                        $stockRequirements[$stock->id] = ($stockRequirements[$stock->id] ?? 0) + $quantity;
                    }
                }

                if ($map->commercial_stock !== null) {
                    $mapRequirements[$map->id] = ($mapRequirements[$map->id] ?? 0) + $quantity;
                }

                $prepared[] = [
                    'cart_id' => (int) $item->id,
                    'product' => $product,
                    'map' => $map,
                    'stock_id' => $stock?->id,
                    'variation' => $variation,
                    'quantity' => $quantity,
                    'unit_price' => $this->unitPrice($product, $map),
                ];
            }

            if ($stockRequirements !== []) {
                ksort($stockRequirements, SORT_NUMERIC);
                $stocks = ProductStock::query()->whereIn('id', array_keys($stockRequirements))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                if ($stocks->count() !== count($stockRequirements)) {
                    throw ValidationException::withMessages(['quantity' => 'Product stock changed during checkout.']);
                }
                foreach ($stockRequirements as $stockId => $required) {
                    if ((int) $stocks[$stockId]->qty < $required) {
                        throw ValidationException::withMessages(['quantity' => 'The requested quantity is greater than the available variant stock.']);
                    }
                }
            } else {
                $stocks = collect();
            }

            foreach ($mapRequirements as $mapId => $required) {
                if ((int) $maps[$mapId]->commercial_stock < $required) {
                    throw ValidationException::withMessages(['quantity' => 'The requested quantity is greater than the available seller offer stock.']);
                }
            }

            $plan = $this->planSellerOrders($prepared);
            if (count($plan['orders']) > 1 && !config('commerce.combined_payment_enabled', false)) {
                throw ValidationException::withMessages([
                    'cart' => 'This cart contains more than one seller. Mixed-seller payment is unavailable until one payment can cover and reconcile every seller order.',
                ]);
            }

            $combined = new CombinedOrder();
            $combined->user_id = $customer->id;
            // Store shipping address without payment_method in JSON
            $addressData = $shipping;
            unset($addressData['payment_method']);
            $combined->shipping_address = json_encode($addressData);
            $combined->order_type = 'personal';
            $combined->status = 'pending';
            $combined->payment_method = $method;
            $combined->checkout_key = $checkoutKey;
            $combined->grand_total = 0;
            $combined->save();

            // One child order per seller, each carrying its own lines and lineage
            // snapshots; the combined order carries the single conserved total.
            foreach ($plan['orders'] as $sellerPlan) {
                $order = new Order();
                $order->combined_order_id = $combined->id;
                $order->user_id = $customer->id;
                $order->seller_id = $sellerPlan['seller_id'];
                $order->shipping_address = $combined->shipping_address;
                $order->payment_type = $method;
                $order->payment_status = 'unpaid';
                $order->delivery_status = 'pending';
                $order->delivery_viewed = '0';
                $order->payment_status_viewed = '0';
                $order->code = date('Ymd-His').random_int(10, 99);
                $order->date = time();
                $order->grand_total = $sellerPlan['total_minor'] / 100;
                $order->save();

                foreach ($sellerPlan['lines'] as $line) {
                    $product = $line['product'];
                    $map = $line['map'];
                    $quantity = $line['quantity'];
                    $detail = new OrderDetail();
                    $detail->order_id = $order->id;
                    $detail->seller_id = $map->seller_id;
                    $detail->product_id = $product->id;
                    $detail->price = round($line['unit_price'] * $quantity, 2);
                    $detail->tax = 0;
                    $detail->shipping_cost = 0;
                    $detail->shipping_type = 'home_delivery';
                    $detail->quantity = $quantity;
                    $detail->variation = $line['variation'];
                    $detail->item_skin = $map->original_skin;
                    $detail->item_enc_skin = $map->encrypted_hash;
                    $detail->commercial_stock_consumed = $map->commercial_stock !== null;
                    $map->applyCommercialSnapshot($detail);
                    $detail->save();
                }
            }

            foreach ($stockRequirements as $stockId => $required) {
                $stock = $stocks[$stockId];
                $stock->qty = (int) $stock->qty - $required;
                $stock->save();
            }
            foreach ($mapRequirements as $mapId => $required) {
                $map = $maps[$mapId];
                $map->commercial_stock = (int) $map->commercial_stock - $required;
                $map->save();
            }

            $combined->grand_total = $plan['total_minor'] / 100;
            $combined->save();
            Cart::query()->where('user_id', $customer->id)->whereIn('id', $carts->pluck('id'))->delete();

            return $combined->fresh('orders');
            }, 3);
        } catch (QueryException $exception) {
            if ($checkoutKey !== null) {
                $existing = CombinedOrder::query()->where('user_id', $customer->id)->where('checkout_key', $checkoutKey)->first();
                if ($existing && $existing->payment_method === $method) {
                    return $existing->fresh('orders');
                }
            }
            throw $exception;
        }
    }

    /**
     * Group prepared checkout lines into one order per seller, conserving the
     * combined total exactly in minor units. Pure: performs no I/O.
     *
     * @param  array<int, array{product: Product, map: ProductSellerMap, quantity: int, unit_price: float}>  $prepared
     * @return array{orders: array<int, array{seller_id: int, total_minor: int, lines: array<int, array>}>, total_minor: int}
     */
    public function planSellerOrders(array $prepared): array
    {
        $orders = [];
        $totalMinor = 0;
        foreach ($prepared as $line) {
            $sellerId = (int) $line['map']->seller_id;
            $lineMinor = (int) round(((float) $line['unit_price']) * 100) * (int) $line['quantity'];
            if (!isset($orders[$sellerId])) {
                $orders[$sellerId] = ['seller_id' => $sellerId, 'total_minor' => 0, 'lines' => []];
            }
            $orders[$sellerId]['lines'][] = $line;
            $orders[$sellerId]['total_minor'] += $lineMinor;
            $totalMinor += $lineMinor;
        }

        return ['orders' => array_values($orders), 'total_minor' => $totalMinor];
    }

    private function assertLineage(ProductSellerMap $map): void
    {
        $seen = [];
        $current = $map;
        $guard = 0;
        while ($current) {
            if (isset($seen[$current->id])) {
                $this->invalidLineage();
            }
            $seen[$current->id] = true;
            if (!$current->parent_map_id) {
                $depth = (int) $current->lineage_depth;
                if (!in_array($depth, [0, 1], true)) {
                    $this->invalidLineage();
                }
                break;
            }
            $parent = ProductSellerMap::query()->find($current->parent_map_id);
            if (!$parent || (int) $parent->product_id !== (int) $current->product_id) {
                $this->invalidLineage();
            }
            if ((int) $current->lineage_depth !== ((int) $parent->lineage_depth) + 1) {
                $this->invalidLineage();
            }
            $current = $parent;
            $guard++;
            if ($guard > 8) {
                $this->invalidLineage();
            }
        }
    }

    private function invalidLineage(): void
    {
        throw ValidationException::withMessages([
            'skin_code' => 'That SKIN lineage chain is not valid.',
        ]);
    }

}
