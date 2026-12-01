<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;

class PosCartPricing
{
    public static function lineGross(Cart $cart, Product $product): float
    {
        $unit = (float) cart_product_price($cart, $product, false, false);

        return $unit * (int) $cart->quantity;
    }

    public static function lineDiscountAmount(Cart $cart, Product $product): float
    {
        $gross = self::lineGross($cart, $product);
        $stored = max(0.0, (float) $cart->discount);

        return min($stored, $gross);
    }

    public static function lineTax(Cart $cart, Product $product): float
    {
        $gross = self::lineGross($cart, $product);
        if ($gross <= 0) {
            return 0.0;
        }
        $taxFull = (float) cart_product_tax($cart, $product, false) * (int) $cart->quantity;
        $ratio = (self::lineGross($cart, $product) - self::lineDiscountAmount($cart, $product)) / $gross;

        return round($taxFull * $ratio, 2);
    }

    /**
     * @return array{amount: float, message?: string}
     */
    public static function computeLineDiscountAmount(float $lineGross, string $type, float $value): array
    {
        if ($lineGross <= 0) {
            return ['amount' => 0.0, 'message' => translate('Invalid line amount')];
        }
        if ($value < 0) {
            return ['amount' => 0.0, 'message' => translate('Invalid discount value')];
        }

        $type = strtolower(trim($type));
        if ($type === 'percent') {
            if ($value > 100) {
                return ['amount' => 0.0, 'message' => translate('Invalid discount value')];
            }

            return ['amount' => round(min($lineGross, $lineGross * $value / 100), 2)];
        }
        if ($type === 'fixed' || $type === 'amount') {
            return ['amount' => round(min($lineGross, $value), 2)];
        }

        return ['amount' => 0.0, 'message' => translate('Invalid discount type')];
    }

    public static function computeOrderDiscountAmount(float $base, string $type, float $value): float
    {
        if ($base <= 0 || $value < 0) {
            return 0.0;
        }
        $type = strtolower(trim($type));
        if ($type === 'percent') {
            if ($value > 100) {
                return 0.0;
            }

            return round(min($base, $base * $value / 100), 2);
        }
        if ($type === 'fixed' || $type === 'amount') {
            return round(min($base, $value), 2);
        }

        return 0.0;
    }
}