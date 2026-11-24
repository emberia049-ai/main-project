<?php

namespace Tests\Isolated;

use App\Http\Controllers\OrderController;
use App\Models\User;
use App\Services\DeliveryEarning;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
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
        (require dirname(__DIR__, 2).'/database/migrations/2026_10_27_110000_create_delivery_earning_operations.php')->up();

        $stamp = now();
        $this->table('users')->insert([
            ['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com', 'user_type' => 'admin', 'created_at' => $stamp, 'updated_at' => $stamp],
            ['id' => 2, 'name' => 'Seller', 'email' => 'seller@example.com', 'user_type' => 'seller', 'created_at' => $stamp, 'updated_at' => $stamp],
            ['id' => 3, 'name' => 'Customer', 'email' => 'customer@example.com', 'user_type' => 'customer', 'created_at' => $stamp, 'updated_at' => $stamp],
            ['id' => 4, 'name' => 'Courier', 'email' => 'courier@example.com', 'user_type' => 'delivery_boy', 'created_at' => $stamp, 'updated_at' => $stamp],
            ['id' => 5, 'name' => 'Other', 'email' => 'other@example.com', 'user_type' => 'delivery_boy', 'created_at' => $stamp, 'updated_at' => $stamp],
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
