<?php

namespace Tests\Isolated;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderCancellationService;
use App\Services\WalletOrderRefund;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;

class OrderCancellationMonetaryConservationTest extends TestCase
{
    private Application $app;
    private Capsule $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository([
            'wallets' => ['default_currency' => 'PKR'],
        ]));
        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        Schema::setFacadeApplication($this->app);
        Model::setConnectionResolver($this->db->getDatabaseManager());

        $this->app->instance('auth', new class {
            public function user(): ?User
            {
                return User::query()->where('id', 22)->first();
            }
            public function check(): bool
            {
                return true;
            }
            public function id(): ?int
            {
                return 22;
            }
        });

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

    public function test_wallet_refund_credits_exact_grand_total_once_on_cancel(): void
    {
        $orderId = 101;
        $grandTotal = 250.00;

        $result = app(OrderCancellationService::class)->cancel($orderId);

        self::assertTrue($result, 'Cancellation should succeed');
        self::assertSame('cancelled', $this->table('orders')->where('id', $orderId)->value('delivery_status'));
        self::assertSame('cancelled', $this->table('order_details')->where('order_id', $orderId)->value('delivery_status'));

        $wallet = $this->table('wallets')->where('user_id', 22)->first();
        self::assertNotNull($wallet);
        self::assertSame($grandTotal, (float) $wallet->amount);

        $tx = $this->table('wallet_transactions')->where('source', 'order_cancel_refund:'.$orderId)->first();
        self::assertNotNull($tx);
        self::assertSame($grandTotal, (float) $tx->amount);
        self::assertSame('credit', $tx->type);

        self::assertSame(5, (int) $this->table('product_stocks')->where('id', 401)->value('qty'));
        self::assertSame(5, (int) $this->table('product_seller_map')->where('id', 501)->value('commercial_stock'));
    }

    public function test_replaying_cancel_does_not_refund_wallet_twice(): void
    {
        $orderId = 101;
        $grandTotal = 250.00;

        $first = app(OrderCancellationService::class)->cancel($orderId);
        $second = app(OrderCancellationService::class)->cancel($orderId);

        self::assertTrue($first);
        self::assertFalse($second, 'Replay should return false (already cancelled)');

        $wallet = $this->table('wallets')->where('user_id', 22)->first();
        self::assertSame($grandTotal, (float) $wallet->amount, 'Wallet credited exactly once');

        $txCount = $this->table('wallet_transactions')->where('source', 'order_cancel_refund:'.$orderId)->count();
        self::assertSame(1, $txCount, 'Only one refund transaction created');

        $stockQty = (int) $this->table('product_stocks')->where('id', 401)->value('qty');
        self::assertSame(5, $stockQty, 'Stock restored exactly once');
    }

    public function test_non_wallet_paid_order_cancel_does_not_credit_wallet(): void
    {
        $this->table('orders')->where('id', 102)->update(['payment_type' => 'cash_on_delivery', 'payment_status' => 'paid']);

        $result = app(OrderCancellationService::class)->cancel(102);

        self::assertTrue($result);
        self::assertSame('cancelled', $this->table('orders')->where('id', 102)->value('delivery_status'));

        $wallet = $this->table('wallets')->where('user_id', 22)->first();
        self::assertNull($wallet, 'No wallet created for non-wallet payment');

        $txCount = $this->table('wallet_transactions')->count();
        self::assertSame(0, $txCount, 'No wallet transaction created');
    }

    public function test_unpaid_order_cancel_does_not_credit_wallet(): void
    {
        $this->table('orders')->where('id', 103)->update(['payment_type' => 'wallet', 'payment_status' => 'unpaid']);

        $result = app(OrderCancellationService::class)->cancel(103);

        self::assertTrue($result);
        self::assertSame('cancelled', $this->table('orders')->where('id', 103)->value('delivery_status'));

        $txCount = $this->table('wallet_transactions')->where('source', 'order_cancel_refund:103')->count();
        self::assertSame(0, $txCount, 'No refund for unpaid order');
    }

    public function test_cancel_restores_stock_and_commercial_pool_exactly_once(): void
    {
        $result = app(OrderCancellationService::class)->cancel(101);

        self::assertTrue($result);

        self::assertSame(5, (int) $this->table('product_stocks')->where('id', 401)->value('qty'), 'Variant stock restored');
        self::assertSame(7, (int) $this->table('product_stocks')->where('id', 402)->value('qty'), 'Other variant unchanged');
        self::assertSame(5, (int) $this->table('product_seller_map')->where('id', 501)->value('commercial_stock'), 'Seller pool restored');
        self::assertSame(0, (int) $this->table('products')->where('id', 301)->value('num_of_sale'), 'Sale count decremented');
    }

    private function schema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name')->default('');
            $table->string('email')->nullable();
            $table->string('user_type')->default('customer');
            $table->boolean('banned')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('name', 200);
            $table->boolean('digital')->default(false);
            $table->integer('num_of_sale')->default(0);
            $table->timestamps();
        });
        Schema::create('product_stocks', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->string('variant')->default('');
            $table->unsignedInteger('qty');
            $table->timestamps();
        });
        Schema::create('product_seller_map', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedInteger('commercial_stock')->nullable();
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('seller_id')->default(0);
            $table->string('code')->default('');
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->string('payment_type');
            $table->string('payment_status');
            $table->string('delivery_status');
            $table->string('delivery_viewed')->default('0');
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('seller_id')->default(0);
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('seller_map_id')->nullable();
            $table->boolean('commercial_stock_consumed')->default(false);
            $table->string('variation')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('price', 14, 2);
            $table->decimal('tax', 14, 2);
            $table->string('delivery_status');
            $table->timestamps();
        });
        Schema::create('wallets', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('payment_method')->nullable();
            $table->string('payment_details')->nullable();
            $table->string('source')->nullable();
            $table->string('description')->nullable();
            $table->unsignedBigInteger('wallet_id')->nullable();
            $table->boolean('offline_payment')->default(0);
            $table->boolean('approval')->default(1);
            $table->timestamps();
        });
        Schema::create('wallet_transactions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('wallet_id')->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('type')->default('credit');
            $table->string('source')->nullable();
            $table->unsignedBigInteger('source_user_id')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->timestamps();
        });
    }

    private function seed(): void
    {
        $now = now();

        $this->table('users')->insert([
            ['id' => 22, 'name' => 'Wallet Customer', 'email' => 'wallet@example.test', 'user_type' => 'customer', 'banned' => false, 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->table('products')->insert([
            ['id' => 301, 'user_id' => 11, 'name' => 'Test Product', 'digital' => false, 'num_of_sale' => 2, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $this->table('product_stocks')->insert([
            ['id' => 401, 'product_id' => 301, 'variant' => 'blue', 'qty' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 402, 'product_id' => 301, 'variant' => 'green', 'qty' => 7, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $this->table('product_seller_map')->insert([
            ['id' => 501, 'product_id' => 301, 'seller_id' => 11, 'commercial_stock' => 3, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->table('orders')->insert([
            ['id' => 101, 'user_id' => 22, 'seller_id' => 11, 'code' => 'WALLET-101', 'grand_total' => 250.00, 'payment_type' => 'wallet', 'payment_status' => 'paid', 'delivery_status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 102, 'user_id' => 22, 'seller_id' => 11, 'code' => 'COD-102', 'grand_total' => 100.00, 'payment_type' => 'cash_on_delivery', 'payment_status' => 'paid', 'delivery_status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 103, 'user_id' => 22, 'seller_id' => 11, 'code' => 'UNPAID-103', 'grand_total' => 75.00, 'payment_type' => 'wallet', 'payment_status' => 'unpaid', 'delivery_status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
        ]);
        foreach ([101, 102, 103] as $orderId) {
            $this->table('order_details')->insert([
                'order_id' => $orderId,
                'seller_id' => 11,
                'product_id' => 301,
                'seller_map_id' => 501,
                'commercial_stock_consumed' => true,
                'variation' => 'blue',
                'quantity' => 2,
                'price' => 100.00,
                'tax' => 10.00,
                'delivery_status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }
}
