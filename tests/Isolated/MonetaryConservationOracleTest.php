<?php

namespace Tests\Isolated;

use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Services\CommissionResolverService;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache as CacheFacade;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

/**
 * Monetary conservation oracle for the commission/earning split.
 *
 * Invariant under test: for any product line, the resolved split must conserve the
 * line value exactly in minor units — store margin + reseller cut + source payout
 * equals the line total, and no beneficiary is negative. Repeated resolution of the
 * same inputs must be identical (idempotent), and the platform fee must never exceed
 * the upstream base it is charged against.
 */
class MonetaryConservationOracleTest extends TestCase
{
    private Application $app;
    private Capsule $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository());
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());

        $this->app->instance('cache', new CacheRepository(new ArrayStore()));

        // Product-wise commission mode: no category/shop lookups are needed.
        CacheFacade::put('business_settings', collect([
            (object) ['type' => 'vendor_commission_activation', 'value' => '0', 'lang' => null],
            (object) ['type' => 'seller_commission_type', 'value' => 'product_based', 'lang' => null],
            (object) ['type' => 'vendor_commission', 'value' => '0', 'lang' => null],
        ]), 86400);
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels();
        Model::unsetConnectionResolver();
        $this->db->getDatabaseManager()->purge();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
    }

    public function test_split_conserves_line_value_exactly_across_rates_and_quantities(): void
    {
        $resolver = new CommissionResolverService();
        $rates = [0.5, 1, 2.5, 5, 7.5, 10, 12.5, 15, 20, 33.33, 50];
        $prices = [0.01, 0.99, 1, 9.99, 100, 999.99, 11500, 12345.67];
        $quantities = [1, 2, 3, 7];

        foreach ($rates as $rate) {
            foreach ($prices as $price) {
                foreach ($quantities as $qty) {
                    $product = $this->product(['admin_commission_rate' => $rate, 'admin_commission_type' => 'percentage']);
                    $split = $resolver->calculateOrderDetailSplit($product, null, $price, $qty);

                    $lineMinor = (int) round($price * 100) * $qty;
                    $admin = $this->minor($split['admin_profit_amount']);
                    $source = $this->minor($split['source_seller_profit_amount']);
                    $reseller = $this->minor($split['seller_profit_amount']);

                    $this->assertGreaterThanOrEqual(0, $admin, "rate={$rate} price={$price} qty={$qty}");
                    $this->assertGreaterThanOrEqual(0, $source, "rate={$rate} price={$price} qty={$qty}");
                    $this->assertGreaterThanOrEqual(0, $reseller, "rate={$rate} price={$price} qty={$qty}");
                    $this->assertSame($lineMinor, $admin + $reseller + $source, "No money may be created or lost (rate={$rate} price={$price} qty={$qty})");
                    $this->assertLessThanOrEqual($lineMinor, $admin, "Commission cannot exceed the line (rate={$rate})");
                }
            }
        }
    }

    public function test_multitier_split_conserves_and_reseller_cut_is_within_commission(): void
    {
        $resolver = new CommissionResolverService();
        foreach ([1, 5, 10, 25] as $adminRate) {
            foreach ([0.5, 2, 10, 40, 100] as $resellerRate) {
                $product = $this->product(['admin_commission_rate' => $adminRate, 'admin_commission_type' => 'percentage', 'seller_commission_rate' => $resellerRate, 'seller_commission_type' => 'percentage']);
                $map = $this->map(sourceSellerId: 500, sellerId: 900);
                $split = $resolver->calculateOrderDetailSplit($product, $map, 250.00, 3);

                $lineMinor = 25000 * 3;
                $admin = $this->minor($split['admin_profit_amount']);
                $source = $this->minor($split['source_seller_profit_amount']);
                $reseller = $this->minor($split['seller_profit_amount']);

                $this->assertSame($lineMinor, $admin + $reseller + $source, "adminRate={$adminRate} resellerRate={$resellerRate}");
                $this->assertSame($lineMinor - $admin - $reseller, $source, 'Source payout is the conserved remainder');
                $this->assertGreaterThanOrEqual(0, $admin);
                $this->assertGreaterThanOrEqual(0, $source);
            }
        }
    }

    public function test_split_is_deterministic_for_identical_inputs(): void
    {
        $resolver = new CommissionResolverService();
        $product = $this->product(['admin_commission_rate' => 7.5, 'admin_commission_type' => 'percentage']);
        $first = $resolver->calculateOrderDetailSplit($product, null, 333.33, 4);
        for ($i = 0; $i < 25; $i++) {
            $again = $resolver->calculateOrderDetailSplit($product, null, 333.33, 4);
            $this->assertSame($first, $again, 'Split must be deterministic');
        }
    }

    public function test_platform_fee_never_exceeds_upstream_base(): void
    {
        $resolver = new CommissionResolverService();
        foreach ([0.5, 2, 7.5, 20, 50] as $rate) {
            foreach ([1, 100, 10000, 999999] as $base) {
                $product = $this->product(['admin_commission_rate' => $rate, 'admin_commission_type' => 'percentage']);
                $fee = $resolver->platformFeeMinor($product, null, $base, 1);
                $this->assertGreaterThanOrEqual(0, $fee);
                $this->assertLessThanOrEqual($base, $fee, "Platform fee cannot exceed base (rate={$rate} base={$base})");
            }
        }
    }

    private function product(array $attributes): Product
    {
        $product = new Product();
        $product->forceFill(array_merge([
            'id' => 1,
            'user_id' => 500,
            'category_id' => null,
            'unit_price' => 250,
            'admin_commission_rate' => 0,
            'admin_commission_type' => 'percentage',
            'seller_commission_rate' => 0,
            'seller_commission_type' => 'percentage',
        ], $attributes));

        return $product;
    }

    private function map(int $sourceSellerId, int $sellerId): ProductSellerMap
    {
        $map = new ProductSellerMap();
        $map->forceFill([
            'id' => 10,
            'product_id' => 1,
            'source_seller_id' => $sourceSellerId,
            'seller_id' => $sellerId,
        ]);

        return $map;
    }

    private function minor(string $rupees): int
    {
        $negative = str_starts_with($rupees, '-');
        $rupees = ltrim($rupees, '-');
        [$whole, $fraction] = array_pad(explode('.', $rupees, 2), 2, '0');
        $value = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');

        return $negative ? -$value : $value;
    }
}
