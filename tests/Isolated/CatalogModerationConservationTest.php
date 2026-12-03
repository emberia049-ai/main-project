<?php

namespace Tests\Isolated;

use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Services\CatalogModeration;
use App\Services\SellerKycWorkflow;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CatalogModerationConservationTest extends TestCase
{
    private Application $app;
    private Capsule $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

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

        // Set up cache with business_settings for CommissionResolverService
        $cache = new CacheRepository(new ArrayStore());
        $cache->put('business_settings', collect([
            (object) ['type' => 'vendor_commission_activation', 'value' => '0'],
            (object) ['type' => 'seller_commission_type', 'value' => 'product_based'],
            (object) ['type' => 'vendor_commission', 'value' => '10.00'],
        ]));
        $this->app->instance('cache', $cache);
        Cache::swap($cache);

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

    public function test_seller_state_approved_pending_rejected(): void
    {
        $moderation = new CatalogModeration();

        // Approved shop
        $shop = $this->shop(11, 1);
        $this->assertSame('approved', $moderation->sellerState($shop));

        // Pending shop (no rejection reason)
        $shop2 = $this->shop(22, 0);
        $this->assertSame('pending', $moderation->sellerState($shop2));

        // Rejected shop (with rejection reason)
        $shop3 = $this->shop(33, 0, 'Policy violation');
        $this->assertSame('rejected', $moderation->sellerState($shop3));
        $this->assertSame('Policy violation', $moderation->sellerReason($shop3));
    }

    public function test_product_state_approved_pending_rejected(): void
    {
        $moderation = new CatalogModeration();

        // Approved product
        $product = $this->product(11, 'Approved Product', 1, 1);
        $this->assertSame('approved', $moderation->productState($product));

        // Pending product (no rejection reason)
        $product2 = $this->product(11, 'Pending Product', 0, 0);
        $this->assertSame('pending', $moderation->productState($product2));

        // Rejected product (with rejection reason)
        $product3 = $this->product(11, 'Rejected Product', 0, 0, 'Bad quality');
        $this->assertSame('rejected', $moderation->productState($product3));
        $this->assertSame('Bad quality', $moderation->productReason($product3));
    }

    public function test_approve_seller_requires_kyc_documents(): void
    {
        $moderation = new CatalogModeration();
        $admin = $this->user(90, 'admin');
        $seller = $this->user(11, 'seller');
        $shop = $this->shop($seller->id, 0);

        $this->assertAborts(422, 'Both required KYC documents must be approved before seller verification.', function () use ($moderation, $shop, $admin) {
            $moderation->approveSeller($shop, $admin);
        });
    }

    public function test_approve_seller_with_kyc_documents(): void
    {
        $moderation = new CatalogModeration();
        $admin = $this->user(90, 'admin');
        $seller = $this->user(11, 'seller');
        $shop = $this->shop($seller->id, 0);

        // Upload and approve KYC documents
        $this->kycApproved($seller->id);

        $moderation->approveSeller($shop, $admin);

        $this->assertSame(1, (int) $shop->fresh()->verification_status);
        $this->assertNull($shop->fresh()->profile_rejection_reason);
    }

    public function test_reject_seller_requires_reason(): void
    {
        $moderation = new CatalogModeration();
        $admin = $this->user(90, 'admin');
        $seller = $this->user(11, 'seller');
        $shop = $this->shop($seller->id, 0);

        $this->assertAborts(422, 'A rejection reason is required.', function () use ($moderation, $shop, $admin) {
            $moderation->rejectSeller($shop, $admin, '');
        });
    }

    public function test_reject_seller_sets_reason(): void
    {
        $moderation = new CatalogModeration();
        $admin = $this->user(90, 'admin');
        $seller = $this->user(11, 'seller');
        $shop = $this->shop($seller->id, 1);

        $moderation->rejectSeller($shop, $admin, 'Policy violation');

        $this->assertSame(0, (int) $shop->fresh()->verification_status);
        $this->assertSame('Policy violation', $shop->fresh()->profile_rejection_reason);
        $this->assertSame('rejected', $moderation->sellerState($shop->fresh()));
    }

    public function test_approve_product_requires_valid_commission(): void
    {
        $moderation = new CatalogModeration();
        $admin = $this->user(90, 'admin');
        $product = $this->product(11, 'No Commission Product', 0, 0);

        $this->assertAborts(422, 'A product commission rate is required before approval.', function () use ($moderation, $product, $admin) {
            $moderation->approveProduct($product, $admin);
        });
    }

    public function test_approve_product_with_valid_commission(): void
    {
        $moderation = new CatalogModeration();
        $admin = $this->user(90, 'admin');
        $product = $this->product(11, 'Commission Product', 0, 0, null, '12.5');

        $moderation->approveProduct($product, $admin);

        $this->assertSame(1, (int) $product->fresh()->approved);
        $this->assertNull($product->fresh()->catalog_rejection_reason);
    }

    public function test_reject_product_requires_reason(): void
    {
        $moderation = new CatalogModeration();
        $admin = $this->user(90, 'admin');
        $product = $this->product(11, 'Reject Product', 1, 1);

        $this->assertAborts(422, 'A rejection reason is required.', function () use ($moderation, $product, $admin) {
            $moderation->rejectProduct($product, $admin, '');
        });
    }

    public function test_reject_product_unpublishes(): void
    {
        $moderation = new CatalogModeration();
        $admin = $this->user(90, 'admin');
        $product = $this->product(11, 'Reject Product', 1, 1, 'Bad quality');

        $moderation->rejectProduct($product, $admin, 'Bad quality');

        $this->assertSame(0, (int) $product->fresh()->approved);
        $this->assertSame(0, (int) $product->fresh()->published);
        $this->assertSame('Bad quality', $product->fresh()->catalog_rejection_reason);
        $this->assertSame('rejected', $moderation->productState($product->fresh()));
    }

    public function test_set_published_requires_approved_product(): void
    {
        $moderation = new CatalogModeration();
        $admin = $this->user(90, 'admin');
        $product = $this->product(11, 'Unapproved Product', 0, 0);

        $this->assertAborts(422, 'Only an approved product can be published.', function () use ($moderation, $product, $admin) {
            $moderation->setPublished($product, $admin, true);
        });
    }

    public function test_set_published_toggles_status(): void
    {
        $moderation = new CatalogModeration();
        $admin = $this->user(90, 'admin');
        $product = $this->product(11, 'Publish Product', 1, 0);

        $moderation->setPublished($product, $admin, true);

        $this->assertSame(1, (int) $product->fresh()->published);

        $moderation->setPublished($product, $admin, false);

        $this->assertSame(0, (int) $product->fresh()->published);
    }

    public function test_moderation_actions_recorded(): void
    {
        Schema::create('moderation_actions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('actor_user_id');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->string('action');
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        $moderation = new CatalogModeration();
        $admin = $this->user(90, 'admin');
        $seller = $this->user(11, 'seller');
        $shop = $this->shop($seller->id, 0);
        $this->kycApproved($seller->id);

        $moderation->approveSeller($shop, $admin);

        $action = $this->table('moderation_actions')->where('actor_user_id', $admin->id)->first();
        $this->assertNotNull($action);
        $this->assertSame('shop', $action->subject_type);
        $this->assertSame($shop->id, (int) $action->subject_id);
        $this->assertSame('approved', $action->action);
        $this->assertNull($action->reason);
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
        } catch (HttpException $e) {
            self::assertSame($expectedCode, $e->getStatusCode(), 'Unexpected status code');
            if ($expectedMessage !== null) {
                self::assertStringContainsString($expectedMessage, $e->getMessage(), 'Unexpected message');
            }
        }
    }

    private function user(int $id, string $userType, int $banned = 0): User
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
        $this->table('users')->insert($row);

        return User::findOrFail($id);
    }

    private function shop(int $userId, int $verificationStatus = 0, ?string $rejectionReason = null): Shop
    {
        $this->table('shops')->insert([
            'id' => $userId,
            'user_id' => $userId,
            'name' => 'Shop ' . $userId,
            'slug' => 'shop-' . $userId,
            'verification_status' => $verificationStatus,
            'profile_rejection_reason' => $rejectionReason,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Shop::findOrFail($userId);
    }

    private function kycApproved(int $sellerId): void
    {
        foreach (['government_id', 'business_registration'] as $docType) {
            $this->table('seller_kyc_documents')->insert([
                'seller_id' => $sellerId,
                'document_type' => $docType,
                'status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function product(int $sellerId, string $name, int $approved, int $published, ?string $rejectionReason = null, ?string $commissionRate = null): Product
    {
        $productId = $this->table('products')->insertGetId([
            'user_id' => $sellerId,
            'name' => $name,
            'unit_price' => '1000.00',
            'approved' => $approved,
            'published' => $published,
            'digital' => false,
            'admin_commission_rate' => $commissionRate,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($rejectionReason) {
            $this->table('products')->where('id', $productId)->update([
                'catalog_rejection_reason' => $rejectionReason,
            ]);
        }

        return Product::findOrFail($productId);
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
            $table->text('profile_rejection_reason')->nullable();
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
            $table->string('admin_commission_rate')->nullable();
            $table->text('catalog_rejection_reason')->nullable();
            $table->timestamps();
        });
        Schema::create('seller_kyc_documents', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('seller_id');
            $table->string('document_type');
            $table->string('status')->default('pending');
            $table->string('rejection_reason')->nullable();
            $table->timestamps();
        });
    }
}
