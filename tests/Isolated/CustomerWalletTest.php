<?php

namespace Tests\Isolated;

use App\Http\Controllers\WalletController;
use App\Models\CustomerWalletDepositRequest;
use App\Models\TransferPaymentMethod;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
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

class CustomerWalletTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private Request $request;
    private ViewFactory $views;
    private WalletController $controller;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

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

        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = compact('view', 'data');
                return new class implements \Illuminate\Contracts\View\View {
                    public function render(): string { return 'wallet-view'; }
                    public function name(): string { return 'mock'; }
                    public function with($key, $value = null) { return $this; }
                    public function getData(): array { return []; }
                    public function getStatusCode(): int { return 200; }
                };
            }
        };
        $this->app->instance('view', $this->views);
        $session = new Store('wallet-fixture', new ArraySessionHandler(120));
        $this->app->instance('session', $session);

        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('addons', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('unique_identifier');
            $t->string('version')->nullable();
            $t->boolean('activated')->default(0);
            $t->string('image')->nullable();
            $t->timestamps();
        });

        $schema->create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->default('Buyer');
            $t->string('user_type')->default('customer');
            $t->decimal('balance', 19, 2)->default(0.00);
            $t->boolean('banned')->default(0);
        });

        $schema->create('wallets', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->decimal('amount', 19, 2);
            $t->string('payment_method')->nullable();
            $t->text('payment_details')->nullable();
            $t->boolean('approval')->default(0);
            $t->boolean('offline_payment')->default(0);
            $t->string('reciept')->nullable();
            $t->timestamps();
        });

        $schema->create('wallet_transactions', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('wallet_id')->nullable();
            $t->integer('user_id');
            $t->integer('order_id')->nullable();
            $t->decimal('amount', 19, 2);
            $t->string('type');
            $t->string('source');
            $t->integer('source_user_id')->nullable();
            $t->string('description')->nullable();
            $t->timestamps();
        });

        $schema->create('customer_wallet_deposit_requests', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->decimal('amount', 19, 2);
            $t->string('status')->default('pending');
            $t->string('payment_method')->nullable();
            $t->string('payment_receipt')->nullable();
            $t->timestamps();
        });

        $schema->create('transfer_payment_methods', function (Blueprint $t) {
            $t->increments('id');
            $t->boolean('status')->default(1);
            $t->string('type')->nullable();
            $t->string('slug');
            $t->string('title');
            $t->string('account_title')->nullable();
            $t->string('account_no')->nullable();
            $t->string('iban')->nullable();
            $t->string('image')->nullable();
            $t->timestamps();
        });

        $schema->create('translations', function (Blueprint $t) {
            $t->increments('id');
            $t->string('lang');
            $t->string('lang_key');
            $t->text('lang_value');
            $t->timestamps();
        });

        $this->controller = new WalletController();
        $this->actor(11, 'customer', 250.75);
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

    public function testCustomerWalletIndexReturnsInertiaResponseWithTransactionsAndBalance(): void
    {
        $this->actor(11, 'customer', 150.00);

        // Seed wallet transactions for user 11 and user 22
        $this->db->getConnection()->table('wallet_transactions')->insert([
            ['id' => 1, 'user_id' => 11, 'amount' => 50.00, 'type' => 'credit', 'source' => 'manual_deposit', 'description' => 'Deposit bonus', 'created_at' => now()->subDay()],
            ['id' => 2, 'user_id' => 11, 'amount' => 20.00, 'type' => 'debit', 'source' => 'order_payment', 'description' => 'Order checkout', 'created_at' => now()],
            ['id' => 3, 'user_id' => 22, 'amount' => 999.00, 'type' => 'credit', 'source' => 'secret_deposit', 'description' => 'Foreign user transaction', 'created_at' => now()],
        ]);

        $this->db->getConnection()->table('transfer_payment_methods')->insert([
            ['id' => 1, 'status' => 1, 'slug' => 'bank-transfer', 'title' => 'Bank Wire', 'account_title' => 'Bighouz LLC', 'account_no' => '123456', 'iban' => 'PK00TEST'],
            ['id' => 2, 'status' => 0, 'slug' => 'disabled-method', 'title' => 'Disabled Bank', 'account_title' => '', 'account_no' => '', 'iban' => ''],
        ]);

        $response = $this->controller->index();
        self::assertInstanceOf(InertiaResponse::class, $response);

        $ref = new \ReflectionProperty($response, 'component');
        self::assertSame('Customer/Wallet/Index', $ref->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertSame(150.00, $props['rawBalance']);
        self::assertCount(2, $props['transactions']);
        self::assertSame([2, 1], array_column($props['transactions'], 'id'));
        self::assertNotContains(3, array_column($props['transactions'], 'id'));

        // Check active transfer methods
        self::assertCount(1, $props['transferPaymentMethods']);
        self::assertSame('bank-transfer', $props['transferPaymentMethods'][0]['slug']);

        // Check required route contracts
        self::assertArrayHasKey('recharge', $props['routes']);
        self::assertArrayHasKey('depositStore', $props['routes']);
        self::assertArrayHasKey('depositRequests', $props['routes']);
    }

    public function testCustomerDepositRequestsReturnsInertiaResponseFilteredByOwner(): void
    {
        $this->actor(11, 'customer', 200.00);

        // Seed deposit requests for user 11 and user 22
        $this->db->getConnection()->table('customer_wallet_deposit_requests')->insert([
            ['id' => 101, 'user_id' => 11, 'amount' => 100.00, 'status' => 'approved', 'payment_method' => 'bank-wire', 'payment_receipt' => 'receipts/test1.pdf', 'created_at' => now()->subDays(2)],
            ['id' => 102, 'user_id' => 11, 'amount' => 50.00, 'status' => 'pending', 'payment_method' => 'bank-wire', 'payment_receipt' => 'receipts/test2.jpg', 'created_at' => now()],
            ['id' => 201, 'user_id' => 22, 'amount' => 777.00, 'status' => 'pending', 'payment_method' => 'bank-wire', 'payment_receipt' => 'receipts/foreign.pdf', 'created_at' => now()],
        ]);

        $response = $this->controller->customer_deposit_requests($this->request);
        self::assertInstanceOf(InertiaResponse::class, $response);

        $ref = new \ReflectionProperty($response, 'component');
        self::assertSame('Customer/Wallet/DepositRequests', $ref->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertCount(2, $props['requests']);
        self::assertSame([102, 101], array_column($props['requests'], 'id'));
        self::assertNotContains(201, array_column($props['requests'], 'id'));

        self::assertArrayHasKey('walletIndex', $props['routes']);
        self::assertArrayHasKey('depositStore', $props['routes']);
    }

    private function actor(?int $id, string $role = 'customer', float $balance = 0.00): void
    {
        $user = null;
        if ($id !== null) {
            $user = (new User())->setRawAttributes([
                'id' => $id,
                'name' => 'User ' . $id,
                'user_type' => $role,
                'banned' => false,
            ]);
            $user->exists = true;
            $this->db->getConnection()->table('wallets')->updateOrInsert(
                ['user_id' => $id],
                ['amount' => $balance, 'approval' => 1, 'offline_payment' => 0]
            );
        }

        $this->request = Request::create('/wallet', 'GET');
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
            'wallet.index' => ['GET', 'wallet'],
            'wallet.recharge' => ['POST', 'recharge'],
            'wallet.deposit.store' => ['POST', 'wallet-deposit-request'],
            'customer.deposit-requests' => ['GET', 'deposit-requests'],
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
