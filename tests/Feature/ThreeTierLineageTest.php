<?php

namespace Tests\Feature;

use App\Models\OrderDetail;
use App\Models\ProductSellerMap;
use App\Models\User;
use App\Services\DeliveryEarning;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ThreeTierLineageTest extends TestCase
{
    public function test_three_hop_import_sets_lineage_and_settles_store_margin_to_store_partner(): void
    {
        $ids = $this->seedThreeHopLine();
        try {
            $parent = ProductSellerMap::find($ids['middle_map']);
            $child = ProductSellerMap::find($ids['store_map']);
            $this->assertSame(1, (int) $parent->lineage_depth);
            $this->assertNull($parent->store_partner_id);
            $this->assertSame(2, (int) $child->lineage_depth);
            $this->assertSame($ids['store'], (int) $child->store_partner_id);

            $detail = OrderDetail::find($ids['detail']);
            $this->assertSame(2, (int) $detail->lineage_depth);
            $this->assertSame($ids['store'], (int) $detail->store_partner_id);

            $store = User::find($ids['store']);
            (new DeliveryEarning())->deliver($ids['order'], $store);

            $this->assertSame(150000, $this->minor($ids['order'], $ids['store']));
            $this->assertSame(900000, $this->minor($ids['order'], $ids['middle']));
            $this->assertSame(100000, $this->minor($ids['order'], $ids['admin']));
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_lineage_from_import_helper_counts_parent_hops(): void
    {
        $brandId = DB::table('users')->insertGetId([
            'name' => 'Lineage Brand',
            'email' => 'lineage_brand_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'brand_partner',
            'banned' => 0,
        ]);
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Lineage Seller',
            'email' => 'lineage_seller_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'seller_partner',
            'banned' => 0,
        ]);
        $storeId = DB::table('users')->insertGetId([
            'name' => 'Lineage Store',
            'email' => 'lineage_store_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => 0,
        ]);
        $productId = DB::table('products')->insertGetId([
            'name' => 'Lineage Product',
            'slug' => 'lineage-product-' . uniqid(),
            'user_id' => $brandId,
            'added_by' => 'seller',
            'unit_price' => 100,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
        ]);
        $parentMapId = DB::table('product_seller_map')->insertGetId([
            'product_id' => $productId,
            'seller_id' => $sellerId,
            'source_seller_id' => $brandId,
            'lineage_depth' => 1,
            'imported' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        try {
            $first = ProductSellerMap::lineageFromImport($sellerId, null);
            $this->assertSame(1, $first['lineage_depth']);
            $this->assertNull($first['store_partner_id']);

            $third = ProductSellerMap::lineageFromImport($storeId, $parentMapId);
            $this->assertSame(2, $third['lineage_depth']);
            $this->assertSame($storeId, $third['store_partner_id']);
        } finally {
            DB::table('product_seller_map')->where('product_id', $productId)->delete();
            DB::table('products')->where('id', $productId)->delete();
            DB::table('users')->whereIn('id', [$brandId, $sellerId, $storeId])->delete();
        }
    }

    private function seedThreeHopLine(): array
    {
        DB::table('business_settings')->updateOrInsert(['type' => 'vendor_commission_activation'], ['value' => '1']);
        DB::table('business_settings')->updateOrInsert(['type' => 'seller_commission_type'], ['value' => 'category_based']);
        Cache::forget('business_settings');

        $stamp = now();
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Tier Admin',
            'email' => 'tier_admin_' . uniqid() . '@test.com',
            'user_type' => 'admin',
            'banned' => 0,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $brandId = DB::table('users')->insertGetId([
            'name' => 'Tier Brand',
            'email' => 'tier_brand_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'brand_partner',
            'banned' => 0,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $middleId = DB::table('users')->insertGetId([
            'name' => 'Tier Middle',
            'email' => 'tier_middle_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'seller_partner',
            'serial_no' => 70,
            'banned' => 0,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $storeId = DB::table('users')->insertGetId([
            'name' => 'Tier Store',
            'email' => 'tier_store_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'serial_no' => 71,
            'banned' => 0,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Tier Category ' . uniqid(),
            'slug' => 'tier-category-' . uniqid(),
            'parent_id' => 0,
            'level' => 0,
            'commision_rate' => 10,
            'commission_rate_type' => 'percentage',
            'seller_commission_rate' => 0,
            'seller_commission_rate_type' => 'percentage',
        ]);
        $productId = DB::table('products')->insertGetId([
            'name' => 'Tier Offer ' . uniqid(),
            'slug' => 'tier-offer-' . uniqid(),
            'user_id' => $brandId,
            'category_id' => $categoryId,
            'added_by' => 'seller',
            'unit_price' => 11500,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
        ]);
        $middleMapId = DB::table('product_seller_map')->insertGetId([
            'product_id' => $productId,
            'seller_id' => $middleId,
            'source_seller_id' => $brandId,
            'upstream_merchandise_paisa' => 1000000,
            'store_merchandise_paisa' => 1000000,
            'lineage_depth' => 1,
            'imported' => 1,
            'original_skin' => 'TIER-MIDDLE-SKIN',
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $storeMapId = DB::table('product_seller_map')->insertGetId([
            'product_id' => $productId,
            'seller_id' => $storeId,
            'source_seller_id' => $brandId,
            'parent_map_id' => $middleMapId,
            'upstream_merchandise_paisa' => 1000000,
            'store_merchandise_paisa' => 1150000,
            'lineage_depth' => 2,
            'store_partner_id' => $storeId,
            'imported' => 1,
            'original_skin' => 'TIER-STORE-SKIN',
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $storeId,
            'seller_id' => $storeId,
            'payment_status' => 'paid',
            'delivery_status' => 'pending',
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $detailId = DB::table('order_details')->insertGetId([
            'order_id' => $orderId,
            'seller_id' => $storeId,
            'source_seller_id' => $middleId,
            'product_id' => $productId,
            'quantity' => 1,
            'price' => 11500,
            'payment_status' => 'unpaid',
            'delivery_status' => 'pending',
            'seller_map_id' => $storeMapId,
            'parent_map_id' => $middleMapId,
            'upstream_merchandise_paisa' => 1000000,
            'store_merchandise_paisa' => 1150000,
            'lineage_depth' => 2,
            'store_partner_id' => $storeId,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        config(['commerce.earning_admin_user_id' => $adminId]);

        return [
            'admin' => $adminId,
            'brand' => $brandId,
            'middle' => $middleId,
            'store' => $storeId,
            'middle_map' => $middleMapId,
            'store_map' => $storeMapId,
            'order' => $orderId,
            'detail' => $detailId,
            'product' => $productId,
            'category' => $categoryId,
        ];
    }

    private function minor(int $orderId, int $userId): int
    {
        return (int) DB::table('delivery_earning_operations')
            ->where('order_id', $orderId)
            ->where('beneficiary_user_id', $userId)
            ->value('amount_minor');
    }

    private function cleanup(array $ids): void
    {
        $users = array_filter([
            $ids['admin'] ?? null,
            $ids['brand'] ?? null,
            $ids['middle'] ?? null,
            $ids['store'] ?? null,
        ]);
        if (!empty($ids['order'])) {
            DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->delete();
            DB::table('wallet_transactions')->where('order_id', $ids['order'])->delete();
        }
        if ($users) {
            DB::table('wallets')->whereIn('user_id', $users)->delete();
            DB::table('users')->whereIn('id', $users)->delete();
        }
        if (!empty($ids['detail'])) {
            DB::table('order_details')->where('id', $ids['detail'])->delete();
        }
        if (!empty($ids['order'])) {
            DB::table('orders')->where('id', $ids['order'])->delete();
        }
        foreach ([$ids['store_map'] ?? null, $ids['middle_map'] ?? null] as $mapId) {
            if ($mapId) {
                DB::table('product_seller_map')->where('id', $mapId)->delete();
            }
        }
        if (!empty($ids['product'])) {
            DB::table('products')->where('id', $ids['product'])->delete();
        }
        if (!empty($ids['category'])) {
            DB::table('categories')->where('id', $ids['category'])->delete();
        }
        Cache::forget('business_settings');
    }
}