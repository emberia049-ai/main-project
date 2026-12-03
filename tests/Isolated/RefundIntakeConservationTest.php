<?php

namespace Tests\Isolated;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\RefundRequest;
use App\Models\User;
use App\Services\RefundIntake;
use App\Services\RefundPolicy;
use App\Services\RefundAllowance;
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
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RefundIntakeConservationTest extends TestCase
{
    private Application $app;
    private Capsule $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository([
            'app' => ['locale' => 'en'],
            'commerce' => ['import_requires_kyc_approved' => false],
        ]));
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

    public function test_buyer_can_submit_refund_claim_for_owned_line(): void
    {
        $intake = new RefundIntake();
        $buyer = $this->user(11, 'customer');
        $seller = $this->user(22, 'seller');
        $product = $this->product($seller->id, 'Test Product');
        $order = $this->order($buyer->id, $product->id);
        $line = $this->orderLine($order->id, $product->id, $seller->id);

        $result = $intake->submit($buyer, $line->id, 'damaged', 1, 'damaged');

        $this->assertTrue($result['created']);
        $this->assertNotNull($result['claim']->id);
        $this->assertSame('damaged', $result['claim']->reason_code);
    }

    public function test_submit_sets_claim_properties_correctly(): void
    {
        $intake = new RefundIntake();
        $buyer = $this->user(11, 'customer');
        $seller = $this->user(22, 'seller');
        $product = $this->product($seller->id, 'Test Product');
        $order = $this->order($buyer->id, $product->id);
        $line = $this->orderLine($order->id, $product->id, $seller->id);

        $result = $intake->submit($buyer, $line->id, 'defective', 1, 'defective');

        $this->assertTrue($result['created']);
        $claim = $result['claim'];
        $this->assertSame($buyer->id, (int) $claim->user_id);
        $this->assertSame($order->id, (int) $claim->order_id);
        $this->assertSame($line->id, (int) $claim->order_detail_id);
        $this->assertSame($seller->id, (int) $claim->seller_id);
        $this->assertSame(1, (int) $claim->requested_quantity);
        $this->assertSame('defective', $claim->reason_code);
        $this->assertSame(0, (int) $claim->seller_approval);
        $this->assertSame(0, (int) $claim->admin_approval);
        $this->assertSame(0, (int) $claim->refund_status);
    }

    public function test_invalid_reason_code_throws_exception(): void
    {
        $intake = new RefundIntake();
        $buyer = $this->user(11, 'customer');
        $seller = $this->user(22, 'seller');
        $product = $this->product($seller->id, 'Test Product');
        $order = $this->order($buyer->id, $product->id);
        $line = $this->orderLine($order->id, $product->id, $seller->id);

        try {
            $intake->submit($buyer, $line->id, 'broken item', 1, 'invalid_code');
            self::fail('Expected exception but none was thrown.');
        } catch (\Throwable $e) {
            $code = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : $e->getCode();
            self::assertSame(422, $code);
            self::assertStringContainsString('Select a valid refund reason.', $e->getMessage());
        }
    }

    private function user(int $id, string $userType): \App\Models\User
    {
        $row = [
            'id' => $id,
            'name' => 'User ' . $id,
            'email' => 'user' . $id . '@test.com',
            'user_type' => $userType,
            'banned' => false,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $this->table('users')->insert($row);

        return \App\Models\User::findOrFail($id);
    }

    private function product(int $sellerId, string $name): \App\Models\Product
    {
        $id = $this->table('products')->insertGetId([
            'user_id' => $sellerId,
            'name' => $name,
            'unit_price' => '1000.00',
            'approved' => 1,
            'published' => 1,
            'digital' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return \App\Models\Product::findOrFail($id);
    }

    private function order(int $buyerId, int $productId): \App\Models\Order
    {
        $orderId = 1000 + $productId;
        $this->table('orders')->insert([
            'id' => $orderId,
            'user_id' => $buyerId,
            'code' => 'ORD-' . $productId,
            'delivery_status' => 'delivered',
            'payment_status' => 'paid',
            'delivery_viewed' => '0',
            'payment_status_viewed' => '0',
            'grand_total' => '1000.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return \App\Models\Order::findOrFail($orderId);
    }

    private function orderLine(int $orderId, int $productId, int $sellerId): \App\Models\OrderDetail
    {
        $lineId = $orderId + 1000;
        $this->table('order_details')->insert([
            'id' => $lineId,
            'order_id' => $orderId,
            'seller_id' => $sellerId,
            'product_id' => $productId,
            'price' => '1000.00',
            'tax' => '0.00',
            'shipping_cost' => '0.00',
            'shipping_type' => 'standard',
            'quantity' => 1,
            'variation' => 'default',
            'item_skin' => 'default',
            'delivery_status' => 'delivered',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return \App\Models\OrderDetail::findOrFail($lineId);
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
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->boolean('approved')->default(false);
            $table->boolean('published')->default(false);
            $table->boolean('digital')->default(false);
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('code');
            $table->string('delivery_status');
            $table->string('payment_status');
            $table->string('delivery_viewed')->default('0');
            $table->string('payment_status_viewed')->default('0');
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table): void {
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
            $table->string('delivery_status');
            $table->string('payment_status')->default('pending');
            $table->timestamps();
        });
        Schema::create('refund_requests', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_detail_id');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedInteger('seller_approval')->default(0);
            $table->unsignedInteger('admin_approval')->default(0);
            $table->unsignedInteger('admin_seen')->default(0);
            $table->unsignedInteger('refund_status')->default(0);
            $table->unsignedInteger('requested_quantity')->default(1);
            $table->string('reason_code');
            $table->text('reason');
            $table->decimal('refund_amount', 14, 2);
            $table->timestamps();
        });
    }
}
