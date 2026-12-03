<?php

namespace Tests\Isolated;

use App\Models\User;
use App\Services\DeliveryEarning;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DeliveryEarningTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private DeliveryEarning $service;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['commerce' => ['earning_admin_user_id' => 1]]));
        Facade::clearResolvedInstances(); Facade::setFacadeApplication($this->app);
        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new \Illuminate\Events\Dispatcher($this->app)); $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('users', function (Blueprint $t) { $t->increments('id'); $t->string('user_type'); $t->timestamps(); });
        $schema->create('orders', function (Blueprint $t) { $t->increments('id'); $t->integer('combined_order_id')->nullable(); $t->integer('user_id'); $t->string('payment_status'); $t->string('delivery_status'); $t->string('delivery_viewed')->nullable(); $t->timestamp('delivered_date')->nullable(); $t->decimal('coupon_discount', 20, 2)->nullable(); $t->timestamps(); });
        $schema->create('order_details', function (Blueprint $t) { $t->increments('id'); $t->integer('order_id'); $t->integer('seller_id'); $t->integer('source_seller_id')->nullable(); $t->integer('product_id')->nullable(); $t->integer('quantity')->default(1); $t->unsignedBigInteger('upstream_merchandise_paisa')->nullable(); $t->unsignedBigInteger('store_merchandise_paisa')->nullable(); $t->decimal('discount', 12, 2)->nullable(); $t->decimal('tax', 20, 2)->nullable(); $t->decimal('shipping_cost', 20, 2)->nullable(); $t->string('payment_status'); $t->string('delivery_status'); $t->string('seller_profit_amount')->nullable(); $t->string('source_seller_profit_amount')->nullable(); $t->string('admin_profit_amount')->nullable(); $t->timestamps(); });
        $schema->create('wallets', function (Blueprint $t) { $t->increments('id'); $t->integer('user_id'); $t->decimal('amount', 20, 2); $t->boolean('offline_payment')->default(0); $t->boolean('approval')->default(1); $t->timestamps(); });
        $schema->create('wallet_transactions', function (Blueprint $t) { $t->increments('id'); $t->integer('wallet_id'); $t->integer('user_id'); $t->integer('order_id')->nullable(); $t->decimal('amount', 20, 2); $t->string('type'); $t->string('source'); $t->integer('source_user_id')->nullable(); $t->string('description'); $t->timestamps(); });
        (require dirname(__DIR__, 2).'/database/migrations/2026_10_27_110000_create_delivery_earning_operations.php')->up();
        $this->table('users')->insert([
            ['id' => 1, 'user_type' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 10, 'user_type' => 'seller', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 20, 'user_type' => 'seller', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 30, 'user_type' => 'seller', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->service = new DeliveryEarning();
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels(); Model::unsetConnectionResolver(); Model::unsetEventDispatcher();
        $this->db->getDatabaseManager()->purge(); Facade::clearResolvedInstances(); Facade::setFacadeApplication(null);
        $this->app->flush(); Application::setInstance(null);
    }

    public function testPaidDeliveryCreditsEachSavedEntitlementExactlyOnce(): void
    {
        $this->order(100, 'paid');
        $this->detail(501, 100, 10, 20, '10.01', '2.02', '1.03');

        $first = $this->service->deliver(100, $this->actor(10));
        self::assertSame('delivered', $first->delivery_status);
        self::assertSame('paid', $this->table('order_details')->where('id', 501)->value('payment_status'));
        self::assertSame(3, $this->table('delivery_earning_operations')->count());
        self::assertSame(3, $this->table('wallet_transactions')->count());
        self::assertSame(['103', '1001', '202'], $this->table('delivery_earning_operations')->orderBy('beneficiary_user_id')->pluck('amount_minor')->map(fn ($v) => (string) $v)->all());
        self::assertSame(['1.03', '10.01', '2.02'], $this->table('wallets')->orderBy('user_id')->pluck('amount')->map(fn ($v) => number_format((float) $v, 2, '.', ''))->all());

        $this->service->deliver(100, $this->actor(10));
        self::assertSame(3, $this->table('delivery_earning_operations')->count());
        self::assertSame(3, $this->table('wallet_transactions')->count());
        self::assertSame('10.01', number_format((float) $this->table('wallets')->where('user_id', 10)->value('amount'), 2, '.', ''));
    }

    public function testInvalidSavedAmountRollsBackEveryDeliveryAndCreditWrite(): void
    {
        $this->order(101, 'paid');
        $this->detail(502, 101, 10, 20, '3.001', '2.00', '1.00');
        try { $this->service->deliver(101, $this->actor(10)); self::fail('Invalid saved amount accepted.'); }
        catch (HttpException $e) { self::assertSame(409, $e->getStatusCode()); }
        self::assertSame('pending', $this->table('orders')->where('id', 101)->value('delivery_status'));
        self::assertSame('pending', $this->table('order_details')->where('id', 502)->value('delivery_status'));
        self::assertSame(0, $this->table('wallets')->count());
        self::assertSame(0, $this->table('delivery_earning_operations')->count());
    }

    public function testForeignSellerCannotReadOrMutateOrderAndUnpaidDeliveryCreatesNoMoney(): void
    {
        $this->order(102, 'unpaid');
        $this->detail(503, 102, 10, null, '10.00', null, '1.00');
        try { $this->service->deliver(102, $this->actor(30)); self::fail('Foreign seller accepted.'); }
        catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {}
        self::assertSame('pending', $this->table('orders')->where('id', 102)->value('delivery_status'));
        $this->service->deliver(102, $this->actor(10));
        self::assertSame('delivered', $this->table('orders')->where('id', 102)->value('delivery_status'));
        self::assertSame(0, $this->table('wallets')->count());
        self::assertSame(0, $this->table('wallet_transactions')->count());
    }

    public function testMerchandiseSnapshotCreditsPlatformLedgerOnce(): void
    {
        $this->order(103, 'paid');
        $this->table('order_details')->insert([
            'id' => 504,
            'order_id' => 103,
            'seller_id' => 10,
            'source_seller_id' => 20,
            'payment_status' => 'unpaid',
            'delivery_status' => 'pending',
            'seller_profit_amount' => '1.00',
            'source_seller_profit_amount' => '2.00',
            'admin_profit_amount' => '3.00',
            'quantity' => 1,
            'upstream_merchandise_paisa' => 1000000,
            'store_merchandise_paisa' => 1150000,
            'discount' => 0,
            'tax' => 500,
            'shipping_cost' => 80,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = new DeliveryEarning(new \App\Services\PlatformLedger(), function () {
            return 100000;
        });
        $service->deliver(103, $this->actor(10));

        self::assertSame(['100000', '150000', '900000'], $this->table('delivery_earning_operations')->orderBy('beneficiary_user_id')->pluck('amount_minor')->map(fn ($v) => (string) $v)->all());
        self::assertSame('11500.00', number_format((float) $this->table('wallets')->sum('amount'), 2, '.', ''));
        $service->deliver(103, $this->actor(10));
        self::assertSame(3, $this->table('delivery_earning_operations')->count());
        self::assertSame('11500.00', number_format((float) $this->table('wallets')->sum('amount'), 2, '.', ''));
    }

    private function order(int $id, string $payment): void
    {
        $this->table('orders')->insert(['id' => $id, 'user_id' => 99, 'payment_status' => $payment, 'delivery_status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function detail(int $id, int $order, int $seller, ?int $source, ?string $sellerAmount, ?string $sourceAmount, ?string $adminAmount): void
    {
        $this->table('order_details')->insert(['id' => $id, 'order_id' => $order, 'seller_id' => $seller, 'source_seller_id' => $source, 'payment_status' => 'unpaid', 'delivery_status' => 'pending', 'seller_profit_amount' => $sellerAmount, 'source_seller_profit_amount' => $sourceAmount, 'admin_profit_amount' => $adminAmount, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function actor(int $id): User
    {
        $user = (new User())->setRawAttributes(['id' => $id, 'user_type' => 'seller']); $user->exists = true; return $user;
    }

    private function table(string $name) { return $this->db->getConnection()->table($name); }
}
