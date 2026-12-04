<?php

namespace Tests\Isolated;

use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\User;
use App\Services\CatalogImport;
use App\Services\CatalogModeration;
use App\Services\SellerKycWorkflow;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

class CatalogImportLineageConservationTest extends TestCase
{
    private Application $app;
    private Capsule $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository([
            'app' => ['locale' => 'en'],
            'commerce' => ['import_requires_kyc_approved' => true],
        ]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->app->instance('encrypter', new Encrypter(str_repeat('c', 32), 'aes-256-cbc'));

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        Facade::setFacadeApplication($this->app);
        Model::setConnectionResolver($this->db->getDatabaseManager());

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));

        $this->schema();
        $this->seed();
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels();
        Model::unsetConnectionResolver();
        Model::unsetEventDispatcher();
        $this->db->getDatabaseManager()->purge();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        parent::tearDown();
    }

    private function seed(): void
    {
        // No seed data needed; each test creates its own fixtures
    }

    public function test_seller_can_import_product_by_product_id_with_lineage_depth_one(): void
    {
        $importer = $this->user(11, 'store_partner', 1, 'SP-0001');
        $brand = $this->user(22, 'brand_partner', 1, 'BP-0001');

        $shop = $this->shop($importer->id, 1);
        $this->kycApproved($importer->id);

        $product = $this->product($brand->id, 'Imported Drill', 1, 1, 'DRILL-001', 10);

        $import = new CatalogImport();
        $map = $import->importListing($importer, $product->id, [
            'commercial_price' => '1500.50',
            'commercial_stock' => 4,
            'margin_amount' => '25.00',
            'margin_type' => 'flat',
        ]);

        $this->assertNotNull($map);
        $this->assertNull($map->parent_map_id);
        $this->assertSame(1, (int) $map->lineage_depth);
        $this->assertSame($importer->id, (int) $map->seller_id);
        $this->assertSame($brand->id, (int) $map->source_seller_id);
        $this->assertSame('1500.50', number_format((float) $map->customerUnitPriceRupees(), 2, '.', ''));
        $this->assertSame(4, (int) $map->commercial_stock);
        $this->assertSame('25.00', number_format((float) $map->margin_amount, 2, '.', ''));
        $this->assertSame('flat', $map->margin_type);
    }

    public function test_seller_cannot_import_own_product(): void
    {
        $seller = $this->user(11, 'store_partner', 1, 'SP-0001');
        $shop = $this->shop($seller->id, 1);
        $this->kycApproved($seller->id);

        $product = $this->product($seller->id, 'Own Product', 1, 1, 'OWN-001', 10);

        $import = new CatalogImport();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('You cannot import your own product.');

        $import->importListing($seller, $product->id, []);
    }

    public function test_seller_cannot_import_unapproved_product(): void
    {
        $importer = $this->user(11, 'store_partner', 1, 'SP-0001');
        $brand = $this->user(22, 'brand_partner', 1, 'BP-0001');

        $shop = $this->shop($importer->id, 1);
        $this->kycApproved($importer->id);

        $product = $this->product($brand->id, 'Unapproved Drill', 0, 1, 'UNA-001', 10);

        $import = new CatalogImport();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('That product is not approved.');

        $import->importListing($importer, $product->id, []);
    }

    public function test_seller_cannot_import_unpublished_product(): void
    {
        $importer = $this->user(11, 'store_partner', 1, 'SP-0001');
        $brand = $this->user(22, 'brand_partner', 1, 'BP-0001');

        $shop = $this->shop($importer->id, 1);
        $this->kycApproved($importer->id);

        $product = $this->product($brand->id, 'Unpublished Drill', 1, 0, 'UNP-001', 10);

        $import = new CatalogImport();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('That product is not published.');

        $import->importListing($importer, $product->id, []);
    }

    public function test_duplicate_import_is_rejected(): void
    {
        $importer = $this->user(11, 'store_partner', 1, 'SP-0001');
        $brand = $this->user(22, 'brand_partner', 1, 'BP-0001');

        $shop = $this->shop($importer->id, 1);
        $this->kycApproved($importer->id);

        $product = $this->product($brand->id, 'Duplicate Drill', 1, 1, 'DUP-001', 10);

        $import = new CatalogImport();
        $import->importListing($importer, $product->id, []);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('You already imported this product.');

        $import->importListing($importer, $product->id, []);
    }

    public function test_import_without_kyc_is_blocked(): void
    {
        $importer = $this->user(11, 'store_partner', 1, 'SP-0001');
        $brand = $this->user(22, 'brand_partner', 1, 'BP-0001');

        $shop = $this->shop($importer->id, 1);
        // No KYC approval

        $product = $this->product($brand->id, 'KYC Blocked Drill', 1, 1, 'KYC-001', 10);

        $import = new CatalogImport();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Complete KYC approval before importing new listings.');

        $import->importListing($importer, $product->id, []);
    }

    public function test_token_import_creates_second_hop_lineage(): void
    {
        $importer1 = $this->user(11, 'store_partner', 1, 'SP-0001');
        $importer2 = $this->user(33, 'store_partner', 1, 'SP-0002');
        $brand = $this->user(22, 'brand_partner', 1, 'BP-0001');

        $this->shop($importer1->id, 1);
        $this->shop($importer2->id, 1);
        $this->kycApproved($importer1->id);
        $this->kycApproved($importer2->id);

        $product = $this->product($brand->id, 'Token Drill', 1, 1, 'TOK-001', 10);

        $import = new CatalogImport();

        // First import by importer1 (depth 1)
        $map1 = $import->importListing($importer1, $product->id, []);

        // Second import by importer2 using importer1's token (depth 2)
        $token = $map1->original_skin;
        $map2 = $import->importToken($importer2, $token, []);

        $this->assertNotNull($map2);
        $this->assertSame($map1->id, (int) $map2->parent_map_id);
        $this->assertSame(2, (int) $map2->lineage_depth);
        $this->assertSame($importer2->id, (int) $map2->seller_id);
        $this->assertSame($brand->id, (int) $map2->source_seller_id);
    }

    public function test_seller_cannot_import_own_token(): void
    {
        $importer = $this->user(11, 'store_partner', 1, 'SP-0001');
        $brand = $this->user(22, 'brand_partner', 1, 'BP-0001');

        $shop = $this->shop($importer->id, 1);
        $this->kycApproved($importer->id);

        $product = $this->product($brand->id, 'Own Token Drill', 1, 1, 'OWN-TOK-001', 10);

        $import = new CatalogImport();
        $map = $import->importListing($importer, $product->id, []);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('You cannot import your own SKIN.');

        $import->importToken($importer, $map->original_skin, []);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $importer = $this->user(11, 'store_partner', 1, 'SP-0001');

        $shop = $this->shop($importer->id, 1);
        $this->kycApproved($importer->id);

        $import = new CatalogImport();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('That SKIN or D-SKIN was not found.');

        $import->importToken($importer, 'nonexistent-token', []);
    }

    public function test_resolve_by_cart_skin_matches_original_skin(): void
    {
        $seller = $this->user(11, 'store_partner', 1, 'SP-0001');
        $brand = $this->user(22, 'brand_partner', 1, 'BP-0001');

        $this->shop($seller->id, 1);
        $this->kycApproved($seller->id);

        $product = $this->product($brand->id, 'Resolve Drill', 1, 1, 'RES-001', 10);

        $import = new CatalogImport();
        $map = $import->importListing($seller, $product->id, []);

        $resolved = ProductSellerMap::resolveByCartSkin($map->original_skin);

        $this->assertNotNull($resolved);
        $this->assertSame($map->id, (int) $resolved->id);
    }

    public function test_resolve_by_cart_skin_matches_encrypted_hash(): void
    {
        $seller = $this->user(11, 'store_partner', 1, 'SP-0001');
        $brand = $this->user(22, 'brand_partner', 1, 'BP-0001');

        $this->shop($seller->id, 1);
        $this->kycApproved($seller->id);

        $product = $this->product($brand->id, 'Hash Drill', 1, 1, 'HSH-001', 10);

        $import = new CatalogImport();
        $map = $import->importListing($seller, $product->id, []);

        $resolved = ProductSellerMap::resolveByCartSkin($map->encrypted_hash);

        $this->assertNotNull($resolved);
        $this->assertSame($map->id, (int) $resolved->id);
    }

    public function test_resolve_by_cart_skin_returns_null_for_unknown_token(): void
    {
        $resolved = ProductSellerMap::resolveByCartSkin('unknown-token');
        $this->assertNull($resolved);
    }

    public function test_lineage_from_import_calculates_depth_and_store_partner(): void
    {
        $importer = $this->user(11, 'store_partner', 1, 'SP-0001');

        // No parent -> depth 1, no store_partner_id
        $lineage1 = ProductSellerMap::lineageFromImport($importer->id, null);
        $this->assertSame(1, $lineage1['lineage_depth']);
        $this->assertNull($lineage1['store_partner_id']);

        // With parent that has store_partner_id -> depth 2, store_partner_id from parent
        $parent = $this->productSellerMap(11, $brandId = 22, null);
        $parent->lineage_depth = 1;
        $parent->store_partner_id = 11;
        $parent->save();

        $lineage2 = ProductSellerMap::lineageFromImport($importer->id, $parent->id);
        $this->assertSame(2, $lineage2['lineage_depth']);
        $this->assertSame(11, $lineage2['store_partner_id']);
    }

    public function test_commercial_snapshot_applied_to_order_detail(): void
    {
        $seller = $this->user(11, 'store_partner', 1, 'SP-0001');
        $brand = $this->user(22, 'brand_partner', 1, 'BP-0001');

        $this->shop($seller->id, 1);
        $this->kycApproved($seller->id);

        $product = $this->product($brand->id, 'Snapshot Drill', 1, 1, 'SNP-001', 10);

        $import = new CatalogImport();
        $map = $import->importListing($seller, $product->id, [
            'commercial_price' => '1500.50',
            'commercial_stock' => 4,
            'upstream' => '1200.00',
            'margin_amount' => '25.00',
            'margin_type' => 'flat',
        ]);

        // Create an order detail and apply commercial snapshot
        Schema::create('order_details', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('seller_map_id')->nullable();
            $table->unsignedBigInteger('parent_map_id')->nullable();
            $table->decimal('upstream_merchandise_paisa', 12, 2)->nullable();
            $table->decimal('store_merchandise_paisa', 12, 2)->nullable();
            $table->unsignedTinyInteger('lineage_depth')->nullable();
            $table->unsignedBigInteger('store_partner_id')->nullable();
            $table->timestamps();
        });

        $orderDetail = new \App\Models\OrderDetail();
        $map->applyCommercialSnapshot($orderDetail);

        $this->assertSame($map->id, $orderDetail->seller_map_id);
        $this->assertSame($map->parent_map_id, $orderDetail->parent_map_id);
        $this->assertSame($map->upstream_merchandise_paisa, $orderDetail->upstream_merchandise_paisa);
        $this->assertSame($map->store_merchandise_paisa, $orderDetail->store_merchandise_paisa);
        $this->assertSame($map->lineage_depth, $orderDetail->lineage_depth);
        $this->assertSame($map->store_partner_id, $orderDetail->store_partner_id);
    }

    private function user(int $id, string $userType, int $banned = 0, ?string $serialNo = null): User
    {
        $row = [
            'id' => $id,
            'name' => 'User ' . $id,
            'email' => 'user' . $id . '@test.com',
            'user_type' => $userType,
            'banned' => $banned,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if ($serialNo) {
            $row['serial_no'] = $serialNo;
        }
        if ($userType === 'seller') {
            $row['seller_type'] = 'store_partner';
        }
        $this->table('users')->insert($row);

        return User::findOrFail($id);
    }

    private function shop(int $userId, int $verificationStatus = 0): void
    {
        $this->table('shops')->insert([
            'id' => $userId,
            'user_id' => $userId,
            'name' => 'Shop ' . $userId,
            'slug' => 'shop-' . $userId,
            'verification_status' => $verificationStatus,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function kycApproved(int $sellerId): void
    {
        $this->table('seller_kyc_documents')->insert([
            'id' => $sellerId * 10 + 1,
            'seller_id' => $sellerId,
            'document_type' => 'government_id',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->table('seller_kyc_documents')->insert([
            'id' => $sellerId * 10 + 2,
            'seller_id' => $sellerId,
            'document_type' => 'business_registration',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function product(int $sellerId, string $name, int $approved, int $published, string $sku, int $qty = 0): \App\Models\Product
    {
        $productId = $this->table('products')->insertGetId([
            'id' => $sellerId * 1000 + abs(crc32($name)),
            'user_id' => $sellerId,
            'name' => $name,
            'unit_price' => '1000.00',
            'approved' => $approved,
            'published' => $published,
            'digital' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->table('product_stocks')->insert([
            'id' => $productId,
            'product_id' => $productId,
            'variant' => 'default',
            'qty' => $qty,
            'sku' => $sku,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return \App\Models\Product::findOrFail($productId);
    }

    private function productSellerMap(int $sellerId, int $productId, ?int $parentMapId): ProductSellerMap
    {
        return new ProductSellerMap([
            'id' => $sellerId * 1000 + $productId,
            'product_id' => $productId,
            'seller_id' => $sellerId,
            'source_seller_id' => $productId,
            'original_skin' => 'test-skin-' . $productId,
            'encrypted_hash' => 'test-hash-' . $productId,
            'encrypted_value' => 'test-encrypted-' . $productId,
            'sku' => 'SKU-' . $productId,
            'imported' => 1,
            'parent_map_id' => $parentMapId,
            'lineage_depth' => 1,
            'store_partner_id' => null,
            'commercial_stock' => 0,
            'is_live' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }

    private function schema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->string('user_type');
            $table->string('seller_type')->nullable();
            $table->string('serial_no')->nullable();
            $table->boolean('banned')->default(0);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('shops', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->string('slug');
            $table->unsignedInteger('verification_status')->default(0);
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->boolean('approved')->default(0);
            $table->boolean('published')->default(0);
            $table->boolean('digital')->default(false);
            $table->boolean('auction_product')->default(0);
            $table->timestamps();
        });
        Schema::create('product_stocks', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->string('variant')->default('');
            $table->unsignedInteger('qty')->default(0);
            $table->string('sku')->nullable();
            $table->timestamps();
        });
        Schema::create('product_seller_map', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->text('original_skin')->nullable();
            $table->text('encrypted_hash')->nullable();
            $table->text('encrypted_value')->nullable();
            $table->text('sku')->nullable();
            $table->unsignedInteger('product_id');
            $table->unsignedInteger('seller_id');
            $table->unsignedInteger('source_seller_id');
            $table->tinyInteger('imported')->default(0);
            $table->unsignedBigInteger('parent_map_id')->nullable();
            $table->unsignedTinyInteger('lineage_depth')->default(0);
            $table->unsignedBigInteger('store_partner_id')->nullable();
            $table->decimal('store_merchandise_paisa', 12, 2)->nullable();
            $table->decimal('upstream_merchandise_paisa', 12, 2)->nullable();
            $table->decimal('margin_amount', 12, 2)->nullable();
            $table->string('margin_type')->nullable();
            $table->unsignedInteger('commercial_stock')->nullable();
            $table->boolean('is_live')->default(true);
            $table->timestamps();
        });
        Schema::create('seller_kyc_documents', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('seller_id');
            $table->string('document_type');
            $table->string('status')->default('pending');
            $table->string('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }
}
