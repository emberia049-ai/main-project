<?php

namespace App\Services;

use App\Exceptions\StockUnavailable;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Support\Collection;

class CheckoutStock
{
    /**
     * Validate every physical cart line before decrementing any stock.
     * The caller must keep this method and all order/cart writes in one DB transaction.
     */
    public function reserve(Collection $carts): void
    {
        $requirements = [];
        foreach ($carts as $cart) {
            $quantity = filter_var($cart->quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($quantity === false) {
                throw new StockUnavailable();
            }

            $product = Product::query()->without('thumbnail')->find($cart->product_id);
            if (!$product) {
                throw new StockUnavailable();
            }
            if ((int) $product->digital === 1) {
                continue;
            }

            $stock = ProductStock::query()
                ->where('product_id', $product->id)
                ->where('variant', (string) $cart->variation)
                ->first();
            if (!$stock) {
                throw new StockUnavailable((string) $product->name);
            }

            if (!isset($requirements[$stock->id])) {
                $requirements[$stock->id] = ['quantity' => 0, 'name' => (string) $product->name];
            }
            $requirements[$stock->id]['quantity'] += $quantity;
        }

        if ($requirements === []) {
            return;
        }

        ksort($requirements, SORT_NUMERIC);
        $stocks = ProductStock::query()->whereIn('id', array_keys($requirements))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        if ($stocks->count() !== count($requirements)) {
            throw new StockUnavailable();
        }

        // Validate the complete cart while all stock rows are locked. No row is
        // changed until every group is known to be satisfiable.
        foreach ($requirements as $stockId => $required) {
            if ((int) $stocks[$stockId]->qty < $required['quantity']) {
                throw new StockUnavailable($required['name']);
            }
        }

        foreach ($requirements as $stockId => $required) {
            $stock = $stocks[$stockId];
            $stock->qty = (int) $stock->qty - $required['quantity'];
            $stock->save();
        }
    }
}
