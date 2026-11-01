<?php

namespace Tests\Isolated;

use App\Http\Controllers\HomeController;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CombinedOrder;
use App\Models\CustomerWalletDepositRequest;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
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

class CustomerDashboardTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private Request $request;
    private ViewFactory $views;
    private HomeController $controller;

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

        $session = new Store('dashboard-fixture', new ArraySessionHandler(120));
        $this->app->instance('session', $session);
        $this->app->instance('flash', new \Laracasts\Flash\FlashNotifier(new \Laracasts\Flash\LaravelSessionStore($session)));

        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = compact('view', 'data');
                return new class implements \Illuminate\Contracts\View\View {
                    public function render(): string { return 'dashboard-view'; }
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
            $t->string('name')->default('Buyer');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('user_type')->default('customer');
            $t->string('avatar_original')->nullable();
            $t->string('address')->nullable();
            $t->string('country')->nullable();
            $t->string('city')->nullable();
            $t->string('postal_code')->nullable();
            $t->boolean('banned')->default(0);
        });

        $schema->create('orders', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('code');
            $t->decimal('grand_total', 19, 2)->default(0.00);
            $t->string('delivery_status')->default('pending');
            $t->string('payment_status')->default('unpaid');
            $t->timestamps();
        });

        $schema->create('combined_orders', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('status')->default('pending');
            $t->decimal('grand_total', 19, 2)->default(0.00);
            $t->timestamps();
        });

        $schema->create('carts', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->integer('product_id')->default(1);
            $t->integer('quantity')->default(1);
            $t->timestamps();
        });

        $schema->create('wallets', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->decimal('amount', 19, 2)->default(0.00);
            $t->timestamps();
        });

        $schema->create('wallet_transactions', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->decimal('amount', 19, 2)->default(0.00);
            $t->string('type')->default('credit');
            $t->string('source')->default('order_checkout');
            $t->timestamps();
        });

        $schema->create('customer_wallet_deposit_requests', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->decimal('amount', 19, 2)->default(0.00);
            $t->string('status')->default('pending');
            $t->timestamps();
        });

        $schema->create('addons', function (Blueprint $t) {
            $t->increments('id');
            $t->string('unique_identifier');
            $t->boolean('activated')->default(0);
            $t->timestamps();
        });

        $schema->create('user_coupons', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->integer('coupon_id')->nullable();
            $t->timestamps();
        });

        $schema->create('addresses', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('address');
            $t->string('country')->nullable();
            $t->string('state')->nullable();
            $t->string('city')->nullable();
            $t->string('postal_code')->nullable();
            $t->string('phone')->nullable();
            $t->string('type')->default('Home');
            $t->boolean('set_default')->default(0);
            $t->timestamps();
        });

        $schema->create('wishlists', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->integer('product_id')->default(1);
            $t->timestamps();
        });

        $schema->create('translations', function (Blueprint $t) {
            $t->increments('id');
            $t->string('lang');
            $t->string('lang_key');
            $t->text('lang_value');
            $t->timestamps();
        });

        $this->controller = new HomeController();
        $this->actor(11, 'customer');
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

    public function testCustomerDashboardReturnsInertiaResponseWithScopedMetrics(): void
    {
        $this->actor(11, 'customer');

        // Seed data for user 11
        $this->db->getConnection()->table('combined_orders')->insert([
            ['id' => 1, 'user_id' => 11, 'status' => 'pending'],
            ['id' => 2, 'user_id' => 11, 'status' => 'delivered'],
            ['id' => 3, 'user_id' => 22, 'status' => 'pending'],
        ]);

        $this->db->getConnection()->table('orders')->insert([
            ['id' => 101, 'user_id' => 11, 'code' => 'ORD-101', 'grand_total' => 45.00, 'delivery_status' => 'pending', 'payment_status' => 'unpaid', 'created_at' => now()],
            ['id' => 102, 'user_id' => 22, 'code' => 'ORD-202', 'grand_total' => 999.00, 'delivery_status' => 'delivered', 'payment_status' => 'paid', 'created_at' => now()],
        ]);

        $this->db->getConnection()->table('carts')->insert([
            ['user_id' => 11, 'product_id' => 1, 'quantity' => 2],
        ]);

        $this->db->getConnection()->table('wallets')->insert([
            ['user_id' => 11, 'amount' => 120.00],
        ]);

        $response = $this->controller->dashboard();
        self::assertInstanceOf(InertiaResponse::class, $response);

        $compRef = new \ReflectionProperty($response, 'component');
        self::assertSame('Customer/Dashboard/Index', $compRef->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertSame('User 11', $props['user']['name']);
        self::assertSame(2, $props['stats']['totalOrders']);
        self::assertSame(1, $props['stats']['pendingOrders']);
        self::assertSame(1, $props['stats']['deliveredOrders']);
        self::assertSame(1, $props['stats']['cartCount']);

        // Recent orders scoped only to user 11
        self::assertCount(1, $props['recentOrders']);
        self::assertSame('ORD-101', $props['recentOrders'][0]['code']);

        self::assertArrayHasKey('orders', $props['routes']);
        self::assertArrayHasKey('wallet', $props['routes']);
        self::assertArrayHasKey('profile', $props['routes']);
    }

    public function testSellerRedirectsToSellerDashboard(): void
    {
        $this->actor(33, 'seller');
        $response = $this->controller->dashboard();
        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame('http://localhost/seller/dashboard', $response->getTargetUrl());
    }

    public function testCustomerProfileReturnsInertiaResponseWithAddresses(): void
    {
        $this->actor(11, 'customer');

        $this->db->getConnection()->table('addresses')->insert([
            ['id' => 1, 'user_id' => 11, 'address' => '123 Main Street', 'city' => 'Metropolis', 'state' => 'NY', 'country' => 'USA', 'postal_code' => '10001', 'phone' => '12345678', 'type' => 'Home', 'set_default' => 1],
            ['id' => 2, 'user_id' => 22, 'address' => '456 Foreign Road', 'city' => 'Otherville', 'state' => 'CA', 'country' => 'USA', 'postal_code' => '90001', 'phone' => '87654321', 'type' => 'Office', 'set_default' => 0],
        ]);

        $response = $this->controller->profile($this->request);
        self::assertInstanceOf(InertiaResponse::class, $response);

        $compRef = new \ReflectionProperty($response, 'component');
        self::assertSame('Customer/Profile/Index', $compRef->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertSame('User 11', $props['user']['name']);
        self::assertCount(1, $props['addresses']);
        self::assertSame('123 Main Street', $props['addresses'][0]['address']);
    }

    public function testSellerRedirectsToSellerProfile(): void
    {
        $this->actor(33, 'seller');
        $response = $this->controller->profile($this->request);
        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame('http://localhost/seller/profile', $response->getTargetUrl());
    }

    private function actor(?int $id, string $role = 'customer'): void
    {
        $user = null;
        if ($id !== null) {
            $user = (new User())->setRawAttributes([
                'id' => $id,
                'name' => 'User ' . $id,
                'email' => 'user' . $id . '@example.com',
                'phone' => '1234567' . $id,
                'user_type' => $role,
                'banned' => false,
            ]);
            $user->exists = true;
        }

        $this->request = Request::create('/dashboard', 'GET');
        $this->request->setUserResolver(fn () => $user);
        $this->request->setLaravelSession($this->app->make('session'));
        $this->app->instance('request', $this->request);

        $guard = new class($user) {
            public function __construct(private ?User $user) {}
            public function user() { return $this->user; }
            public function id() { return $this->user?->id; }
            public function check() { return $this->user !== null; }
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
            'seller.dashboard' => ['GET', 'seller/dashboard'],
            'seller.profile.index' => ['GET', 'seller/profile'],
            'purchase_history.index' => ['GET', 'purchase_history'],
            'purchase_history.details' => ['GET', 'purchase_history/details/{id}'],
            'wallet.index' => ['GET', 'wallet'],
            'wishlists.index' => ['GET', 'wishlists'],
            'support_ticket.index' => ['GET', 'support_ticket'],
            'customer_addresses.index' => ['GET', 'my-addresses'],
            'user.profile.update' => ['POST', 'user/update-profile'],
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
}
