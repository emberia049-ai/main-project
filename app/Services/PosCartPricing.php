<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;

class PosCartPricing
{
    public static function lineGross(Cart $cart, Product $product): float
    {
        return self::fromMinor(self::lineGrossMinor($cart, $product));
    }

    public static function lineDiscountAmount(Cart $cart, Product $product): float
    {
        return self::fromMinor(self::lineDiscountMinor($cart, $product));
    }

    public static function lineTax(Cart $cart, Product $product): float
    {
        return self::fromMinor(self::lineTaxMinor($cart, $product));
    }

    public static function lineGrossMinor(Cart $cart, Product $product): int
    {
        $unitMinor = self::toMinor(cart_product_price($cart, $product, false, false));

        return max(0, $unitMinor) * max(0, (int) $cart->quantity);
    }

    public static function lineDiscountMinor(Cart $cart, Product $product): int
    {
        return min(self::lineGrossMinor($cart, $product), max(0, self::toMinor($cart->discount)));
    }

    public static function lineTaxMinor(Cart $cart, Product $product): int
    {
        $qty = max(1, (int) $cart->quantity);
        $netMinor = max(0, self::lineGrossMinor($cart, $product) - self::lineDiscountMinor($cart, $product));

        if (!$product->relationLoaded('taxes')) {
            $product->load('taxes');
        }

        $taxSubMinor = 0;
        foreach ($product->taxes as $productTax) {
            if ($productTax->tax_type === 'percent') {
                $rateUnits = (int) round((float) $productTax->tax * 100, 0, PHP_ROUND_HALF_UP);
                $taxSubMinor += $netMinor * $rateUnits;
            } elseif ($productTax->tax_type === 'amount') {
                $taxSubMinor += self::toSubMinor($productTax->tax) * $qty;
            }
        }

        return max(0, intdiv($taxSubMinor + 5_000, 10_000));
    }

    /**
     * @return array{amount: float, message?: string}
     */
    public static function computeLineDiscountAmount(float $lineGross, string $type, float $value): array
    {
        $computed = self::computeLineDiscountMinor(self::toMinor($lineGross), $type, $value);
        if (isset($computed['message'])) {
            return ['amount' => 0.0, 'message' => $computed['message']];
        }

        return ['amount' => self::fromMinor($computed['minor'])];
    }

    /**
     * @return array{minor: int, message?: string}
     */
    public static function computeLineDiscountMinor(int $lineGrossMinor, string $type, float $value): array
    {
        if ($lineGrossMinor <= 0) {
            return ['minor' => 0, 'message' => translate('Invalid line amount')];
        }
        if ($value < 0) {
            return ['minor' => 0, 'message' => translate('Invalid discount value')];
        }

        $type = strtolower(trim($type));
        if ($type === 'percent') {
            if ($value > 100) {
                return ['minor' => 0, 'message' => translate('Invalid discount value')];
            }

            return ['minor' => min($lineGrossMinor, self::percentOfMinor($lineGrossMinor, $value))];
        }
        if ($type === 'fixed' || $type === 'amount') {
            return ['minor' => min($lineGrossMinor, max(0, self::toMinor($value)))];
        }

        return ['minor' => 0, 'message' => translate('Invalid discount type')];
    }

    public static function computeOrderDiscountAmount(float $base, string $type, float $value): float
    {
        return self::fromMinor(self::computeOrderDiscountMinor(self::toMinor($base), $type, $value));
    }

    public static function computeOrderDiscountMinor(int $baseMinor, string $type, float $value): int
    {
        if ($baseMinor <= 0 || $value < 0) {
            return 0;
        }
        $type = strtolower(trim($type));
        if ($type === 'percent') {
            if ($value > 100) {
                return 0;
            }

            return min($baseMinor, self::percentOfMinor($baseMinor, $value));
        }
        if ($type === 'fixed' || $type === 'amount') {
            return min($baseMinor, max(0, self::toMinor($value)));
        }

        return 0;
    }

    public static function fromMinor(int $amountMinor): float
    {
        return $amountMinor / 100;
    }

    private static function percentOfMinor(int $amountMinor, float $percent): int
    {
        if ($amountMinor <= 0 || $percent <= 0) {
            return 0;
        }

        $rateUnits = (int) round($percent * 100, 0, PHP_ROUND_HALF_UP);
        $denominator = 10_000;
        $whole = intdiv($amountMinor, $denominator) * $rateUnits;
        $remainder = $amountMinor % $denominator;

        return $whole + intdiv(($remainder * $rateUnits) + intdiv($denominator, 2), $denominator);
    }

    private static function toMinor(mixed $amount): int
    {
        $normalized = is_float($amount) ? number_format($amount, 8, '.', '') : trim((string) $amount);
        if (!preg_match('/^([+-]?)(\d+)(?:\.(\d*))?$/', $normalized, $matches)) {
            return 0;
        }

        $whole = (int) $matches[2];
        $fraction = str_pad($matches[3] ?? '', 3, '0');
        $minor = ($whole * 100) + (int) substr($fraction, 0, 2);
        if ((int) $fraction[2] >= 5) {
            $minor++;
        }

        return ($matches[1] ?? '') === '-' ? -$minor : $minor;
    }

    private static function toSubMinor(mixed $amount): int
    {
        $normalized = is_float($amount) ? number_format($amount, 8, '.', '') : trim((string) $amount);
        if (!preg_match('/^([+-]?)(\d+)(?:\.(\d*))?$/', $normalized, $matches)) {
            return 0;
        }

        $whole = (int) $matches[2];
        $fraction = str_pad($matches[3] ?? '', 7, '0');
        $subMinor = ($whole * 1_000_000) + (int) substr($fraction, 0, 6);
        if ((int) $fraction[6] >= 5) {
            $subMinor++;
        }

        return ($matches[1] ?? '') === '-' ? -$subMinor : $subMinor;
    }
}
