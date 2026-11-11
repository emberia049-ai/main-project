<?php

namespace Tests\Feature;

use App\Models\OrderDetail;
use App\Models\ProductSellerMap;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SellerMapCommercialTest extends TestCase
{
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
            ]);

            $response->assertOk();
            $response->assertJson(['success' => true]);
            $map = ProductSellerMap::where('seller_id', $sellerId)->where('product_id', $productId)->first();
            $this->assertNotNull($map);
            $createdMapId = $map->id;
            $this->assertSame($parentMapId, (int) $map->parent_map_id);
            $this->assertSame(1000000, (int) $map->upstream_merchandise_paisa);
            $this->assertSame(1150050, (int) $map->store_merchandise_paisa);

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
