<?php

namespace Tests\Isolated;

use App\Services\CommissionResolverService;
use App\Models\Product;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;

class CommissionResolverServiceTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        // Create fresh cache for each test
        $cache = new CacheRepository(new ArrayStore());
        $this->app->instance('cache', $cache);
        Cache::swap($cache);

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        if (class_exists(\Mockery::class)) {
            \Mockery::close();
        }
        parent::tearDown();
    }

    public function test_product_wise_mode_when_activation_is_zero(): void
    {
        $this->setupProductModeCache();
        $service = new CommissionResolverService();
        self::assertTrue($service->isProductWiseMode());
    }

    public function test_product_wise_mode_when_seller_commission_type_is_product_based(): void
    {
        $this->setupProductModeCache();
        $service = new CommissionResolverService();
        self::assertTrue($service->isProductWiseMode());
    }

    public function test_category_seller_mode_when_activation_is_one_and_type_is_category_based(): void
    {
        $this->setupCategoryModeCache();
        $service = new CommissionResolverService();
        self::assertFalse($service->isProductWiseMode());
    }

    private function setupProductModeCache(): void
    {
        $cache = $this->app->make('cache');
        $cache->put('business_settings', new Collection([
            (object) ['type' => 'vendor_commission_activation', 'value' => '0'],
            (object) ['type' => 'seller_commission_type', 'value' => 'product_based'],
            (object) ['type' => 'vendor_commission', 'value' => '10.00'],
        ]));
    }

    private function setupCategoryModeCache(): void
    {
        $cache = $this->app->make('cache');
        $cache->put('business_settings', new Collection([
            (object) ['type' => 'vendor_commission_activation', 'value' => '1'],
            (object) ['type' => 'seller_commission_type', 'value' => 'category_based'],
        ]));
    }

    public function test_has_valid_commission_for_approval_in_product_wise_mode_requires_rate(): void
    {
        $this->setupProductModeCache();
        $service = new CommissionResolverService();

        // Product with commission rate > 0
        $product = new Product();
        $product->setRawAttributes([
            'id' => 1,
            'admin_commission_rate' => '12.5',
            'admin_commission_type' => 'percentage',
        ]);
        $product->exists = true;

        self::assertTrue($service->hasValidCommissionForApproval($product));

        // Product without commission rate
        $productNoRate = new Product();
        $productNoRate->setRawAttributes([
            'id' => 2,
            'admin_commission_rate' => null,
        ]);
        $productNoRate->exists = true;

        self::assertFalse($service->hasValidCommissionForApproval($productNoRate));

        // Product with zero commission rate
        $productZeroRate = new Product();
        $productZeroRate->setRawAttributes([
            'id' => 3,
            'admin_commission_rate' => '0.00',
        ]);
        $productZeroRate->exists = true;

        self::assertFalse($service->hasValidCommissionForApproval($productZeroRate));
    }

    public function test_has_valid_commission_for_approval_in_category_mode_always_true(): void
    {
        $this->setupCategoryModeCache();
        $service = new CommissionResolverService();

        $product = new Product();
        $product->setRawAttributes([
            'id' => 1,
            'admin_commission_rate' => null,
        ]);
        $product->exists = true;

        self::assertTrue($service->hasValidCommissionForApproval($product));
    }

    public function test_calculate_order_detail_split_product_wise_mode(): void
    {
        $this->setupProductModeCache();
        $service = new CommissionResolverService();

        $product = new Product();
        $product->setRawAttributes([
            'id' => 1,
            'user_id' => 11,
            'admin_commission_rate' => '10.0',
            'admin_commission_type' => 'percentage',
            'seller_commission_rate' => '5.0',
            'seller_commission_type' => 'percentage',
        ]);
        $product->exists = true;

        $map = null;
        $split = $service->calculateOrderDetailSplit($product, $map, 100.00, 2);

        // Line: 100.00 * 2 = 200.00 = 20000 minor
        // Admin: 10% of 20000 = 2000 minor = 20.00
        // Admin minor = 2000 minor = 20.00 (no reseller commission since map is null)
        // Source seller = 20000 - 2000 = 18000 minor = 180.00

        self::assertSame('20', $split['admin_profit_amount']);
        self::assertSame('0', $split['seller_profit_amount']);
        self::assertSame('180', $split['source_seller_profit_amount']);
        self::assertSame('10.0', $split['admin_profit_per']);
        self::assertNull($split['seller_profit_per']);
        self::assertFalse($split['commission_unconfigured']);
    }

    public function test_calculate_order_detail_split_product_wise_mode_unconfigured(): void
    {
        $this->setupProductModeCache();
        $service = new CommissionResolverService();

        $product = new Product();
        $product->setRawAttributes([
            'id' => 1,
            'user_id' => 11,
            'admin_commission_rate' => null,
        ]);
        $product->exists = true;

        $map = null;
        $split = $service->calculateOrderDetailSplit($product, $map, 100.00, 1);

        self::assertTrue($split['commission_unconfigured']);
        self::assertSame('0', $split['admin_profit_amount']);
        self::assertSame('0', $split['seller_profit_amount']);
    }

    public function test_platform_fee_minor_product_wise_mode(): void
    {
        $this->setupProductModeCache();
        $service = new CommissionResolverService();

        $product = new Product();
        $product->setRawAttributes([
            'id' => 1,
            'admin_commission_rate' => '10.0',
            'admin_commission_type' => 'percentage',
        ]);
        $product->exists = true;

        $fee = $service->platformFeeMinor($product, 11, 10000, 1);

        // Base: 10000 minor, 10% = 1000 minor = 10.00
        self::assertSame(1000, $fee);
    }

    public function test_platform_fee_minor_product_wise_mode_no_rate_returns_zero(): void
    {
        $this->setupProductModeCache();
        $service = new CommissionResolverService();

        $product = new Product();
        $product->setRawAttributes([
            'id' => 1,
            'admin_commission_rate' => null,
        ]);
        $product->exists = true;

        $fee = $service->platformFeeMinor($product, 11, 10000, 1);

        // In product-wise mode with no rate, fee is 0 (no fallback to vendor_commission setting)
        self::assertSame(0, $fee);
    }

    public function test_seller_listing_economics_returns_split_values(): void
    {
        $this->setupProductModeCache();
        $service = new CommissionResolverService();

        $product = new Product();
        $product->setRawAttributes([
            'id' => 1,
            'user_id' => 11,
            'admin_commission_rate' => '10.0',
            'admin_commission_type' => 'percentage',
            'seller_commission_rate' => '5.0',
            'seller_commission_type' => 'percentage',
        ]);
        $product->exists = true;

        $map = null;
        $economics = $service->sellerListingEconomics($product, $map, 100.00);

        self::assertSame(10.0, $economics['platform_fee']);
        self::assertSame(90.0, $economics['seller_payout']);
        self::assertSame(0.0, $economics['reseller_commission']);
    }
}
