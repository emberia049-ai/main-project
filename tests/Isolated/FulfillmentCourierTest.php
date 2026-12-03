<?php

namespace Tests\Isolated;

use App\Http\Controllers\OrderController;
use App\Http\Controllers\Api\V2\DeliveryBoyController as ApiDeliveryBoyController;
use App\Models\User;
use App\Services\DeliveryEarning;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

if (!class_exists('Auth', false)) {
    class_alias(\Illuminate\Support\Facades\Auth::class, 'Auth');
}

class FulfillmentCourierTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private OrderController $controller;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['commerce' => ['earning_admin_user_id' => 1]]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $responseFactory = \Mockery::mock(\Illuminate\Contracts\Routing\ResponseFactory::class);
        $responseFactory->shouldReceive('json')->andReturnUsing(
            fn (array $data, int $status = 200) => new JsonResponse($data, $status)
        );
        $this->app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class, $responseFactory);
        Cache::swap(new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()));

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new \Illuminate\Events\Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        Model::setConnectionResolver($this->db->getDatabaseManager());

        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('user_type');
            $t->timestamps();
        });
        $schema->create('orders', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->integer('seller_id');
            $t->integer('assign_delivery_boy')->nullable();
            $t->string('payment_status');
            $t->string('payment_type')->nullable();
            $t->string('delivery_status');
            $t->string('delivery_viewed')->nullable();
            $t->timestamp('delivered_date')->nullable();
            $t->timestamp('delivery_history_date')->nullable();
            $t->string('cancel_request')->default('0');
            $t->string('code')->nullable();
            $t->decimal('grand_total', 20, 2)->nullable();
            $t->integer('commission_calculated')->default(0);
            $t->timestamps();
        });
        $schema->create('order_details', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('order_id');
            $t->integer('seller_id');
            $t->integer('source_seller_id')->nullable();
            $t->integer('quantity')->default(1);
            $t->decimal('price', 20, 2)->default(0);
            $t->string('payment_status');
            $t->string('delivery_status');
            $t->string('seller_profit_amount')->nullable();
            $t->string('source_seller_profit_amount')->nullable();
            $t->string('admin_profit_amount')->nullable();
            $t->string('product_referral_code')->nullable();
            $t->timestamps();
        });
        $schema->create('wallets', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->decimal('amount', 20, 2);
            $t->boolean('offline_payment')->default(0);
            $t->boolean('approval')->default(1);
            $t->timestamps();
        });
        $schema->create('wallet_transactions', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('wallet_id');
            $t->integer('user_id');
            $t->integer('order_id')->nullable();
            $t->decimal('amount', 20, 2);
            $t->string('type');
            $t->string('source');
            $t->integer('source_user_id')->nullable();
            $t->string('description');
            $t->timestamps();
        });
        $schema->create('addons', function (Blueprint $t) {
            $t->increments('id');
            $t->string('unique_identifier');
            $t->boolean('activated')->default(0);
        });
        $schema->create('email_templates', function (Blueprint $t) {
            $t->increments('id');
            $t->string('identifier')->nullable();
            $t->boolean('status')->default(0);
        });
        $schema->create('notification_types', function (Blueprint $t) {
            $t->increments('id');
            $t->string('type')->nullable();
            $t->boolean('status')->default(0);
        });
        $schema->create('business_settings', function (Blueprint $t) {
            $t->increments('id');
            $t->string('type')->nullable();
            $t->text('value')->nullable();
        });
        $schema->create('translations', function (Blueprint $t) {
            $t->increments('id');
            $t->string('lang')->nullable();
            $t->string('lang_key')->nullable();
            $t->text('lang_value')->nullable();
            $t->timestamps();
        });
        $schema->create('delivery_histories', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('order_id');
            $t->integer('delivery_boy_id');
            $t->string('delivery_status');
            $t->string('payment_type')->nullable();
            $t->decimal('earning', 20, 2)->nullable();
            $t->decimal('collection', 20, 2)->nullable();
            $t->timestamps();
        });
        $schema->create('courier_cod_collections', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('order_id');
            $t->integer('delivery_boy_id');
            $t->decimal('amount', 19, 2);
            $t->string('reference', 160)->unique();
            $t->timestamps();
        });
        $schema->create('delivery_boys', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id')->unique();
            $t->decimal('total_earning', 20, 2)->default(0);
            $t->decimal('total_collection', 20, 2)->default(0);
            $t->timestamps();
        });
        (require dirname(__DIR__, 2).'/database/migrations/2026_10_27_110000_create_delivery_earning_operations.php')->up();

        $stamp = now();
        $this->table('users')->insert([
            ['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com', 'user_type' => 'admin', 'created_at' => $stamp, 'updated_at' => $stamp],
            ['id' => 2, 'name' => 'Seller', 'email' => 'seller@example.com', 'user_type' => 'seller', 'created_at' => $stamp, 'updated_at' => $stamp],
            ['id' => 3, 'name' => 'Customer', 'email' => 'customer@example.com', 'user_type' => 'customer', 'created_at' => $stamp, 'updated_at' => $stamp],
            ['id' => 4, 'name' => 'Courier', 'email' => 'courier@example.com', 'user_type' => 'delivery_boy', 'created_at' => $stamp, 'updated_at' => $stamp],
            ['id' => 5, 'name' => 'Other', 'email' => 'other@example.com', 'user_type' => 'delivery_boy', 'created_at' => $stamp, 'updated_at' => $stamp],
            ['id' => 6, 'name' => 'Other Seller', 'email' => 'seller2@example.com', 'user_type' => 'seller', 'created_at' => $stamp, 'updated_at' => $stamp],
        ]);
        $this->controller = new OrderController();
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
    }

    public function testAssignedCourierMovesPickedUpToOnTheWay(): void
    {
        $this->order(10, 'picked_up', 'unpaid', 4);
        $this->act(4);

        $result = $this->controller->update_delivery_status($this->request(10, 'on_the_way'), new DeliveryEarning());

        self::assertSame(1, $result);
        self::assertSame('on_the_way', $this->table('orders')->where('id', 10)->value('delivery_status'));
        self::assertSame('on_the_way', $this->table('order_details')->where('order_id', 10)->value('delivery_status'));
        self::assertSame(0, $this->table('delivery_earning_operations')->where('order_id', 10)->count());
    }

    public function testUnassignedCourierIsRejected(): void
    {
        $this->order(11, 'picked_up', 'unpaid', 4);
        $this->act(5);

        try {
            $this->controller->update_delivery_status($this->request(11, 'on_the_way'), new DeliveryEarning());
            self::fail('Unassigned courier was accepted.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->getStatusCode());
        }
        self::assertSame('picked_up', $this->table('orders')->where('id', 11)->value('delivery_status'));
    }

    public function testCourierJumpToDeliveredIsRejected(): void
    {
        $this->order(12, 'picked_up', 'paid', 4);
        $this->act(4);

        try {
            $this->controller->update_delivery_status($this->request(12, 'delivered'), new DeliveryEarning());
            self::fail('Courier jump to delivered was accepted.');
        } catch (HttpException $e) {
            self::assertSame(422, $e->getStatusCode());
        }
        self::assertSame('picked_up', $this->table('orders')->where('id', 12)->value('delivery_status'));
        self::assertSame(0, $this->table('delivery_earning_operations')->where('order_id', 12)->count());
    }

    public function testCourierDeliveredCreatesEarningOnce(): void
    {
        $this->order(13, 'on_the_way', 'paid', 4);
        $this->act(4);
        $earning = new DeliveryEarning();

        self::assertSame(1, $this->controller->update_delivery_status($this->request(13, 'delivered'), $earning));
        self::assertSame(1, $this->controller->update_delivery_status($this->request(13, 'delivered'), $earning));
        self::assertSame('delivered', $this->table('orders')->where('id', 13)->value('delivery_status'));
        self::assertSame(1, $this->table('delivery_earning_operations')->where('order_id', 13)->count());
        self::assertSame(1, $this->table('wallet_transactions')->where('order_id', 13)->count());
    }

    public function testApiCourierCannotReadAnotherCouriersDashboard(): void
    {
        $this->act(4);
        try {
            (new ApiDeliveryBoyController())->dashboard_summary(5);
            self::fail('Courier read another courier dashboard.');
        } catch (HttpException $e) {
            self::assertSame(404, $e->getStatusCode());
        }
    }

    public function testApiCourierCannotCancelRequestOnUnassignedOrder(): void
    {
        $this->order(20, 'pending', 'unpaid', 5);
        $this->act(4);
        try {
            (new ApiDeliveryBoyController())->cancel_request(20);
            self::fail('Courier changed an unassigned order.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            self::assertSame('pending', $this->table('orders')->where('id', 20)->value('delivery_status'));
            self::assertSame('0', (string) $this->table('orders')->where('id', 20)->value('cancel_request'));
        }
    }

    public function testApiCourierTransitionIsAssignmentScopedAndCannotSkipStates(): void
    {
        $this->order(21, 'picked_up', 'unpaid', 4);
        $this->act(5);
        try {
            (new ApiDeliveryBoyController())->change_delivery_status(Request::create('/api/v2/delivery-boy/change-delivery-status', 'POST', [
                'order_id' => 21, 'status' => 'on_the_way', 'delivery_boy_id' => 4,
            ]));
            self::fail('Unassigned courier updated order state.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            self::assertSame('picked_up', $this->table('orders')->where('id', 21)->value('delivery_status'));
        }

        $this->act(4);
        try {
            (new ApiDeliveryBoyController())->change_delivery_status(Request::create('/api/v2/delivery-boy/change-delivery-status', 'POST', [
                'order_id' => 21, 'status' => 'delivered', 'delivery_boy_id' => 4,
            ]));
            self::fail('Courier skipped the on-the-way state.');
        } catch (HttpException $e) {
            self::assertSame(422, $e->getStatusCode());
        }
    }

    public function testApiCourierCodCollectionDoesNotMarkOrderPaid(): void
    {
        $this->order(22, 'on_the_way', 'unpaid', 4);
        $this->table('orders')->where('id', 22)->update(['payment_type' => 'cash_on_delivery', 'grand_total' => '50.00']);
        $this->act(4);

        (new ApiDeliveryBoyController())->change_delivery_status(Request::create('/api/v2/delivery-boy/change-delivery-status', 'POST', [
            'order_id' => 22, 'status' => 'delivered', 'delivery_boy_id' => 5,
        ]));

        self::assertSame('delivered', $this->table('orders')->where('id', 22)->value('delivery_status'));
        self::assertSame('unpaid', $this->table('orders')->where('id', 22)->value('payment_status'));
        self::assertSame(1, $this->table('courier_cod_collections')->where('order_id', 22)->count());
        self::assertSame(4, (int) $this->table('delivery_histories')->where('order_id', 22)->value('delivery_boy_id'));
    }

    public function testApiCourierDeliveryPreservesCommissionHistoryWithoutCreditingOrderPayment(): void
    {
        $this->order(25, 'on_the_way', 'unpaid', 4);
        $stamp = now();
        $this->table('delivery_boys')->insert(['user_id' => 4, 'total_earning' => '0.00', 'total_collection' => '0.00', 'created_at' => $stamp, 'updated_at' => $stamp]);
        $this->table('business_settings')->insert([
            ['type' => 'delivery_boy_payment_type', 'value' => 'commission'],
            ['type' => 'delivery_boy_commission', 'value' => '15.00'],
        ]);
        $this->act(4);

        (new ApiDeliveryBoyController())->change_delivery_status(Request::create('/api/v2/delivery-boy/change-delivery-status', 'POST', [
            'order_id' => 25, 'status' => 'delivered', 'delivery_boy_id' => 5,
        ]));

        self::assertSame('15.00', number_format((float) $this->table('delivery_histories')->where('order_id', 25)->value('earning'), 2, '.', ''));
        self::assertSame('15.00', number_format((float) $this->table('delivery_boys')->where('user_id', 4)->value('total_earning'), 2, '.', ''));
        self::assertSame('unpaid', $this->table('orders')->where('id', 25)->value('payment_status'));
    }

    public function testApiSellerCannotMarkAnotherSellersOrderPaid(): void
    {
        $this->order(23, 'pending', 'unpaid', 4);
        $request = Request::create('/api/v2/seller/orders/payment-status', 'POST', ['order_id' => 23, 'status' => 'paid']);
        $request->setUserResolver(fn () => User::query()->find(6));

        try {
            (new \App\Services\OrderService())->handle_payment_status($request);
            self::fail('Seller changed another seller order.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            self::assertSame('unpaid', $this->table('orders')->where('id', 23)->value('payment_status'));
        }
    }

    public function testApiSellerCannotConfirmGatewayPaymentFromSellerEndpoint(): void
    {
        $this->order(24, 'pending', 'unpaid', 4);
        $this->table('orders')->where('id', 24)->update(['payment_type' => 'stripe']);
        $request = Request::create('/api/v2/seller/orders/payment-status', 'POST', ['order_id' => 24, 'status' => 'paid']);
        $request->setUserResolver(fn () => User::query()->find(2));

        try {
            (new \App\Services\OrderService())->handle_payment_status($request);
            self::fail('Seller endpoint accepted gateway payment as paid.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->getStatusCode());
        }
        self::assertSame('unpaid', $this->table('orders')->where('id', 24)->value('payment_status'));
    }

    private function act(int $userId): void
    {
        $user = User::query()->find($userId);
        $guard = new class($user) {
            public function __construct(private ?User $u) {}
            public function user(): ?User { return $this->u; }
            public function id(): ?int { return $this->u?->id; }
            public function check(): bool { return $this->u !== null; }
        };
        $auth = new class($guard) {
            public function __construct(private $guard) {}
            public function guard($name = null) { return $this->guard; }
            public function user() { return $this->guard->user(); }
            public function id() { return $this->guard->id(); }
            public function check() { return $this->guard->check(); }
        };
        $this->app->instance('auth', $auth);
    }

    private function request(int $orderId, string $status): Request
    {
        return Request::create('/orders/update_delivery_status', 'POST', [
            'order_id' => $orderId,
            'status' => $status,
        ]);
    }

    private function order(int $id, string $status, string $payment, int $courierId): void
    {
        $stamp = now();
        $this->table('orders')->insert([
            'id' => $id,
            'user_id' => 3,
            'seller_id' => 2,
            'assign_delivery_boy' => $courierId,
            'payment_status' => $payment,
            'payment_type' => 'cash_on_delivery',
            'delivery_status' => $status,
            'code' => 'ORD-'.$id,
            'grand_total' => 10,
            'commission_calculated' => 0,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $this->table('order_details')->insert([
            'order_id' => $id,
            'seller_id' => 2,
            'quantity' => 1,
            'price' => 10,
            'payment_status' => $payment,
            'delivery_status' => $status,
            'seller_profit_amount' => '10.00',
            'source_seller_profit_amount' => '0.00',
            'admin_profit_amount' => '0.00',
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }
}
