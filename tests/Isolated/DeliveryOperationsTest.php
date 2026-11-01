<?php

namespace Tests\Isolated;

use App\Http\Controllers\DeliveryBoyController;
use App\Http\Controllers\HomeController;
use App\Models\DeliveryBoy;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory as ValidationFactory;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory as ViewFactory;
use Illuminate\View\FileViewFinder;
use Inertia\Response as InertiaResponse;
use PHPUnit\Framework\TestCase;

class DeliveryOperationsTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private Request $request;
    private ViewFactory $views;
    private HomeController $homeController;
    private DeliveryBoyController $deliveryController;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->app->instance('encrypter', new Encrypter(str_repeat('d', 32), 'aes-256-cbc'));

        Cache::swap(new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()));
        Cache::put('business_settings', collect([
            (object) ['type' => 'decimal_separator', 'value' => 1],
            (object) ['type' => 'no_of_decimals', 'value' => 2],
            (object) ['type' => 'symbol_format', 'value' => 1],
        ]));
        Cache::put('system_default_currency', (object) ['code' => 'USD', 'symbol' => '$', 'exchange_rate' => 1]);

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance(\Illuminate\Contracts\Validation\Factory::class, new ValidationFactory($translator, $this->app));

        $session = new Store('delivery-fixture', new ArraySessionHandler(120));
        $this->app->instance('session', $session);
        $this->app->instance('flash', new \Laracasts\Flash\FlashNotifier(new \Laracasts\Flash\LaravelSessionStore($session)));

        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = compact('view', 'data');
                return new class implements \Illuminate\Contracts\View\View {
                    public function render(): string { return 'delivery-view'; }
                    public function name(): string { return 'mock'; }
                    public function with($key, $value = null) { return $this; }
                    public function getData(): array { return []; }
                    public function getStatusCode(): int { return 200; }
                };
            }
        };
        $this->app->instance('view', $this->views);

        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->default('Delivery Hero');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('user_type')->default('delivery_boy');
            $t->string('avatar_original')->nullable();
            $t->boolean('banned')->default(0);
            $t->timestamps();
        });

        $schema->create('delivery_boys', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->decimal('total_earning', 19, 2)->default(0.00);
            $t->decimal('total_collection', 19, 2)->default(0.00);
            $t->timestamps();
        });

        $schema->create('orders', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->integer('assign_delivery_boy')->nullable();
            $t->string('code');
            $t->text('shipping_address')->nullable();
            $t->string('payment_type')->default('cash_on_delivery');
            $t->string('payment_status')->default('unpaid');
            $t->string('delivery_status')->default('pending');
            $t->string('delivery_viewed')->nullable();
            $t->timestamp('delivered_date')->nullable();
            $t->string('cancel_request')->default('0');
            $t->decimal('grand_total', 19, 2)->default(0.00);
            $t->timestamps();
        });

        $schema->create('order_details', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('order_id');
            $t->integer('seller_id')->default(1);
            $t->integer('product_id')->default(1);
            $t->string('variation')->nullable();
            $t->decimal('price', 19, 2)->default(0.00);
            $t->integer('quantity')->default(1);
            $t->string('payment_status')->default('unpaid');
            $t->string('delivery_status')->default('pending');
            $t->timestamps();
        });

        $schema->create('products', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
            $t->timestamps();
        });

        $schema->create('delivery_earning_operations', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('order_id');
            $t->integer('beneficiary_user_id');
            $t->integer('source_user_id')->nullable();
            $t->string('role');
            $t->bigInteger('amount_minor');
            $t->string('currency');
            $t->timestamps();
        });

        $schema->create('delivery_histories', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('order_id');
            $t->integer('delivery_boy_id');
            $t->string('delivery_status');
            $t->string('payment_type');
            $t->timestamps();
        });

        $schema->create('translations', function (Blueprint $t) {
            $t->increments('id');
            $t->string('lang');
            $t->string('lang_key');
            $t->text('lang_value');
            $t->timestamps();
        });

        $this->homeController = new HomeController();
        $this->deliveryController = new DeliveryBoyController();
        $this->actor(55, 'delivery_boy');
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

    public function testDeliveryBoyDashboardReturnsInertiaResponse(): void
    {
        // Seed orders for delivery boy 55
        $this->db->getConnection()->table('orders')->insert([
            ['id' => 1, 'user_id' => 1, 'assign_delivery_boy' => 55, 'code' => 'ORD-101', 'delivery_status' => 'pending', 'cancel_request' => '0', 'grand_total' => 45.00, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'user_id' => 1, 'assign_delivery_boy' => 55, 'code' => 'ORD-102', 'delivery_status' => 'delivered', 'cancel_request' => '0', 'grand_total' => 120.00, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'user_id' => 1, 'assign_delivery_boy' => 55, 'code' => 'ORD-103', 'delivery_status' => 'on_the_way', 'cancel_request' => '0', 'grand_total' => 80.00, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->db->getConnection()->table('delivery_boys')->insert([
            'id' => 1,
            'user_id' => 55,
            'total_earning' => 65.50,
            'total_collection' => 245.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->homeController->dashboard();

        self::assertInstanceOf(InertiaResponse::class, $response);
        $payload = $this->inspectInertia($response);
        self::assertSame('Delivery/Dashboard', $payload['component']);
        self::assertSame(55, $payload['props']['user']['id']);
        self::assertSame(1, $payload['props']['stats']['completedDeliveries']);
        self::assertSame(2, $payload['props']['stats']['pendingDeliveries']);
        self::assertSame(1, $payload['props']['stats']['onTheWayDeliveries']);
        self::assertSame(65.50, $payload['props']['stats']['totalEarnings']);
        self::assertCount(2, $payload['props']['assignedDeliveries']);
    }

    public function testDeliveryBoyProfileReturnsInertiaResponse(): void
    {
        $this->db->getConnection()->table('delivery_boys')->insert([
            'id' => 1,
            'user_id' => 55,
            'total_earning' => 150.00,
            'total_collection' => 400.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->homeController->profile(new Request());

        self::assertInstanceOf(InertiaResponse::class, $response);
        $payload = $this->inspectInertia($response);
        self::assertSame('Delivery/Profile', $payload['component']);
        self::assertSame('Delivery Hero', $payload['props']['user']['name']);
        self::assertSame(1, $payload['props']['deliveryBoy']['id']);
    }

    public function testAssignedDeliveriesReturnsInertiaResponse(): void
    {
        $this->db->getConnection()->table('orders')->insert([
            ['id' => 10, 'user_id' => 1, 'assign_delivery_boy' => 55, 'code' => 'ORD-201', 'delivery_status' => 'pending', 'cancel_request' => '0', 'grand_total' => 50.00, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 11, 'user_id' => 1, 'assign_delivery_boy' => 55, 'code' => 'ORD-202', 'delivery_status' => 'confirmed', 'cancel_request' => '0', 'grand_total' => 75.00, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 12, 'user_id' => 1, 'assign_delivery_boy' => 55, 'code' => 'ORD-203', 'delivery_status' => 'delivered', 'cancel_request' => '0', 'grand_total' => 100.00, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $response = $this->deliveryController->assigned_delivery(new Request());

        self::assertInstanceOf(InertiaResponse::class, $response);
        $payload = $this->inspectInertia($response);
        self::assertSame('Delivery/Orders/Index', $payload['component']);
        self::assertSame('assigned', $payload['props']['currentStatus']);
        self::assertCount(2, $payload['props']['orders']);
        self::assertSame(3, $payload['props']['stats']['all']);
        self::assertSame(2, $payload['props']['stats']['assigned']);
        self::assertSame(1, $payload['props']['stats']['completed']);
    }

    public function testCompletedDeliveriesReturnsInertiaResponse(): void
    {
        $this->db->getConnection()->table('orders')->insert([
            ['id' => 20, 'user_id' => 1, 'assign_delivery_boy' => 55, 'code' => 'ORD-301', 'delivery_status' => 'delivered', 'cancel_request' => '0', 'grand_total' => 90.00, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $response = $this->deliveryController->completed_delivery(new Request());

        self::assertInstanceOf(InertiaResponse::class, $response);
        $payload = $this->inspectInertia($response);
        self::assertSame('Delivery/Orders/Index', $payload['component']);
        self::assertSame('completed', $payload['props']['currentStatus']);
        self::assertCount(1, $payload['props']['orders']);
    }

    public function testTotalEarningsReturnsInertiaResponseWithLedger(): void
    {
        $this->db->getConnection()->table('delivery_boys')->insert([
            'id' => 1,
            'user_id' => 55,
            'total_earning' => 25.00,
            'total_collection' => 100.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->db->getConnection()->table('delivery_earning_operations')->insert([
            'id' => 1,
            'order_id' => 101,
            'beneficiary_user_id' => 55,
            'source_user_id' => 1,
            'role' => 'delivery_boy',
            'amount_minor' => 2500,
            'currency' => 'USD',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->deliveryController->total_earning(new Request());

        self::assertInstanceOf(InertiaResponse::class, $response);
        $payload = $this->inspectInertia($response);
        self::assertSame('Delivery/Earnings/Index', $payload['component']);
        self::assertCount(1, $payload['props']['earningsHistory']);
        self::assertSame('ORD-101', $payload['props']['earningsHistory'][0]['order_code']);
    }

    public function testDeliveryOrderDetailReturnsInertiaResponseWithProducts(): void
    {
        $this->db->getConnection()->table('products')->insert([
            'id' => 1,
            'name' => 'Premium Wireless Headphones',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->db->getConnection()->table('orders')->insert([
            'id' => 50,
            'user_id' => 1,
            'assign_delivery_boy' => 55,
            'code' => 'ORD-500',
            'shipping_address' => json_encode(['name' => 'John Doe', 'phone' => '+123456789', 'address' => '42 Wallaby Way']),
            'delivery_status' => 'pending',
            'grand_total' => 150.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->db->getConnection()->table('order_details')->insert([
            'id' => 1,
            'order_id' => 50,
            'seller_id' => 1,
            'product_id' => 1,
            'variation' => 'Black',
            'price' => 75.00,
            'quantity' => 2,
            'payment_status' => 'paid',
            'delivery_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->deliveryController->order_detail(50);

        self::assertInstanceOf(InertiaResponse::class, $response);
        $payload = $this->inspectInertia($response);
        self::assertSame('Delivery/Orders/Show', $payload['component']);
        self::assertSame('ORD-500', $payload['props']['order']['code']);
        self::assertSame('John Doe', $payload['props']['order']['customer_name']);
        self::assertSame('+123456789', $payload['props']['order']['customer_phone']);
        self::assertSame('42 Wallaby Way', $payload['props']['order']['shipping_address']);
        self::assertCount(1, $payload['props']['order']['items']);
        self::assertSame('Premium Wireless Headphones', $payload['props']['order']['items'][0]['product_name']);
    }

    public function testCancelRequestMarksOrder(): void
    {
        $this->db->getConnection()->table('orders')->insert([
            'id' => 60,
            'user_id' => 1,
            'assign_delivery_boy' => 55,
            'code' => 'ORD-600',
            'cancel_request' => '0',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deliveryController->cancel_request(60);

        self::assertSame('1', $this->db->getConnection()->table('orders')->where('id', 60)->value('cancel_request'));
    }

    public function testStoreDeliveryHistoryRecordsEvent(): void
    {
        $order = new Order();
        $order->id = 70;
        $order->assign_delivery_boy = 55;
        $order->delivery_status = 'delivered';
        $order->payment_type = 'cash_on_delivery';

        $this->deliveryController->store_delivery_history($order);

        self::assertSame(1, $this->db->getConnection()->table('delivery_histories')->where('order_id', 70)->count());
        self::assertSame('delivered', $this->db->getConnection()->table('delivery_histories')->where('order_id', 70)->value('delivery_status'));
    }

    private function actor(int $id, string $type): void
    {
        $this->db->getConnection()->table('users')->updateOrInsert(
            ['id' => $id],
            [
                'name' => 'Delivery Hero',
                'email' => "delivery{$id}@example.com",
                'phone' => '+1999888777',
                'user_type' => $type,
                'avatar_original' => null,
                'banned' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $user = User::query()->find($id);
        $this->request = Request::create('/dashboard', 'GET');
        $this->request->setUserResolver(fn () => $user);
        $this->request->setLaravelSession($this->app->make('session'));
        $this->app->instance('request', $this->request);

        $guard = new class($user) {
            public function __construct(private ?User $u) {}
            public function user(): ?User { return $this->u; }
            public function id(): ?int { return $this->u?->id; }
            public function check(): bool { return $this->u !== null; }
        };
        $authManager = new class($guard) {
            public function __construct(private $guard) {}
            public function guard($name = null) { return $this->guard; }
            public function user() { return $this->guard->user(); }
            public function id() { return $this->guard->id(); }
            public function check() { return $this->guard->check(); }
        };
        $this->app->instance('auth', $authManager);

        $routes = new RouteCollection();
        foreach ([
            'dashboard' => ['GET', 'dashboard'],
            'profile' => ['GET', 'profile'],
            'assigned-deliveries' => ['GET', 'assigned-deliveries'],
            'pickup-deliveries' => ['GET', 'pickup-deliveries'],
            'on-the-way-deliveries' => ['GET', 'on-the-way-deliveries'],
            'completed-deliveries' => ['GET', 'completed-deliveries'],
            'cancelled-deliveries' => ['GET', 'cancelled-deliveries'],
            'total-earnings' => ['GET', 'total-earnings'],
            'total-collections' => ['GET', 'total-collections'],
            'delivery-boy.order-detail' => ['GET', 'delivery-boy/order-detail/{id}'],
            'delivery-boy.orders.update_delivery_status' => ['POST', 'orders/update_delivery_status'],
            'user.profile.update' => ['POST', 'user/update-profile'],
            'logout' => ['POST', 'logout'],
        ] as $name => [$verb, $uri]) {
            $routes->add(new Route($verb, $uri, ['as' => $name, 'uses' => fn () => 'unused']));
        }
        $url = new UrlGenerator($routes, $this->request);
        $this->app->instance('url', $url);
        $this->app->instance('routes', $routes);
        $redirect = new Redirector($url);
        $redirect->setSession($this->app->make('session'));
        $this->app->instance('redirect', $redirect);
        $this->app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class, new ResponseFactory($this->views, $redirect));
    }

    private function inspectInertia(InertiaResponse $response): array
    {
        $closure = function () {
            return [
                'component' => $this->component,
                'props' => $this->props,
            ];
        };
        return $closure->call($response);
    }
}

