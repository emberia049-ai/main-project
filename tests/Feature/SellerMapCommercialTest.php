<?php

namespace Tests\Feature;

use App\Models\OrderDetail;
use App\Models\ProductSellerMap;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SellerMapCommercialTest extends TestCase
{
    private ?int $currencyId = null;
    private bool $hadSystemCurrency = false;
    private ?string $originalSystemCurrency = null;
    private bool $hadVendorActivation = false;
    private ?string $originalVendorActivation = null;

    protected function setUp(): void
    {
        parent::setUp();
        $existingSystem = DB::table('business_settings')->where('type', 'system_default_currency')->first();
        $this->hadSystemCurrency = (bool) $existingSystem;
        $this->originalSystemCurrency = $existingSystem->value ?? null;
        $existingVendor = DB::table('business_settings')->where('type', 'vendor_system_activation')->first();
        $this->hadVendorActivation = (bool) $existingVendor;
        $this->originalVendorActivation = $existingVendor->value ?? null;
        $this->currencyId = DB::table('currencies')->insertGetId([
            'name' => 'Test currency', 'symbol' => 'Rs', 'exchange_rate' => 1, 'status' => 1, 'code' => 'TST',
        ]);
        DB::table('business_settings')->updateOrInsert(
            ['type' => 'system_default_currency'],
            ['value' => (string) $this->currencyId]
        );
        DB::table('business_settings')->updateOrInsert(
            ['type' => 'vendor_system_activation'],
            ['value' => '1']
        );
        Cache::forget('business_settings');
        Cache::forget('system_default_currency');
    }

    protected function tearDown(): void
    {
        $this->restoreSetting('vendor_system_activation', $this->hadVendorActivation, $this->originalVendorActivation);
        $this->restoreSetting('system_default_currency', $this->hadSystemCurrency, $this->originalSystemCurrency);
        if ($this->currencyId) {
            DB::table('currencies')->where('id', $this->currencyId)->delete();
        }
        Cache::forget('business_settings');
        Cache::forget('system_default_currency');
        parent::tearDown();
    }

    private function restoreSetting(string $type, bool $existed, ?string $value): void
    {
        if ($existed) {
            DB::table('business_settings')->updateOrInsert(['type' => $type], ['value' => $value]);
        } else {
            DB::table('business_settings')->where('type', $type)->delete();
        }
    }

    public function test_seller_map_records_parent_and_merchandise_prices(): void
    {
        $brandId = null;
        $sellerId = null;
        $parentSellerId = null;
        $productId = null;
        $parentMapId = null;
        $createdMapId = null;
        $orderId = null;
        $detailId = null;
        try {
            $brandId = DB::table('users')->insertGetId([
                'name' => 'Map Brand',
                'email' => 'map_brand_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'brand_partner',
                'serial_no' => 11,
                'banned' => 0,
            ]);
            $parentSellerId = DB::table('users')->insertGetId([
                'name' => 'Map Parent',
                'email' => 'map_parent_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'store_partner',
                'serial_no' => 12,
                'banned' => 0,
            ]);
            $sellerId = DB::table('users')->insertGetId([
                'name' => 'Map Store',
                'email' => 'map_store_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'store_partner',
                'serial_no' => 13,
                'banned' => 0,
            ]);
            $productId = DB::table('products')->insertGetId([
                'name' => 'Mapped Offer ' . uniqid(),
                'slug' => 'mapped-offer-' . uniqid(),
                'user_id' => $brandId,
                'added_by' => 'seller',
                'category_id' => 1,
                'unit_price' => 10000,
                'approved' => 1,
                'published' => 1,
                'auction_product' => 0,
                'digital' => 0,
            ]);
            DB::table('product_stocks')->insert([
                'product_id' => $productId,
                'sku' => 'MAPSKU',
                'price' => 10000,
                'qty' => 5,
            ]);
            $parentMapId = DB::table('product_seller_map')->insertGetId([
                'product_id' => $productId,
                'seller_id' => $parentSellerId,
                'source_seller_id' => $brandId,
                'original_skin' => 'PARENT-SKIN-' . $productId,
                'imported' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $response = $this->actingAs(User::find($sellerId))->postJson(route('home.product.import'), [
                'product_ids' => [$productId],
                'prices' => [
                    $productId => ['upstream' => '10000', 'store' => '11500.50'],
                ],
                'skin_codes' => [
                    $productId => 'PARENT-SKIN-' . $productId,
                ],
                'commercial' => [
                    $productId => ['stock' => '42', 'est_shipping_days' => '5'],
                ],
            ]);

            $response->assertOk();
            $response->assertJson(['success' => true]);
            $map = ProductSellerMap::where('seller_id', $sellerId)->where('product_id', $productId)->first();
            $this->assertNotNull($map);
            $createdMapId = $map->id;
            $this->assertSame($parentMapId, (int) $map->parent_map_id);
            $this->assertSame(1000000, (int) $map->upstream_merchandise_paisa);
            $this->assertSame(1150050, (int) $map->store_merchandise_paisa);
            $this->assertSame(42, (int) $map->commercial_stock);
            $this->assertSame(5, (int) $map->est_shipping_days);
            $this->assertTrue((bool) $map->is_live);

            $orderId = DB::table('orders')->insertGetId([
                'user_id' => $sellerId,
                'seller_id' => $sellerId,
            ]);
            $detail = new OrderDetail();
            $detail->order_id = $orderId;
            $detail->product_id = $productId;
            $detail->price = 11500.50;
            $detail->quantity = 1;
            $map->applyCommercialSnapshot($detail);
            $detail->save();
            $detailId = $detail->id;
            $this->assertSame($createdMapId, (int) $detail->seller_map_id);
            $this->assertSame($parentMapId, (int) $detail->parent_map_id);
            $this->assertSame(1000000, (int) $detail->upstream_merchandise_paisa);
            $this->assertSame(1150050, (int) $detail->store_merchandise_paisa);
        } finally {
            if ($detailId) {
                DB::table('order_details')->where('id', $detailId)->delete();
            }
            if ($orderId) {
                DB::table('orders')->where('id', $orderId)->delete();
            }
            if ($createdMapId) {
                DB::table('product_seller_map')->where('id', $createdMapId)->delete();
            }
            if ($parentMapId) {
                DB::table('product_seller_map')->where('id', $parentMapId)->delete();
            }
            if ($productId) {
                DB::table('product_stocks')->where('product_id', $productId)->delete();
                DB::table('products')->where('id', $productId)->delete();
            }
            $userIds = array_filter([$brandId, $sellerId, $parentSellerId]);
            if ($userIds) {
                DB::table('users')->whereIn('id', $userIds)->delete();
            }
        }
    }

    public function test_map_resolves_store_price_from_skin_token(): void
    {
        $map = new ProductSellerMap([
            'original_skin' => 'SKIN-ABC',
            'encrypted_hash' => 'short10chr',
            'store_merchandise_paisa' => 12345,
        ]);

        $this->assertSame(123.45, $map->customerUnitPriceRupees());
        $this->assertNull(ProductSellerMap::resolveByCartSkin(null));
    }

    public function test_cart_uses_store_merchandise_price_for_skin(): void
    {
        $brandId = null;
        $customerId = null;
        $productId = null;
        $mapId = null;
        $skin = 'CART-SKIN-' . uniqid();
        try {
            $brandId = DB::table('users')->insertGetId([
                'name' => 'Cart Brand',
                'email' => 'cart_brand_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'brand_partner',
                'serial_no' => 31,
                'banned' => 0,
            ]);
            $customerId = DB::table('users')->insertGetId([
                'name' => 'Cart Customer',
                'email' => 'cart_cust_' . uniqid() . '@test.com',
                'user_type' => 'customer',
                'banned' => 0,
            ]);
            $productId = DB::table('products')->insertGetId([
                'name' => 'Cart Priced Offer ' . uniqid(),
                'slug' => 'cart-priced-' . uniqid(),
                'user_id' => $brandId,
                'added_by' => 'seller',
                'category_id' => 1,
                'unit_price' => 10000,
                'approved' => 1,
                'published' => 1,
                'auction_product' => 0,
                'digital' => 0,
            ]);
            DB::table('product_stocks')->insert([
                'product_id' => $productId,
                'sku' => 'CARTSKU',
                'price' => 10000,
                'qty' => 20,
            ]);
            $mapId = DB::table('product_seller_map')->insertGetId([
                'product_id' => $productId,
                'seller_id' => $brandId + 1,
                'source_seller_id' => $brandId,
                'original_skin' => $skin,
                'store_merchandise_paisa' => 22250,
                'upstream_merchandise_paisa' => 20000,
                'commercial_stock' => 10,
                'is_live' => 1,
                'imported' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $add = $this->actingAs(User::find($customerId))->postJson('/cart/add', [
                'product_id' => $productId,
                'skin_code' => $skin,
                'quantity' => 1,
            ]);
            $add->assertOk();
            $add->assertJson(['success' => true]);

            $cart = $this->actingAs(User::find($customerId))->getJson('/ajax/cart');
            $cart->assertOk();
            $items = $cart->json('cart.items');
            $this->assertNotEmpty($items);
            $this->assertSame(222.5, (float) $items[0]['price_int']);
        } finally {
            if ($customerId) {
                DB::table('carts')->where('user_id', $customerId)->delete();
            }
            if ($mapId) {
                DB::table('product_seller_map')->where('id', $mapId)->delete();
            }
            if ($productId) {
                DB::table('product_stocks')->where('product_id', $productId)->delete();
                DB::table('products')->where('id', $productId)->delete();
            }
            if ($customerId) {
                DB::table('users')->where('id', $customerId)->delete();
            }
            if ($brandId) {
                DB::table('users')->where('id', $brandId)->delete();
            }
        }
    }

    public function test_seller_can_update_commercial_via_route(): void
    {
        $sellerId = null;
        $productId = null;
        $mapId = null;
        try {
            $sellerId = DB::table('users')->insertGetId([
                'name' => 'Commercial Editor',
                'email' => 'commercial_edit_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'store_partner',
                'serial_no' => 41,
                'banned' => 0,
                'email_verified_at' => now(),
            ]);
            $productId = DB::table('products')->insertGetId([
                'name' => 'Editable Map ' . uniqid(),
                'slug' => 'editable-map-' . uniqid(),
                'user_id' => $sellerId,
                'added_by' => 'seller',
                'category_id' => 1,
                'unit_price' => 500,
                'approved' => 1,
                'published' => 1,
                'auction_product' => 0,
                'digital' => 0,
            ]);
            $mapId = DB::table('product_seller_map')->insertGetId([
                'product_id' => $productId,
                'seller_id' => $sellerId,
                'source_seller_id' => $sellerId,
                'store_merchandise_paisa' => 60000,
                'upstream_merchandise_paisa' => 50000,
                'imported' => 1,
                'is_live' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $response = $this->actingAs(User::find($sellerId))->patchJson(
                route('seller.imported.products.commercial.update', $mapId),
                [
                    'store' => '750.25',
                    'commercial_stock' => 8,
                    'est_shipping_days' => 3,
                    'is_live' => true,
                ]
            );
            $response->assertOk();
            $response->assertJsonPath('map.store', 750.25);
            $map = ProductSellerMap::find($mapId);
            $this->assertSame(75025, (int) $map->store_merchandise_paisa);
            $this->assertSame(8, (int) $map->commercial_stock);
        } finally {
            if ($mapId) {
                DB::table('product_seller_map')->where('id', $mapId)->delete();
            }
            if ($productId) {
                DB::table('products')->where('id', $productId)->delete();
            }
            if ($sellerId) {
                DB::table('users')->where('id', $sellerId)->delete();
            }
        }
    }

    public function test_import_rejects_a_price_with_more_than_two_decimals(): void
    {
        $brandId = null;
        $sellerId = null;
        $productId = null;
        try {
            $brandId = DB::table('users')->insertGetId([
                'name' => 'Map Brand Two',
                'email' => 'map_brand2_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'brand_partner',
                'serial_no' => 21,
                'banned' => 0,
            ]);
            $sellerId = DB::table('users')->insertGetId([
                'name' => 'Map Store Two',
                'email' => 'map_store2_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'seller_partner',
                'serial_no' => 22,
                'banned' => 0,
            ]);
            $productId = DB::table('products')->insertGetId([
                'name' => 'Rejected Offer ' . uniqid(),
                'slug' => 'rejected-offer-' . uniqid(),
                'user_id' => $brandId,
                'added_by' => 'seller',
                'category_id' => 1,
                'unit_price' => 100,
                'approved' => 1,
                'published' => 1,
                'auction_product' => 0,
                'digital' => 0,
            ]);
            DB::table('product_stocks')->insert([
                'product_id' => $productId,
                'sku' => 'REJSKU',
                'price' => 100,
                'qty' => 1,
            ]);

            $response = $this->actingAs(User::find($sellerId))->postJson(route('home.product.import'), [
                'product_ids' => [$productId],
                'prices' => [
                    $productId => ['upstream' => '10.555', 'store' => '12'],
                ],
            ]);

            $response->assertStatus(422);
            $this->assertNull(ProductSellerMap::where('seller_id', $sellerId)->where('product_id', $productId)->first());
        } finally {
            if ($productId) {
                DB::table('product_seller_map')->where('product_id', $productId)->delete();
                DB::table('product_stocks')->where('product_id', $productId)->delete();
                DB::table('products')->where('id', $productId)->delete();
            }
            $userIds = array_filter([$brandId, $sellerId]);
            if ($userIds) {
                DB::table('users')->whereIn('id', $userIds)->delete();
            }
        }
    }
}
