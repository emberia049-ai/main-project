<?php

namespace Tests\Feature;

use App\Models\ProductSellerMap;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasteSkinImportTest extends TestCase
{
    public function test_paste_skin_sets_parent_map_on_import(): void
    {
        $ids = $this->seedCatalogLine('PASTE-SKIN-TOKEN');
        try {
            $response = $this->actingAs(User::find($ids['store']))->postJson(route('home.product.import'), [
                'product_ids' => [$ids['product']],
                'prices' => [
                    $ids['product'] => ['upstream' => '10000', 'store' => '11500'],
                ],
                'skin_codes' => [
                    $ids['product'] => 'PASTE-SKIN-TOKEN',
                ],
            ]);

            $response->assertOk();
            $response->assertJson(['success' => true]);
            $map = ProductSellerMap::where('seller_id', $ids['store'])->where('product_id', $ids['product'])->first();
            $this->assertNotNull($map);
            $this->assertSame($ids['parent_map'], (int) $map->parent_map_id);
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_paste_skin_accepts_ten_character_encrypted_hash(): void
    {
        $ids = $this->seedCatalogLine('HASH-SKIN-LINE');
        $parentSkin = 'HASH-SKIN-LINE';
        $encrypted = Crypt::encryptString($parentSkin);
        $hash = Str::limit(base64_encode(hash('sha256', $encrypted)), 10, '');
        try {
            DB::table('product_seller_map')->where('id', $ids['parent_map'])->update([
                'encrypted_hash' => $hash,
                'encrypted_value' => $encrypted,
            ]);

            $response = $this->actingAs(User::find($ids['store']))->postJson(route('home.product.import'), [
                'product_ids' => [$ids['product']],
                'prices' => [
                    $ids['product'] => ['upstream' => '500', 'store' => '600'],
                ],
                'skin_codes' => [
                    $ids['product'] => $hash,
                ],
            ]);

            $response->assertOk();
            $map = ProductSellerMap::where('seller_id', $ids['store'])->where('product_id', $ids['product'])->first();
            $this->assertNotNull($map);
            $this->assertSame($ids['parent_map'], (int) $map->parent_map_id);
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_unknown_pasted_skin_still_imports_without_parent(): void
    {
        $ids = $this->seedCatalogLine('KNOWN-PARENT-SKIN');
        try {
            $response = $this->actingAs(User::find($ids['store']))->postJson(route('home.product.import'), [
                'product_ids' => [$ids['product']],
                'prices' => [
                    $ids['product'] => ['upstream' => '100', 'store' => '120'],
                ],
                'skin_codes' => [
                    $ids['product'] => 'unknown-upstream-token',
                ],
            ]);

            $response->assertOk();
            $map = ProductSellerMap::where('seller_id', $ids['store'])->where('product_id', $ids['product'])->first();
            $this->assertNotNull($map);
            $this->assertNull($map->parent_map_id);
        } finally {
            $this->cleanup($ids);
        }
    }

    private function seedCatalogLine(string $parentOriginalSkin): array
    {
        $brandId = DB::table('users')->insertGetId([
            'name' => 'Paste Brand',
            'email' => 'paste_brand_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'brand_partner',
            'serial_no' => random_int(100, 999),
            'banned' => 0,
        ]);
        $parentSellerId = DB::table('users')->insertGetId([
            'name' => 'Paste Parent',
            'email' => 'paste_parent_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'serial_no' => random_int(1000, 1999),
            'banned' => 0,
        ]);
        $storeId = DB::table('users')->insertGetId([
            'name' => 'Paste Store',
            'email' => 'paste_store_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'serial_no' => random_int(2000, 2999),
            'banned' => 0,
        ]);
        $productId = DB::table('products')->insertGetId([
            'name' => 'Paste Offer ' . uniqid(),
            'slug' => 'paste-offer-' . uniqid(),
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
            'sku' => 'PASTESKU',
            'price' => 10000,
            'qty' => 3,
        ]);
        $parentMapId = DB::table('product_seller_map')->insertGetId([
            'product_id' => $productId,
            'seller_id' => $parentSellerId,
            'source_seller_id' => $brandId,
            'original_skin' => $parentOriginalSkin,
            'imported' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'brand' => $brandId,
            'parent_seller' => $parentSellerId,
            'store' => $storeId,
            'product' => $productId,
            'parent_map' => $parentMapId,
            'child_map' => null,
        ];
    }

    private function cleanup(array $ids): void
    {
        if (!empty($ids['product'])) {
            $maps = DB::table('product_seller_map')->where('product_id', $ids['product'])->pluck('id');
            if ($maps->isNotEmpty()) {
                DB::table('product_seller_map')->whereIn('id', $maps)->delete();
            }
            DB::table('product_stocks')->where('product_id', $ids['product'])->delete();
            DB::table('products')->where('id', $ids['product'])->delete();
        }
        $users = array_filter([$ids['brand'] ?? null, $ids['parent_seller'] ?? null, $ids['store'] ?? null]);
        if ($users) {
            DB::table('users')->whereIn('id', $users)->delete();
        }
    }
}
