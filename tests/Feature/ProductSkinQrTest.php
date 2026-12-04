<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductSkinQrTest extends TestCase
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
            'name' => 'Test currency',
            'symbol' => 'Rs',
            'exchange_rate' => 1,
            'status' => 1,
            'code' => 'TST',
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
                'category_id' => 1,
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
                'category_id' => 1,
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

        $productPage = file_get_contents(dirname(__DIR__, 2) . '/resources/js/Pages/Catalog/Product/Show.vue');
        $this->assertStringContainsString("product.offerType !== 'b2b_inquiry'", $productPage);
        $this->assertStringContainsString('name="quantity"', $productPage);
        $this->assertStringContainsString('name="contact"', $productPage);
        $this->assertStringContainsString('name="required_date"', $productPage);
        $this->assertStringContainsString('labels.chooseOptions', $productPage);

        $vueHome = file_get_contents(dirname(__DIR__, 2) . '/resources/js/Pages/Storefront/Home/Index.vue');
        foreach (['bh-platform-story', 'bh-skin-spotlight', 'bh-ecosystem-cta', 'bh-grow-partner'] as $contract) {
            $this->assertStringContainsString($contract, $vueHome, "Storefront homepage must expose {$contract}");
        }
    }

    public function test_product_without_skin_is_inquiry_without_cart_price(): void
    {
        $productId = null;
        $sellerId = null;
        $slug = 'noskin-offer-' . uniqid();
        try {
            $sellerId = DB::table('users')->insertGetId([
                'name' => 'Catalog Seller',
                'email' => 'noskin_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'seller',
                'banned' => 0,
            ]);
            $productId = DB::table('products')->insertGetId([
                'name' => 'No SKIN Offer',
                'slug' => $slug,
                'user_id' => $sellerId,
                'added_by' => 'seller',
                'category_id' => 1,
                'unit_price' => 2500,
                'approved' => 1,
                'published' => 1,
                'auction_product' => 0,
                'digital' => 0,
                'wholesale_product' => 0,
            ]);

            $product = $this->inertiaProduct($this->get(route('product', $slug))->assertOk()->getContent());
            $this->assertSame('b2b_inquiry', $product['offerType']);
            $this->assertNull($product['price']);
            $this->assertNull($product['cartSkin']);
        } finally {
            if ($productId) {
                DB::table('products')->where('id', $productId)->delete();
            }
            if ($sellerId) {
                DB::table('users')->where('id', $sellerId)->delete();
            }
        }
    }

    public function test_skin_product_keeps_cart_offer(): void
    {
        $productId = null;
        $sellerId = null;
        $mapId = null;
        $slug = 'skin-cart-' . uniqid();
        try {
            $sellerId = DB::table('users')->insertGetId([
                'name' => 'SKIN Seller',
                'email' => 'skin_cart_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'seller_type' => 'seller',
                'banned' => 0,
            ]);
            $productId = DB::table('products')->insertGetId([
                'name' => 'SKIN Cart Offer',
                'slug' => $slug,
                'user_id' => $sellerId,
                'added_by' => 'seller',
                'category_id' => 1,
                'unit_price' => 1800,
                'approved' => 1,
                'published' => 1,
                'auction_product' => 0,
                'digital' => 0,
            ]);
            $hash = 'SKINCART01';
            $mapId = DB::table('product_seller_map')->insertGetId([
                'product_id' => $productId,
                'seller_id' => $sellerId,
                'source_seller_id' => $sellerId,
                'encrypted_hash' => $hash,
                'original_skin' => 'SKIN-CART-TOKEN',
                'store_merchandise_paisa' => 180000,
                'imported' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $product = $this->inertiaProduct($this->get(route('product.skin_url', [$slug, $hash]))->assertOk()->getContent());
            $this->assertSame('b2c', $product['offerType']);
            $this->assertNotNull($product['price']);
            $this->assertSame('SKIN-CART-TOKEN', $product['cartSkin']);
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

    public function test_b2b_inquiry_stores_product_quantity_contact_and_required_date(): void
    {
        $productId = null;
        $sellerId = null;
        $customerId = null;
        $queryId = null;
        try {
            $sellerId = DB::table('users')->insertGetId([
                'name' => 'Inquiry Seller',
                'email' => 'inquiry_seller_' . uniqid() . '@test.com',
                'user_type' => 'seller',
                'banned' => 0,
            ]);
            $customerId = DB::table('users')->insertGetId([
                'name' => 'Inquiry Buyer',
                'email' => 'inquiry_buyer_' . uniqid() . '@test.com',
                'user_type' => 'customer',
                'banned' => 0,
            ]);
            $productId = DB::table('products')->insertGetId([
                'name' => 'Inquiry Product',
                'slug' => 'inquiry-product-' . uniqid(),
                'user_id' => $sellerId,
                'added_by' => 'seller',
                'category_id' => 1,
                'unit_price' => 900,
                'approved' => 1,
                'published' => 1,
                'auction_product' => 0,
                'digital' => 0,
            ]);

            $response = $this->actingAs(User::findOrFail($customerId))->post(route('product-queries.store'), [
                'product' => $productId,
                'quantity' => 12,
                'contact' => 'buyer@example.com',
                'required_date' => '2026-12-15',
            ]);
            $response->assertRedirect();
            $queryId = DB::table('product_queries')->where('product_id', $productId)->value('id');
            $stored = DB::table('product_queries')->where('id', $queryId)->first();
            $this->assertNotNull($stored);
            $this->assertSame($productId, (int) $stored->product_id);
            $this->assertStringContainsString('Quantity: 12', (string) $stored->question);
            $this->assertStringContainsString('Contact: buyer@example.com', (string) $stored->question);
            $this->assertStringContainsString('Required date: 2026-12-15', (string) $stored->question);
        } finally {
            if ($queryId) {
                DB::table('product_queries')->where('id', $queryId)->delete();
            }
            if ($productId) {
                DB::table('products')->where('id', $productId)->delete();
            }
            if ($customerId) {
                DB::table('users')->where('id', $customerId)->delete();
            }
            if ($sellerId) {
                DB::table('users')->where('id', $sellerId)->delete();
            }
        }
    }

    private function inertiaProduct(string $html): array
    {
        $this->assertSame(1, preg_match('/data-page="([^"]+)"/', $html, $matches));
        $page = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true);
        $this->assertIsArray($page);

        return $page['props']['product'];
    }
}
