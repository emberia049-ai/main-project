<?php

namespace Tests\Isolated;

use App\Models\Cart;
use App\Models\Product;
use App\Services\PosCartPricing;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class PosCartPricingTest extends TestCase
{
    public function test_pos_price_discount_tax_and_order_discount_conserve_expected_minor_units(): void
    {
        [$cart, $product] = $this->cartAndProduct(3, '19.99', '7.50');
        $product->setRelation('taxes', new Collection([
            (object) ['tax_type' => 'percent', 'tax' => '8.25'],
            (object) ['tax_type' => 'amount', 'tax' => '0.10'],
        ]));

        $grossMinor = PosCartPricing::lineGrossMinor($cart, $product);
        $lineDiscountMinor = PosCartPricing::lineDiscountMinor($cart, $product);
        $lineTaxMinor = PosCartPricing::lineTaxMinor($cart, $product);
        $netMinor = $grossMinor - $lineDiscountMinor;
        $orderDiscountMinor = PosCartPricing::computeOrderDiscountMinor($netMinor + $lineTaxMinor, 'percent', 7.5);
        $grandTotalMinor = $netMinor + $lineTaxMinor - $orderDiscountMinor;

        self::assertSame(5997, $grossMinor);
        self::assertSame(750, $lineDiscountMinor);
        self::assertSame(5247, $netMinor);
        self::assertSame(463, $lineTaxMinor);
        self::assertSame(428, $orderDiscountMinor);
        self::assertSame(5282, $grandTotalMinor);
        self::assertSame($netMinor + $lineTaxMinor - $orderDiscountMinor, $grandTotalMinor);
        self::assertSame(59.97, PosCartPricing::lineGross($cart, $product));
        self::assertSame(4.63, PosCartPricing::lineTax($cart, $product));
    }

    public function test_discount_minor_unit_helpers_cap_fixed_discount_and_reject_invalid_percent(): void
    {
        self::assertSame(['minor' => 999], PosCartPricing::computeLineDiscountMinor(999, 'fixed', 20.00));
        self::assertSame(999, PosCartPricing::computeOrderDiscountMinor(999, 'amount', 20.00));
        self::assertSame(0, PosCartPricing::computeOrderDiscountMinor(999, 'unsupported', 10.00));
    }

    public function test_multiple_tax_components_are_rounded_once_per_line_instead_of_per_component(): void
    {
        [$cart, $product] = $this->cartAndProduct(1, '0.05', '0.00');
        $product->setRelation('taxes', new Collection([
            (object) ['tax_type' => 'percent', 'tax' => '10.00'],
            (object) ['tax_type' => 'percent', 'tax' => '10.00'],
        ]));

        self::assertSame(1, PosCartPricing::lineTaxMinor($cart, $product));

        [$cart, $product] = $this->cartAndProduct(3, '1.00', '0.00');
        $product->setRelation('taxes', new Collection([
            (object) ['tax_type' => 'amount', 'tax' => '0.005'],
        ]));

        self::assertSame(2, PosCartPricing::lineTaxMinor($cart, $product));
    }

    /** @return array{Cart, Product} */
    private function cartAndProduct(int $quantity, string $unitPrice, string $discount): array
    {
        $cart = (new Cart())->forceFill([
            'quantity' => $quantity,
            'variation' => 'blue',
            'discount' => $discount,
        ]);
        $product = (new Product())->forceFill([
            'auction_product' => 0,
            'wholesale_product' => 0,
            'discount_start_date' => null,
            'discount_type' => null,
        ]);
        $product->setRelation('stocks', new Collection([
            (object) ['variant' => 'blue', 'price' => $unitPrice],
        ]));
        $product->setRelation('taxes', new Collection());

        return [$cart, $product];
    }
}
