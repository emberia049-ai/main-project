<?php

namespace Tests\Isolated;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\RefundRequest;
use App\Models\User;
use App\Services\SellerRefundReview;
use Illuminate\Auth\Access\Gate as AuthGate;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SellerRefundReviewConservationTest extends TestCase
{
    private Application $app;
    private \Illuminate\Database\Capsule\Manager $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository([
            'app' => ['locale' => 'en'],
        ]));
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
        if (class_exists(\Mockery::class)) {
            \Mockery::close();
        }
        parent::tearDown();
    }

    public function test_seller_can_approve_claim(): void
    {
        $review = new SellerRefundReview();
        $seller = $this->seller(11);
        $claim = $this->createClaim(1, $seller->id);

        $result = $review->decide($seller, $claim->id, 'approve', 'Item damaged');

        $this->assertSame(1, (int) $result->seller_approval);
        $this->assertNull($result->reject_reason);
    }

    public function test_seller_can_reject_claim(): void
    {
        $review = new SellerRefundReview();
        $seller = $this->seller(11);
        $claim = $this->createClaim(2, $seller->id);

        $result = $review->decide($seller, $claim->id, 'reject', 'Item not damaged');

        $this->assertSame(2, (int) $result->seller_approval);
        $this->assertSame('Item not damaged', $result->reject_reason);
    }

    public function test_reject_requires_reason(): void
    {
        $review = new SellerRefundReview();
        $seller = $this->seller(11);
        $claim = $this->createClaim(3, $seller->id);

        try {
            $review->decide($seller, $claim->id, 'reject', '');
            self::fail('Expected ValidationException but none was thrown.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            self::assertArrayHasKey('reason', $e->errors());
        }
    }

    public function test_non_seller_cannot_review(): void
    {
        $review = new SellerRefundReview();
        $customer = $this->customer(1);
        $claim = $this->createClaim(4, 11);

        $this->assertAborts(403, null, function () use ($review, $customer, $claim) {
            $review->decide($customer, $claim->id, 'approve', 'test');
        });
    }

    public function test_seller_cannot_review_other_sellers_claim(): void
    {
        $review = new SellerRefundReview();
        $seller1 = $this->seller(11);
        $seller2 = $this->seller(12);
        $claim = $this->createClaim(5, $seller2->id);

        try {
            $review->decide($seller1, $claim->id, 'approve', 'test');
            self::fail('Expected ModelNotFoundException but none was thrown.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            self::assertSame(RefundRequest::class, $e->getModel());
            self::assertSame([$claim->id], $e->getIds());
        }
    }

    public function test_already_decided_claim_cannot_be_changed(): void
    {
        $review = new SellerRefundReview();
        $seller = $this->seller(11);
        $claim = $this->createClaim(6, $seller->id);

        $review->decide($seller, $claim->id, 'approve', 'test');

        $this->assertAborts(409, 'Refund review is already decided.', function () use ($review, $seller, $claim) {
            $review->decide($seller, $claim->id, 'reject', 'changed mind');
        });
    }

    public function test_seller_can_view_own_claims(): void
    {
        $review = new SellerRefundReview();
        $seller = $this->seller(11);
        $this->createClaim(7, $seller->id);
        $this->createClaim(8, $seller->id);

        $claims = $review->claims($seller)->get();

        $this->assertCount(2, $claims);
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

    private function seller(int $id): User
    {
        $row = [
            'id' => $id,
            'name' => 'Seller ' . $id,
            'email' => 'seller' . $id . '@test.com',
            'user_type' => 'seller',
            'banned' => false,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $this->table('users')->insert($row);

        return (new SellerRefundReviewPermissionUser())->setRawAttributes(['id' => $id, 'banned' => false, 'user_type' => 'seller']);
    }

    private function customer(int $id): User
    {
        $row = [
            'id' => $id,
            'name' => 'Customer ' . $id,
            'email' => 'customer' . $id . '@test.com',
            'user_type' => 'customer',
            'banned' => false,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $this->table('users')->insert($row);

        return (new SellerRefundReviewPermissionUser())->setRawAttributes(['id' => $id, 'banned' => false, 'user_type' => 'customer']);
    }

    private function createClaim(int $id, int $sellerId): RefundRequest
    {
        $orderId = 100 + $id;
        $lineId = 1000 + $id;

        $this->table('orders')->insert([
            'id' => $orderId,
            'user_id' => 1,
            'code' => 'ORD-' . $orderId,
            'delivery_status' => 'delivered',
            'payment_status' => 'paid',
            'delivery_viewed' => '0',
            'payment_status_viewed' => '0',
            'coupon_discount' => '0.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->table('order_details')->insert([
            'id' => $lineId,
            'order_id' => $orderId,
            'seller_id' => $sellerId,
            'product_id' => 1,
            'price' => '1000.00',
            'tax' => '0.00',
            'shipping_cost' => '0.00',
            'shipping_type' => 'standard',
            'quantity' => 1,
            'variation' => 'default',
            'item_skin' => 'default',
            'delivery_status' => 'delivered',
            'payment_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $claim = new RefundRequest();
        $claim->forceFill([
            'id' => $id,
            'order_id' => $orderId,
            'order_detail_id' => $lineId,
            'user_id' => 1,
            'seller_id' => $sellerId,
            'requested_quantity' => 1,
            'reason' => 'damaged',
            'seller_approval' => 0,
            'admin_approval' => 0,
            'refund_status' => 0,
            'reject_reason' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $claim->save();

        return $claim;
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }

    private function schema(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('name');
                $table->string('email')->unique();
                $table->string('user_type');
                $table->boolean('banned')->default(0);
                $table->timestamp('email_verified_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id');
                $table->string('code');
                $table->string('delivery_status');
                $table->string('payment_status');
                $table->string('delivery_viewed')->default('0');
                $table->string('payment_status_viewed')->default('0');
                $table->decimal('coupon_discount', 14, 2)->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('order_details')) {
            Schema::create('order_details', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('seller_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('price', 14, 2);
                $table->decimal('tax', 14, 2);
                $table->decimal('shipping_cost', 14, 2);
                $table->string('shipping_type');
                $table->unsignedInteger('quantity');
                $table->string('variation')->default('');
                $table->string('item_skin');
                $table->string('item_enc_skin')->nullable();
                $table->unsignedBigInteger('seller_map_id')->nullable();
                $table->unsignedBigInteger('parent_map_id')->nullable();
                $table->unsignedBigInteger('upstream_merchandise_paisa')->nullable();
                $table->unsignedBigInteger('store_merchandise_paisa')->nullable();
                $table->unsignedInteger('lineage_depth')->nullable();
                $table->unsignedBigInteger('store_partner_id')->nullable();
                $table->boolean('commercial_stock_consumed')->default(false);
                $table->string('delivery_status');
                $table->string('payment_status');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_requests')) {
            Schema::create('refund_requests', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('order_detail_id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('seller_id');
                $table->unsignedInteger('requested_quantity');
                $table->string('reason');
                $table->unsignedTinyInteger('seller_approval')->default(0);
                $table->unsignedTinyInteger('admin_approval')->default(0);
                $table->unsignedTinyInteger('refund_status')->default(0);
                $table->text('reject_reason')->nullable();
                $table->timestamps();
            });
        }
    }
}

class SellerRefundReviewPermissionUser extends User
{
    public function can($abilities, $arguments = []): bool
    {
        return true; // Permissions checked via user_type in service
    }
}
