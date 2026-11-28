<?php

namespace Tests\Feature;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\Shop;
use App\Models\User;
use App\Services\CommissionResolverService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommissionResolverTest extends TestCase
{
    private CommissionResolverService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(CommissionResolverService::class);
    }

    private function setSetting(string $type, string $value): void
    {
        DB::table('business_settings')->updateOrInsert(['type' => $type], ['value' => $value]);
        \Illuminate\Support\Facades\Cache::forget('business_settings');
    }

    public function test_is_product_wise_mode_detection(): void
    {
        // When vendor_commission_activation is 0, product-wise manual mode is active
        $this->setSetting('vendor_commission_activation', '0');
        $this->setSetting('seller_commission_type', 'category_based');
        $this->assertTrue($this->service->isProductWiseMode());

        // When vendor_commission_activation is 1 and type is category_based, category mode is active
        $this->setSetting('vendor_commission_activation', '1');
        $this->setSetting('seller_commission_type', 'category_based');
        $this->assertFalse($this->service->isProductWiseMode());

        // When type is explicitly product_based, product-wise mode is active
        $this->setSetting('seller_commission_type', 'product_based');
        $this->assertTrue($this->service->isProductWiseMode());
    }

    public function test_category_commission_tree_traversal(): void
    {
        $cleanupIds = [];
        try {
            // Setup 3-level tree: Main (10%) -> Sub (0%) -> Leaf (0%)
            $mainId = DB::table('categories')->insertGetId([
                'name' => 'Solar Panels Main',
                'slug' => 'solar-panels-main-' . uniqid(),
                'parent_id' => 0,
                'level' => 0,
                'commision_rate' => 10.00,
                'commission_rate_type' => 'percentage',
                'seller_commission_rate' => 15.00,
                'seller_commission_rate_type' => 'percentage',
            ]);
            $cleanupIds[] = $mainId;

            $subId = DB::table('categories')->insertGetId([
                'name' => 'Monocrystalline Sub',
                'slug' => 'monocrystalline-sub-' . uniqid(),
                'parent_id' => $mainId,
                'level' => 1,
                'commision_rate' => 0.00,
            ]);
            $cleanupIds[] = $subId;

            $leafId = DB::table('categories')->insertGetId([
                'name' => 'Bifacial Leaf',
                'slug' => 'bifacial-leaf-' . uniqid(),
                'parent_id' => $subId,
                'level' => 2,
                'commision_rate' => 0.00,
            ]);
            $cleanupIds[] = $leafId;

            // Resolving leaf should traverse up and find mainCat
            $resolved = $this->service->resolveCategoryCommissionNode($leafId);
            $this->assertNotNull($resolved);
            $this->assertEquals($mainId, $resolved->id);
            $this->assertEquals(10.00, (float) $resolved->commision_rate);

            // If subCat has its own rate (e.g. 12%), it should stop at subCat
            DB::table('categories')->where('id', $subId)->update(['commision_rate' => 12.00]);

            $resolvedSub = $this->service->resolveCategoryCommissionNode($leafId);
            $this->assertNotNull($resolvedSub);
            $this->assertEquals($subId, $resolvedSub->id);
            $this->assertEquals(12.00, (float) $resolvedSub->commision_rate);
        } finally {
            if (!empty($cleanupIds)) {
                DB::table('categories')->whereIn('id', $cleanupIds)->delete();
            }
        }
    }

    public function test_approval_gate_unblocked_in_category_mode(): void
    {
        $product = new Product();
        $product->admin_commission_rate = null;

        // In category mode, unblocked
        $this->setSetting('vendor_commission_activation', '1');
        $this->setSetting('seller_commission_type', 'category_based');
        $this->assertTrue($this->service->hasValidCommissionForApproval($product));

        // In product-wise mode, blocked if empty
        $this->setSetting('seller_commission_type', 'product_based');
        $this->assertFalse($this->service->hasValidCommissionForApproval($product));

        // Unblocked once rate is provided
        $product->admin_commission_rate = '15.5';
        $this->assertTrue($this->service->hasValidCommissionForApproval($product));
    }

    public function test_calculate_order_detail_split_additive_mode(): void
    {
        $this->setSetting('vendor_commission_activation', '1');
        $this->setSetting('seller_commission_type', 'category_based');

        $catId = null;
        $shopId = null;
        $brandOwnerId = null;
        $resellerId = null;

        try {
            // Create category with 10% platform commission & 20% reseller split
            $catId = DB::table('categories')->insertGetId([
                'name' => 'Inverters Test',
                'slug' => 'inverters-test-' . uniqid(),
                'parent_id' => 0,
                'level' => 0,
                'commision_rate' => 10.00,
                'commission_rate_type' => 'percentage',
                'seller_commission_rate' => 20.00,
                'seller_commission_rate_type' => 'percentage',
            ]);

            // Create Brand Owner (source seller) with 5% special shop commission
            $brandOwnerId = DB::table('users')->insertGetId([
                'name' => 'Brand Partner User',
                'email' => 'brand_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'brand_partner',
            ]);
            $shopId = DB::table('shops')->insertGetId([
                'user_id' => $brandOwnerId,
                'name' => 'Solar Master Brand',
                'commission_percentage' => 5.00,
                'commission_type' => 'percentage',
                'city' => 'Lahore',
            ]);

            // Create Reseller
            $resellerId = DB::table('users')->insertGetId([
                'name' => 'Reseller User',
                'email' => 'reseller_' . uniqid() . '@test.com',
                'user_type' => 'seller',
            ]);

            $product = new Product();
            $product->id = 999999;
            $product->user_id = $brandOwnerId;
            $product->category_id = $catId;
            $product->commission = 0;

            $map = new ProductSellerMap();
            $map->source_seller_id = $brandOwnerId;
            $map->seller_id = $resellerId;

            // Unit Price = 1000, Qty = 2 => Total Line = 2000
            // Cat Commission: 10% of 2000 = 200
            // Shop Commission: 5% of 2000 = 100
            // Additive Admin Commission: 200 + 100 = 300
            // Brand Net: 2000 - 300 = 1700
            // Reseller Profit (20% of Admin Commission 300): 60
            // Final Platform Profit: 300 - 60 = 240
            $split = $this->service->calculateOrderDetailSplit($product, $map, 1000.0, 2);

            $this->assertEquals('240', $split['admin_profit_amount']);
            $this->assertEquals('60', $split['seller_profit_amount']);
            $this->assertEquals('1700', $split['source_seller_profit_amount']);
            $this->assertEquals($brandOwnerId, $split['source_seller_id']);
            $this->assertEquals($resellerId, $split['seller_id']);
            $this->assertFalse($split['commission_unconfigured']);
        } finally {
            if ($catId) {
                DB::table('categories')->where('id', $catId)->delete();
            }
            if ($shopId) {
                DB::table('shops')->where('id', $shopId)->delete();
            }
            if ($brandOwnerId && $resellerId) {
                DB::table('users')->whereIn('id', [$brandOwnerId, $resellerId])->delete();
            }
        }
    }

    public function test_category_only_uses_nearest_rate(): void
    {
        $this->withCommissionMode('1', 'category_based', function () {
            $ids = $this->makeSellerWithCategory(8, 'percentage', 0, 'percentage');
            try {
                $split = $this->splitFor($ids, 10000, 1);
                $this->assertSame('800', $split['admin_profit_amount']);
                $this->assertSame('9200', $split['source_seller_profit_amount']);
                $this->assertFalse($split['commission_unconfigured']);
            } finally {
                $this->cleanupSeller($ids);
            }
        });
    }

    public function test_seller_only_flat_rate(): void
    {
        $this->withCommissionMode('1', 'category_based', function () {
            $ids = $this->makeSellerWithCategory(0, 'percentage', 150, 'flat');
            try {
                $split = $this->splitFor($ids, 10000, 2);
                $this->assertSame('300', $split['admin_profit_amount']);
                $this->assertSame('19700', $split['source_seller_profit_amount']);
                $this->assertFalse($split['commission_unconfigured']);
            } finally {
                $this->cleanupSeller($ids);
            }
        });
    }

    public function test_category_and_seller_amounts_are_added(): void
    {
        $this->withCommissionMode('1', 'category_based', function () {
            $ids = $this->makeSellerWithCategory(8, 'percentage', 150, 'flat');
            try {
                $split = $this->splitFor($ids, 10000, 1);
                $this->assertSame('950', $split['admin_profit_amount']);
                $this->assertSame('9050', $split['source_seller_profit_amount']);
                $this->assertFalse($split['commission_unconfigured']);
            } finally {
                $this->cleanupSeller($ids);
            }
        });
    }

    public function test_product_wise_percentage_and_flat(): void
    {
        $this->withCommissionMode('0', 'product_based', function () {
            $percentage = new Product();
            $percentage->admin_commission_type = 'percentage';
            $percentage->admin_commission_rate = 10;
            $percentage->user_id = 1;
            $split = $this->service->calculateOrderDetailSplit($percentage, null, 1000, 2);
            $this->assertSame('200', $split['admin_profit_amount']);
            $this->assertFalse($split['commission_unconfigured']);

            $flat = new Product();
            $flat->admin_commission_type = 'flat';
            $flat->admin_commission_rate = 50;
            $flat->user_id = 1;
            $flatSplit = $this->service->calculateOrderDetailSplit($flat, null, 1000, 2);
            $this->assertSame('100', $flatSplit['admin_profit_amount']);
            $this->assertSame('1900', $flatSplit['source_seller_profit_amount']);
            $this->assertFalse($flatSplit['commission_unconfigured']);
        });
    }

    public function test_category_mode_uses_saved_global_percentage_when_both_rates_are_zero(): void
    {
        $previousFallback = DB::table('business_settings')->where('type', 'vendor_commission')->value('value');
        $this->setSetting('vendor_commission', '10');
        try {
            $this->withCommissionMode('1', 'category_based', function () {
                $product = new Product();
                $product->category_id = 0;
                $product->admin_commission_rate = 0;
                $product->user_id = 0;
                $split = $this->service->calculateOrderDetailSplit($product, null, 1000, 2);
                $this->assertSame('200', $split['admin_profit_amount']);
                $this->assertSame('1800', $split['source_seller_profit_amount']);
                $this->assertFalse($split['commission_unconfigured']);
            });
        } finally {
            if ($previousFallback === null) {
                DB::table('business_settings')->where('type', 'vendor_commission')->delete();
            } else {
                $this->setSetting('vendor_commission', (string) $previousFallback);
            }
            \Illuminate\Support\Facades\Cache::forget('business_settings');
        }
    }

    public function test_unconfigured_line_is_flagged_when_no_rate_exists(): void
    {
        $previousFallback = DB::table('business_settings')->where('type', 'vendor_commission')->value('value');
        $this->setSetting('vendor_commission', '0');
        try {
            $this->withCommissionMode('1', 'category_based', function () {
                $product = new Product();
                $product->category_id = 0;
                $product->admin_commission_rate = 0;
                $product->user_id = 0;
                $split = $this->service->calculateOrderDetailSplit($product, null, 1000, 1);
                $this->assertSame('0', $split['admin_profit_amount']);
                $this->assertTrue($split['commission_unconfigured']);
            });
        } finally {
            if ($previousFallback === null) {
                DB::table('business_settings')->where('type', 'vendor_commission')->delete();
            } else {
                $this->setSetting('vendor_commission', (string) $previousFallback);
            }
        }
    }

    private function withCommissionMode(string $activation, string $type, callable $callback): void
    {
        $previousActivation = DB::table('business_settings')->where('type', 'vendor_commission_activation')->value('value');
        $previousType = DB::table('business_settings')->where('type', 'seller_commission_type')->value('value');
        $this->setSetting('vendor_commission_activation', $activation);
        $this->setSetting('seller_commission_type', $type);
        try {
            $callback();
        } finally {
            $this->restoreSetting('vendor_commission_activation', $previousActivation);
            $this->restoreSetting('seller_commission_type', $previousType);
        }
    }

    private function restoreSetting(string $type, $previous): void
    {
        if ($previous === null) {
            DB::table('business_settings')->where('type', $type)->delete();
            \Illuminate\Support\Facades\Cache::forget('business_settings');
            return;
        }
        $this->setSetting($type, (string) $previous);
    }

    private function makeSellerWithCategory($categoryRate, string $categoryType, $shopRate, string $shopType): array
    {
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Commission Case ' . uniqid(),
            'slug' => 'commission-case-' . uniqid(),
            'parent_id' => 0,
            'level' => 0,
            'commision_rate' => $categoryRate,
            'commission_rate_type' => $categoryType,
            'commission' => (float) $categoryRate > 0 ? 1 : 0,
        ]);
        $userId = DB::table('users')->insertGetId([
            'name' => 'Commission Seller',
            'email' => 'commission_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'seller_partner',
        ]);
        $shopId = DB::table('shops')->insertGetId([
            'user_id' => $userId,
            'name' => 'Commission Shop',
            'commission_percentage' => $shopRate,
            'commission_type' => $shopType,
            'city' => 'Lahore',
        ]);

        return compact('categoryId', 'userId', 'shopId');
    }

    private function splitFor(array $ids, float $price, int $qty): array
    {
        $product = new Product();
        $product->category_id = $ids['categoryId'];
        $product->user_id = $ids['userId'];
        $product->admin_commission_rate = 0;
        $product->commission = 0;

        return $this->service->calculateOrderDetailSplit($product, null, $price, $qty);
    }

    private function cleanupSeller(array $ids): void
    {
        DB::table('shops')->where('id', $ids['shopId'])->delete();
        DB::table('users')->where('id', $ids['userId'])->delete();
        DB::table('categories')->where('id', $ids['categoryId'])->delete();
    }

    public function test_apply_resolved_commission_snapshot_writes_effective_rate(): void
    {
        $ids = $this->makeSellerWithCategory(8, 'percentage', 2, 'percentage');
        try {
            $this->withCommissionMode('1', 'category_based', function () use ($ids) {
                $product = Product::create([
                    'name' => 'Snapshot Product',
                    'slug' => 'snapshot-' . uniqid(),
                    'user_id' => $ids['userId'],
                    'category_id' => $ids['categoryId'],
                    'unit_price' => 10000,
                    'published' => 0,
                    'approved' => 0,
                    'added_by' => 'seller',
                ]);

                $this->service->applyResolvedCommissionSnapshot($product, 10000.0);
                $product->refresh();

                $this->assertSame(1, (int) $product->commission);
                $this->assertSame('percentage', $product->admin_commission_type);
                $this->assertSame('10.00', (string) $product->admin_commission_rate);
            });
        } finally {
            Product::where('user_id', $ids['userId'])->delete();
            $this->cleanupSeller($ids);
        }
    }

    public function test_seller_listing_economics_uses_float_percentage_not_int_cast(): void
    {
        $ids = $this->makeSellerWithCategory(10, 'percentage', 0, 'percentage');
        DB::table('categories')->where('id', $ids['categoryId'])->update([
            'seller_commission_rate' => 20,
            'seller_commission_rate_type' => 'percentage',
        ]);

        $resellerId = DB::table('users')->insertGetId([
            'name' => 'Reseller',
            'email' => 'reseller_' . uniqid() . '@test.com',
            'user_type' => 'seller',
        ]);
        $map = new ProductSellerMap([
            'product_id' => 0,
            'seller_id' => $resellerId,
            'source_seller_id' => $ids['userId'],
        ]);

        try {
            $this->withCommissionMode('1', 'category_based', function () use ($ids, $map, $resellerId) {
                $product = new Product();
                $product->category_id = $ids['categoryId'];
                $product->user_id = $ids['userId'];
                $map->seller_id = $resellerId;

                $economics = $this->service->sellerListingEconomics($product, $map, 10000.0);
                // Gross category fee 1,000; reseller takes 20% of that → net platform 800 (not the old int-cast zero).
                $this->assertSame(800.0, $economics['platform_fee']);
                $this->assertSame(200.0, $economics['reseller_commission']);
            });
        } finally {
            DB::table('users')->where('id', $resellerId)->delete();
            $this->cleanupSeller($ids);
        }
    }
}
