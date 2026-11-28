<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\User;
use Illuminate\Support\Facades\DB;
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

    public function assertStock(?Product $product, ?ProductSellerMap $map, int $quantity): void
    {
        $available = $this->availableStock($product, $map);
        if ($available !== null && $quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => 'The requested quantity is greater than the available quantity.',
            ]);
        }
    }

    public function availableStock(?Product $product, ?ProductSellerMap $map): ?int
    {
        if (!$product) {
            return null;
        }
        $catalog = null;
        if (count($product->stocks) > 0) {
            $catalog = $product->stocks[0]->qty ?? null;
            $catalog = $catalog !== null ? (int) $catalog : null;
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

    public function place(User $customer, array $shipping): CombinedOrder
    {
        $carts = Cart::query()->where('user_id', $customer->id)->get();
        if ($carts->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => 'Your cart is empty.',
            ]);
        }

        $method = $shipping['payment_method'] ?? 'cash_on_delivery';

        return DB::transaction(function () use ($customer, $shipping, $carts, $method) {
            $combined = new CombinedOrder();
            $combined->user_id = $customer->id;
            // Store shipping address without payment_method in JSON
            $addressData = $shipping;
            unset($addressData['payment_method']);
            $combined->shipping_address = json_encode($addressData);
            $combined->order_type = 'personal';
            $combined->status = 'pending';
            $combined->payment_method = $method;
            $combined->grand_total = 0;
            $combined->save();

            $order = new Order();
            $order->combined_order_id = $combined->id;
            $order->user_id = $customer->id;
            $order->shipping_address = $combined->shipping_address;
            $order->payment_type = $method;
            $order->payment_status = 'unpaid';
            $order->delivery_status = 'pending';
            $order->delivery_viewed = '0';
            $order->payment_status_viewed = '0';
            $order->code = date('Ymd-His').random_int(10, 99);
            $order->date = time();
            $order->grand_total = 0;
            $order->save();

            $total = 0.0;
            foreach ($carts as $item) {
                $product = Product::with('stocks')->find($item->product_id);
                $map = ProductSellerMap::resolveByCartSkin($item->skin_code);
                $map = $this->assertPurchasable($product, $map);
                $quantity = $this->assertQuantity($item->quantity);
                $this->assertStock($product, $map, $quantity);
                $unit = $this->unitPrice($product, $map);
                $detail = new OrderDetail();
                $detail->order_id = $order->id;
                $detail->seller_id = $map->seller_id;
                $detail->product_id = $product->id;
                $detail->price = round($unit * $quantity, 2);
                $detail->tax = 0;
                $detail->shipping_cost = 0;
                $detail->shipping_type = 'home_delivery';
                $detail->quantity = $quantity;
                $detail->item_skin = $map->original_skin;
                $detail->item_enc_skin = $map->encrypted_hash;
                $map->applyCommercialSnapshot($detail);
                $detail->save();
                $this->consumeStock($product, $map, $quantity);
                $total += (float) $detail->price;
                $order->seller_id = $map->seller_id;
            }

            $order->grand_total = $total;
            $order->save();
            $combined->grand_total = $total;
            $combined->save();
            Cart::query()->where('user_id', $customer->id)->delete();

            return $combined->fresh('orders');
        });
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

    private function consumeStock(Product $product, ProductSellerMap $map, int $quantity): void
    {
        if ($map->commercial_stock !== null) {
            $map->commercial_stock = max(0, (int) $map->commercial_stock - $quantity);
            $map->save();
        }
        $stock = $product->stocks->first();
        if ($stock && $stock->qty !== null) {
            $stock->qty = max(0, (int) $stock->qty - $quantity);
            $stock->save();
        }
    }
}
