<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogImportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_approved_seller_and_store_partners_browse_only_published_products(): void
    {
        $seller = $this->seller('store_partner');
        $partner = $this->seller('seller_partner');
        $brand = $this->seller('brand_partner');
        $pending = $this->seller('store_partner', 0);
        $visible = $this->product($brand['id'], 'Visible Catalog Lamp', 1, 1);
        $hidden = $this->product($brand['id'], 'Hidden Catalog Draft', 1, 0);
        $unapproved = $this->product($brand['id'], 'Unapproved Catalog Lamp', 0, 1);

        $this->actingAs($seller['user'])->get(route('seller.market'))
            ->assertOk()
            ->assertSee('Visible Catalog Lamp')
            ->assertDontSee('Hidden Catalog Draft')
            ->assertDontSee('Unapproved Catalog Lamp');

        $this->actingAs($partner['user'])->get(route('seller.market'))->assertOk();
        $this->actingAs($brand['user'])->get(route('seller.market'))->assertForbidden();
        $this->actingAs($pending['user'])->get(route('seller.market'))->assertForbidden();

        $this->assertNotNull($visible);
        $this->assertNotNull($hidden);
        $this->assertNotNull($unapproved);
    }

    public function test_seller_imports_a_listing_with_lineage_and_commercial_attributes(): void
    {
        $seller = $this->seller('store_partner', 1, 880);
        $brand = $this->seller('brand_partner');
        $productId = $this->product($brand['id'], 'Imported Catalog Drill', 1, 1, 'DRILL880');

        $this->actingAs($seller['user'])->post(route('seller.catalog.import'), $this->commercial([
            'product_id' => $productId,
        ]))->assertRedirect(route('seller.imported_products'));

        $map = ProductSellerMap::where('seller_id', $seller['id'])->where('product_id', $productId)->first();
        $product = Product::with('stocks')->find($productId);
        $this->assertNotNull($map);
        $this->assertNull($map->parent_map_id);
        $this->assertSame(1, (int) $map->lineage_depth);
        $this->assertSame(get_product_full_skin_no($seller['user'], $product), $map->original_skin);
        $this->assertSame(150050, (int) $map->store_merchandise_paisa);
        $this->assertSame('25.00', number_format((float) $map->margin_amount, 2, '.', ''));
        $this->assertSame('flat', $map->margin_type);
        $this->assertSame(4, (int) $map->commercial_stock);
        $this->assertSame(3, (int) $map->est_shipping_days);
        $this->assertSame('5.00', number_format((float) $map->commercial_discount, 2, '.', ''));

        $this->actingAs($seller['user'])->get(route('seller.imported_products'))
            ->assertOk()
            ->assertSee('Imported Catalog Drill')
            ->assertSee('Canonical catalog details are read-only.');

        $this->actingAs($seller['user'])->post(route('seller.catalog.import'), $this->commercial([
            'product_id' => $productId,
        ]))->assertSessionHasErrors('product_id');
        $this->assertSame(1, ProductSellerMap::where('seller_id', $seller['id'])->where('product_id', $productId)->count());
    }

    public function test_direct_skin_import_links_parent_and_rejects_bad_tokens(): void
    {
        $seller = $this->seller('seller_partner', 1, 881);
        $parentSeller = $this->seller('store_partner', 1, 882);
        $brand = $this->seller('brand_partner');
        $productId = $this->product($brand['id'], 'Skin Catalog Pump', 1, 1, 'PUMP881');
        $draftId = $this->product($brand['id'], 'Draft Skin Pump', 1, 0, 'DRAFT881');
        $waitingId = $this->product($brand['id'], 'Waiting Skin Pump', 0, 1, 'WAIT881');
        $parentId = $this->map($productId, $parentSeller['id'], $brand['id'], 'VISUAL-PARENT-SKIN', 1);
        $draftMap = $this->map($draftId, $parentSeller['id'], $brand['id'], 'DRAFT-PARENT-SKIN', 1);
        $waitingMap = $this->map($waitingId, $parentSeller['id'], $brand['id'], 'WAITING-PARENT-SKIN', 1);
        $ownId = $this->map($productId, $seller['id'], $brand['id'], 'OWN-SELLER-SKIN', 1);

        $this->actingAs($seller['user'])->post(route('seller.catalog.import-skin'), $this->commercial([
            'token' => 'VISUAL-PARENT-SKIN',
        ]))->assertSessionHasErrors('token');

        DB::table('product_seller_map')->where('id', $ownId)->delete();

        $this->actingAs($seller['user'])->post(route('seller.catalog.import-skin'), $this->commercial([
            'token' => 'VISUAL-PARENT-SKIN',
        ]))->assertRedirect(route('seller.imported_products'));

        $map = ProductSellerMap::where('seller_id', $seller['id'])->where('product_id', $productId)->first();
        $product = Product::with('stocks')->find($productId);
        $this->assertSame($parentId, (int) $map->parent_map_id);
        $this->assertSame(2, (int) $map->lineage_depth);
        $this->assertSame(get_product_full_skin_no($seller['user'], $product), $map->original_skin);
        $this->assertStringStartsWith('I', $map->original_skin);

        $this->actingAs($seller['user'])->post(route('seller.catalog.import-skin'), $this->commercial([
            'token' => 'missing-skin-token',
        ]))->assertSessionHasErrors('token');

        $this->actingAs($seller['user'])->post(route('seller.catalog.import-skin'), $this->commercial([
            'token' => 'DRAFT-PARENT-SKIN',
        ]))->assertSessionHasErrors('token');
        $this->actingAs($seller['user'])->post(route('seller.catalog.import-skin'), $this->commercial([
            'token' => 'WAITING-PARENT-SKIN',
        ]))->assertSessionHasErrors('token');
        $this->actingAs($seller['user'])->post(route('seller.catalog.import-skin'), $this->commercial([
            'token' => 'VISUAL-PARENT-SKIN',
        ]))->assertSessionHasErrors('token');

        $this->assertNull(ProductSellerMap::where('seller_id', $seller['id'])->where('product_id', $draftId)->first());
        $this->assertNull(ProductSellerMap::where('seller_id', $seller['id'])->where('product_id', $waitingId)->first());
        $this->assertNotNull($draftMap);
        $this->assertNotNull($waitingMap);
    }

    public function test_seller_updates_only_their_commercial_attributes(): void
    {
        $seller = $this->seller('store_partner');
        $other = $this->seller('seller_partner');
        $brand = $this->seller('brand_partner');
        $productId = $this->product($brand['id'], 'Editable Catalog Fan', 1, 1, 'FAN882');
        $mapId = $this->map($productId, $seller['id'], $brand['id'], 'FAN-SKIN', 1);

        $this->actingAs($seller['user'])->patchJson(route('seller.imported.products.commercial.update', $mapId), [
            'commercial_price' => '2200',
            'margin_amount' => 15,
            'margin_type' => 'percentage',
            'commercial_stock' => 9,
            'est_shipping_days' => 6,
            'discount' => 10,
            'name' => 'Renamed Fan',
        ])->assertForbidden();

        $this->assertSame('Editable Catalog Fan', Product::find($productId)->name);

        $this->actingAs($seller['user'])->patchJson(route('seller.imported.products.commercial.update', $mapId), [
            'commercial_price' => '2200',
            'margin_amount' => 15,
            'margin_type' => 'percentage',
            'commercial_stock' => 9,
            'est_shipping_days' => 6,
            'discount' => 10,
        ])->assertOk()
            ->assertJsonPath('map.commercial_price', 2200)
            ->assertJsonPath('map.read_only', 'Canonical catalog details are read-only.');

        $saved = $this->actingAs($seller['user'])->getJson(route('seller.imported.products.commercial.show', $mapId));
        $saved->assertOk();
        $saved->assertJsonPath('map.commercial_price', 2200);
        $saved->assertJsonPath('map.margin_amount', '15.00');
        $saved->assertJsonPath('map.margin_type', 'percentage');
        $saved->assertJsonPath('map.commercial_stock', 9);
        $saved->assertJsonPath('map.discount', '10.00');

        $this->actingAs($other['user'])->patchJson(route('seller.imported.products.commercial.update', $mapId), [
            'commercial_price' => '1',
        ])->assertNotFound();
        $this->assertSame(220000, (int) ProductSellerMap::find($mapId)->store_merchandise_paisa);
    }

    public function test_invalid_commercial_values_are_rejected(): void
    {
        $seller = $this->seller('store_partner');
        $brand = $this->seller('brand_partner');
        $productId = $this->product($brand['id'], 'Validated Catalog Cord', 1, 1, 'CORD883');

        $this->actingAs($seller['user'])->post(route('seller.catalog.import'), $this->commercial([
            'product_id' => $productId,
            'commercial_price' => '-5',
        ]))->assertSessionHasErrors('commercial_price');

        $this->actingAs($seller['user'])->post(route('seller.catalog.import'), $this->commercial([
            'product_id' => $productId,
            'margin_amount' => -2,
        ]))->assertSessionHasErrors('margin_amount');

        $this->actingAs($seller['user'])->post(route('seller.catalog.import'), $this->commercial([
            'product_id' => $productId,
            'margin_type' => 'bonus',
        ]))->assertSessionHasErrors('margin_type');

        $this->actingAs($seller['user'])->post(route('seller.catalog.import'), $this->commercial([
            'product_id' => $productId,
            'discount' => 140,
        ]))->assertSessionHasErrors('discount');

        $this->assertNull(ProductSellerMap::where('seller_id', $seller['id'])->where('product_id', $productId)->first());
    }

    public function test_non_sellers_cannot_import_or_update_listings(): void
    {
        $seller = $this->seller('store_partner');
        $brand = $this->seller('brand_partner');
        $customerId = DB::table('users')->insertGetId([
            'name' => 'Catalog Customer',
            'email' => 'catalog_customer_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        $productId = $this->product($brand['id'], 'Guarded Catalog Item', 1, 1, 'GUARD884');
        $mapId = $this->map($productId, $seller['id'], $brand['id'], 'GUARD-SKIN', 1);
        $customer = User::find($customerId);

        $this->actingAs($customer)->get(route('seller.market'))->assertNotFound();
        $this->actingAs($customer)->post(route('seller.catalog.import'), $this->commercial([
            'product_id' => $productId,
        ]))->assertNotFound();
        $this->actingAs($customer)->post(route('seller.catalog.import-skin'), $this->commercial([
            'token' => 'GUARD-SKIN',
        ]))->assertNotFound();
        $this->actingAs($customer)->patch(route('seller.imported.products.commercial.update', $mapId), [
            'commercial_price' => '10',
        ])->assertNotFound();
        $this->get(route('seller.market'))->assertNotFound();
    }

    private function seller(string $type, int $approved = 1, int $serial = 0): array
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Catalog '.$type,
            'email' => 'catalog_'.$type.'_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => $type,
            'serial_no' => $serial ?: random_int(1000, 9000),
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        DB::table('shops')->insert([
            'user_id' => $id,
            'name' => 'Catalog '.$type.' shop',
            'slug' => 'catalog-'.$type.'-'.$id,
            'address' => '1 Catalog Road',
            'phone' => '03001230000',
            'verification_status' => $approved,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['id' => $id, 'user' => User::find($id)];
    }

    private function product(int $ownerId, string $name, int $approved, int $published, string $sku = 'CATSKU'): int
    {
        $id = DB::table('products')->insertGetId([
            'name' => $name,
            'slug' => 'catalog-'.uniqid(),
            'user_id' => $ownerId,
            'added_by' => 'seller',
            'unit_price' => 1000,
            'approved' => $approved,
            'published' => $published,
            'auction_product' => 0,
            'digital' => 0,
        ]);
        DB::table('product_stocks')->insert([
            'product_id' => $id,
            'sku' => $sku.substr(uniqid(), -4),
            'price' => 1000,
            'qty' => 5,
        ]);

        return $id;
    }

    private function map(int $productId, int $sellerId, int $sourceId, string $skin, int $depth): int
    {
        return DB::table('product_seller_map')->insertGetId([
            'product_id' => $productId,
            'seller_id' => $sellerId,
            'source_seller_id' => $sourceId,
            'original_skin' => $skin,
            'imported' => 1,
            'lineage_depth' => $depth,
            'is_live' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_marketplace_shows_import_policy_and_optional_kyc_gate(): void
    {
        config(['commerce.import_requires_kyc_approved' => false]);
        $seller = $this->seller('store_partner');
        $brand = $this->seller('brand_partner');
        $productId = $this->product($brand['id'], 'Policy Lamp', 1, 1);

        $this->actingAs($seller['user'])->get(route('seller.market'))
            ->assertOk()
            ->assertSee('KYC', false)
            ->assertSee('commission', false);

        config(['commerce.import_requires_kyc_approved' => true]);

        $this->actingAs($seller['user'])->post(route('seller.catalog.import'), $this->commercial([
            'product_id' => $productId,
        ]))->assertSessionHasErrors('catalog');

        config(['commerce.import_requires_kyc_approved' => false]);
    }

    private function commercial(array $overrides = []): array
    {
        return array_merge([
            'commercial_price' => '1500.50',
            'margin_amount' => '25',
            'margin_type' => 'flat',
            'commercial_stock' => 4,
            'est_shipping_days' => 3,
            'discount' => 5,
        ], $overrides);
    }
}
