<?php

namespace Tests\Isolated;

use App\Services\CustomerCheckout;
use PHPUnit\Framework\TestCase;

/**
 * Pure conservation test for the mixed-seller allocation planner:
 * prepared lines must group one order per seller and never create or lose value.
 */
class CombinedSellerAllocationTest extends TestCase
{
    public function test_groups_one_order_per_seller_and_conserves_the_total(): void
    {
        $checkout = new CustomerCheckout();
        $prepared = [
            $this->line(11, '100.00', 1),
            $this->line(22, '250.00', 2),
            $this->line(11, '9.99', 3),
        ];

        $plan = $checkout->planSellerOrders($prepared);

        $this->assertSame(2, count($plan['orders']));
        $this->assertSame([11, 22], array_column($plan['orders'], 'seller_id'));
        $this->assertSame(12997, $plan['orders'][0]['total_minor']); // 10000 + 999*3
        $this->assertSame(50000, $plan['orders'][1]['total_minor']); // 25000 * 2
        $this->assertSame(62997, $plan['total_minor']);

        $sumOfOrders = array_sum(array_column($plan['orders'], 'total_minor'));
        $this->assertSame($plan['total_minor'], $sumOfOrders, 'Per-seller totals must sum to the combined total');
    }

    public function test_single_seller_cart_produces_one_order(): void
    {
        $checkout = new CustomerCheckout();
        $plan = $checkout->planSellerOrders([$this->line(11, '10.00', 1), $this->line(11, '5.00', 2)]);

        $this->assertSame(1, count($plan['orders']));
        $this->assertSame(2000, $plan['total_minor']);
    }

    public function test_empty_cart_produces_no_orders(): void
    {
        $plan = (new CustomerCheckout())->planSellerOrders([]);

        $this->assertSame([], $plan['orders']);
        $this->assertSame(0, $plan['total_minor']);
    }

    private function line(int $sellerId, string $unitPrice, int $quantity): array
    {
        return [
            'product' => null,
            'map' => (object) ['seller_id' => $sellerId],
            'quantity' => $quantity,
            'unit_price' => (float) $unitPrice,
        ];
    }
}
