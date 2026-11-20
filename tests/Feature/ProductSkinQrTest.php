<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductSkinQrTest extends TestCase
{
    public function test_product_skin_qr_returns_png(): void
    {
        $productId = null;
        $brandId = null;
        $mapId = null;
        $slug = 'qr-offer-' . uniqid();
        try {
            $brandId = DB::table('users')->insertGetId([
                'name' => 'QR Brand',
                'email' => 'qr_brand_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'brand_partner',
                'banned' => 0,
            ]);
            $productId = DB::table('products')->insertGetId([
                'name' => 'QR Offer',
                'slug' => $slug,
                'user_id' => $brandId,
                'added_by' => 'seller',
                'unit_price' => 1000,
                'approved' => 1,
                'published' => 1,
                'auction_product' => 0,
                'digital' => 0,
            ]);
            $hash = 'QRHASH1234';
            $mapId = DB::table('product_seller_map')->insertGetId([
                'product_id' => $productId,
                'seller_id' => $brandId,
                'source_seller_id' => $brandId,
                'encrypted_hash' => $hash,
                'original_skin' => 'QR-SKIN-TOKEN',
                'store_merchandise_paisa' => 120000,
                'imported' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $response = $this->get(route('product.skin.qr', [$slug, $hash]) . '?format=svg');
            $response->assertOk();
            $response->assertHeader('content-type', 'image/svg+xml');
            $this->assertNotSame('', (string) $response->getContent());
        } finally {
            if ($mapId) {
                DB::table('product_seller_map')->where('id', $mapId)->delete();
            }
            if ($productId) {
                DB::table('products')->where('id', $productId)->delete();
            }
            if ($brandId) {
                DB::table('users')->where('id', $brandId)->delete();
            }
        }
    }

    public function test_brand_catalog_without_skin_is_b2b_inquiry(): void
    {
        $productId = null;
        $brandId = null;
        $slug = 'b2b-offer-' . uniqid();
        try {
            $brandId = DB::table('users')->insertGetId([
                'name' => 'B2B Brand',
                'email' => 'b2b_brand_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'brand_partner',
                'banned' => 0,
            ]);
            $productId = DB::table('products')->insertGetId([
                'name' => 'B2B Offer',
                'slug' => $slug,
                'user_id' => $brandId,
                'added_by' => 'seller',
                'unit_price' => 1000,
                'approved' => 1,
                'published' => 1,
                'auction_product' => 0,
                'digital' => 0,
            ]);
            DB::table('product_stocks')->insert([
                'product_id' => $productId,
                'sku' => 'B2BSKU',
                'price' => 1000,
                'qty' => 5,
            ]);

            $response = $this->get(route('product', $slug));
            $response->assertOk();
            $this->assertStringContainsString('b2b_inquiry', (string) $response->getContent());
        } finally {
            if ($productId) {
                DB::table('product_stocks')->where('product_id', $productId)->delete();
                DB::table('products')->where('id', $productId)->delete();
            }
            if ($brandId) {
                DB::table('users')->where('id', $brandId)->delete();
            }
        }
    }

    public function test_homepage_inertia_storefront_loads(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('data-page', false);
        $this->assertStringContainsString(
            'Storefront\/Home\/Index',
            (string) $response->getContent(),
            'Home route must boot the Inertia Storefront/Home/Index page'
        );

        $vueHome = file_get_contents(dirname(__DIR__, 2) . '/resources/js/Pages/Storefront/Home/Index.vue');
        foreach (['bh-platform-story', 'bh-skin-spotlight', 'bh-ecosystem-cta', 'bh-grow-partner'] as $contract) {
            $this->assertStringContainsString($contract, $vueHome, "Storefront homepage must expose {$contract}");
        }
    }
}