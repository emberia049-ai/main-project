<?php

namespace Tests\Isolated;

use App\Models\Product;
use App\Models\ProductQuery;
use App\Models\User;
use App\Services\BrandPartnerPortal;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class BrandPartnerPortalConservationTest extends TestCase
{
    private Application $app;
    private \Illuminate\Database\Capsule\Manager $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->db = new \Illuminate\Database\Capsule\Manager($this->app);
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

    public function test_brand_creates_product_with_translations(): void
    {
        $portal = new BrandPartnerPortal();
        $brandId = 11;
        $this->seedUser($brandId, 'seller');

        $productId = $portal->createProduct($brandId, 'Test Product', 'piece', 'Test description');

        $this->assertIsInt($productId);
        $product = $this->table('products')->where('id', $productId)->first();
        $this->assertNotNull($product);
        $this->assertSame('Test Product', $product->name);
        $this->assertSame('piece', $product->unit);
        $this->assertSame(0, (int) $product->approved);
        $this->assertSame(0, (int) $product->published);

        $translation = $this->table('product_translations')->where('product_id', $productId)->where('lang', 'en')->first();
        $this->assertNotNull($translation);
        $this->assertSame('Test Product', $translation->name);
        $this->assertSame('piece', $translation->unit);
        $this->assertSame('Test description', $translation->description);
    }

    public function test_brand_can_update_product_attributes(): void
    {
        $portal = new BrandPartnerPortal();
        $brandId = 11;
        $this->seedUser($brandId, 'seller');

        $productId = $portal->createProduct($brandId, 'Original Product', 'piece', 'Original description');

        $portal->updateAttributes($brandId, $productId, 'Updated Product', 'set', 'Updated description', null);

        $product = $this->table('products')->where('id', $productId)->first();
        $this->assertSame('Updated Product', $product->name);
        $this->assertSame('set', $product->unit);
        $this->assertSame(0, (int) $product->approved);
        $this->assertSame(0, (int) $product->published);

        $translation = $this->table('product_translations')->where('product_id', $productId)->where('lang', 'en')->first();
        $this->assertSame('Updated Product', $translation->name);
        $this->assertSame('set', $translation->unit);
        $this->assertSame('Updated description', $translation->description);
    }

    public function test_brand_cannot_update_another_brands_product(): void
    {
        $portal = new BrandPartnerPortal();
        $brand1 = 11;
        $brand2 = 22;
        $this->seedUser($brand1, 'seller');
        $this->seedUser($brand2, 'seller');

        $productId = $this->createProductDirect($brand1, 'Brand 1 Product');

        $this->assertAborts(404, '', function () use ($portal, $brand2, $productId) {
            $portal->updateAttributes($brand2, $productId, 'Stolen', 'piece', 'Stolen', null);
        });
    }

    public function test_brand_cannot_update_with_invalid_category(): void
    {
        $portal = new BrandPartnerPortal();
        $brandId = 11;
        $this->seedUser($brandId, 'seller');
        $productId = $this->createProductDirect($brandId, 'Test Product');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('Choose a valid category.');

        $portal->updateAttributes($brandId, $productId, 'Test', 'piece', 'Desc', 999999);
    }

    public function test_brand_can_create_and_reply_to_inquiry(): void
    {
        $portal = new BrandPartnerPortal();
        $brandId = 11;
        $customerId = 22;
        $this->seedUser($brandId, 'seller');
        $this->seedUser($customerId, 'customer');

        $productId = $this->createProductDirect($brandId, 'Inquiry Product', true, true);

        $inquiryId = $portal->createInquiry($customerId, $productId, 5, 'customer@example.com', '2026-12-15', 'Need bulk pricing');

        $inquiry = $this->table('product_queries')->where('id', $inquiryId)->first();
        $this->assertNotNull($inquiry);
        $this->assertSame($customerId, (int) $inquiry->customer_id);
        $this->assertSame($brandId, (int) $inquiry->seller_id);
        $this->assertSame($productId, (int) $inquiry->product_id);
        $this->assertStringContainsString('Quantity 5', $inquiry->question);
        $this->assertNull($inquiry->reply);

        // Brand replies
        $portal->reply($brandId, $inquiryId, 'We offer 10% off for orders over 10 units.');

        $updated = $this->table('product_queries')->where('id', $inquiryId)->first();
        $this->assertSame('We offer 10% off for orders over 10 units.', $updated->reply);
    }

    public function test_brand_cannot_reply_twice_to_same_inquiry(): void
    {
        $portal = new BrandPartnerPortal();
        $brandId = 11;
        $customerId = 22;
        $this->seedUser($brandId, 'seller');
        $this->seedUser($customerId, 'customer');
        $productId = $this->createProductDirect($brandId, 'Test Product', true, true);

        $inquiryId = $portal->createInquiry($customerId, $productId, 3, 'customer@example.com', '2026-12-15', '');
        $portal->reply($brandId, $inquiryId, 'First reply');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('This inquiry already has a response.');

        $portal->reply($brandId, $inquiryId, 'Second reply');
    }

    public function test_customer_can_create_inquiry_for_approved_product(): void
    {
        $portal = new BrandPartnerPortal();
        $brandId = 11;
        $customerId = 22;
        $this->seedUser($brandId, 'seller');
        $this->seedUser($customerId, 'customer');

        $productId = $this->createProductDirect($brandId, 'Approved Product', true, true);

        $inquiryId = $portal->createInquiry($customerId, $productId, 10, 'buyer@example.com', '2026-12-20', 'Bulk order inquiry');

        $inquiry = $this->table('product_queries')->where('id', $inquiryId)->first();
        $this->assertNotNull($inquiry);
        $this->assertSame($customerId, (int) $inquiry->customer_id);
        $this->assertSame($brandId, (int) $inquiry->seller_id);
        $this->assertSame($productId, (int) $inquiry->product_id);
    }

    public function test_customer_cannot_create_inquiry_for_unapproved_product(): void
    {
        $portal = new BrandPartnerPortal();
        $brandId = 11;
        $customerId = 22;
        $this->seedUser($brandId, 'seller');
        $this->seedUser($customerId, 'customer');

        $productId = $this->createProductDirect($brandId, 'Unapproved Product', false, true);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('This product is not open for a B2B inquiry.');

        $portal->createInquiry($customerId, $productId, 5, 'buyer@example.com', '2026-12-15', 'Test');
    }

    public function test_customer_cannot_create_inquiry_for_unpublished_product(): void
    {
        $portal = new BrandPartnerPortal();
        $brandId = 11;
        $customerId = 22;
        $this->seedUser($brandId, 'seller');
        $this->seedUser($customerId, 'customer');

        $productId = $this->createProductDirect($brandId, 'Unpublished Product', true, false);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('This product is not open for a B2B inquiry.');

        $portal->createInquiry($customerId, $productId, 5, 'buyer@example.com', '2026-12-15', 'Test');
    }

    public function test_customer_cannot_create_inquiry_with_invalid_quantity(): void
    {
        $portal = new BrandPartnerPortal();
        $brandId = 11;
        $customerId = 22;
        $this->seedUser($brandId, 'seller');
        $this->seedUser($customerId, 'customer');
        $productId = $this->createProductDirect($brandId, 'Test Product', true, true);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('Enter the inquiry quantity, contact, and required date.');

        $portal->createInquiry($customerId, $productId, 0, 'buyer@example.com', '2026-12-15', 'Test');
    }

    public function test_customer_cannot_create_inquiry_with_invalid_date(): void
    {
        $portal = new BrandPartnerPortal();
        $brandId = 11;
        $customerId = 22;
        $this->seedUser($brandId, 'seller');
        $this->seedUser($customerId, 'customer');
        $productId = $this->createProductDirect($brandId, 'Test Product', true, true);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('Enter the inquiry quantity, contact, and required date.');

        $portal->createInquiry($customerId, $productId, 5, 'buyer@example.com', 'invalid-date', 'Test');
    }

    public function test_customer_can_view_own_inquiry(): void
    {
        $portal = new BrandPartnerPortal();
        $brandId = 11;
        $customerId = 22;
        $this->seedUser($brandId, 'seller');
        $this->seedUser($customerId, 'customer');
        $productId = $this->createProductDirect($brandId, 'Test Product', true, true);

        $inquiryId = $portal->createInquiry($customerId, $productId, 3, 'buyer@example.com', '2026-12-15', 'Test note');

        $view = $portal->customerInquiry($customerId, $inquiryId);

        // The inquiryRow returns product name as 'product', not product_id
        $this->assertArrayHasKey('id', $view);
        $this->assertSame('Test Product', $view['product'] ?? '');
        $this->assertSame('open', $view['state']);
        $this->assertStringContainsString('Test note', $view['detailLabel'] ?? $view['question'] ?? '');
    }

    /**
     * @param  int  $expectedCode
     * @param  string|null  $expectedMessage
     * @return void
     */
    private function assertAborts(int $expectedCode, ?string $expectedMessage, callable $action): void
    {
        try {
            $action();
            self::fail('Expected HttpException with code ' . $expectedCode . ' but none was thrown.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            self::assertSame($expectedCode, $e->getStatusCode(), 'Unexpected status code');
            if ($expectedMessage !== null) {
                self::assertStringContainsString($expectedMessage, $e->getMessage(), 'Unexpected message');
            }
        }
    }

    private function seedUser(int $id, string $userType): void
    {
        $row = [
            'id' => $id,
            'name' => 'User ' . $id,
            'email' => 'user' . $id . '@test.com',
            'user_type' => $userType,
            'seller_type' => 'brand_partner',
            'banned' => false,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $this->table('users')->insert($row);
    }

    private function createProductDirect(int $brandId, string $name, bool $approved = true, bool $published = true): int
    {
        $now = now();
        $productId = $this->table('products')->insertGetId([
            'user_id' => $brandId,
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name) . '-' . strtolower(\Illuminate\Support\Str::random(8)),
            'unit_price' => '1000.00',
            'approved' => $approved ? 1 : 0,
            'published' => $published ? 1 : 0,
            'digital' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return $productId;
    }

    private function seed(int $id, string $userType): void
    {
        $row = [
            'id' => $id,
            'name' => 'User ' . $id,
            'email' => 'user' . $id . '@test.com',
            'user_type' => $userType,
            'seller_type' => 'brand_partner',
            'banned' => false,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $this->table('users')->insert($row);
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
            $table->boolean('banned')->default(0);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('categories', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('name', 200);
            $table->string('slug', 255);
            $table->string('unit', 50)->default('');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->boolean('approved')->default(false);
            $table->boolean('published')->default(false);
            $table->boolean('digital')->default(false);
            $table->boolean('auction_product')->default(false);
            $table->boolean('wholesale_product')->default(false);
            $table->string('added_by')->nullable();
            $table->timestamps();
        });
        Schema::create('product_translations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->string('lang');
            $table->string('name');
            $table->string('unit')->default('');
            $table->text('description')->nullable();
            $table->timestamps();
        });
        Schema::create('product_queries', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('product_id');
            $table->text('question');
            $table->text('reply')->nullable();
            $table->timestamps();
        });
    }
}
