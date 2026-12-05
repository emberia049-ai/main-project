<?php

namespace Tests\Isolated;

use App\Http\Controllers\BusinessSettingsController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SellerController;
use App\Models\BusinessSetting;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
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
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory as ValidationFactory;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory as ViewFactory;
use Illuminate\View\FileViewFinder;
use PHPUnit\Framework\TestCase;

class AdminOperationsTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private Request $request;
    private ViewFactory $views;
    private object $console;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->app->instance('encrypter', new Encrypter(str_repeat('a', 32), 'aes-256-cbc'));

        Cache::swap(new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()));
        Cache::put('business_settings', collect([
            (object) ['type' => 'decimal_separator', 'value' => 1],
            (object) ['type' => 'no_of_decimals', 'value' => 2],
            (object) ['type' => 'symbol_format', 'value' => 1],
        ]));
        Cache::put('system_default_currency', (object) ['code' => 'USD', 'symbol' => '$', 'exchange_rate' => 1]);

        $this->console = new class {
            public array $commands = [];
            public function call($command): int { $this->commands[] = $command; return 0; }
        };
        Artisan::swap($this->console);

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance(\Illuminate\Contracts\Validation\Factory::class, new ValidationFactory($translator, $this->app));
        $this->app->instance('validator', $this->app->make(\Illuminate\Contracts\Validation\Factory::class));
        Request::macro('validate', function (array $rules) {
            return app(\Illuminate\Contracts\Validation\Factory::class)->make($this->all(), $rules)->validate();
        });

        $session = new Store('admin-ops-fixture', new ArraySessionHandler(120));
        $this->app->instance('session', $session);
        $this->app->instance('flash', new \Laracasts\Flash\FlashNotifier(new \Laracasts\Flash\LaravelSessionStore($session)));

        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = compact('view', 'data');
                return new class($view, $data) implements \Illuminate\Contracts\View\View {
                    public function __construct(public string $viewName, public array $viewData) {}
                    public function render(): string { return 'mock-view-content'; }
                    public function name(): string { return $this->viewName; }
                    public function with($key, $value = null) { return $this; }
                    public function getData(): array { return $this->viewData; }
                    public function getStatusCode(): int { return 200; }
                };
            }
        };
        $this->app->instance('view', $this->views);

        $schema = $this->db->getConnection()->getSchemaBuilder();

        $schema->create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->default('Admin Staff');
            $t->string('email')->nullable();
            $t->timestamp('email_verified_at')->nullable();
            $t->string('user_type')->default('admin');
            $t->string('seller_type')->nullable();
            $t->decimal('balance', 19, 2)->default(0.00);
            $t->boolean('banned')->default(0);
            $t->timestamps();
        });

        $schema->create('shops', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('name');
            $t->string('slug')->nullable();
            $t->integer('verification_status')->default(0);
            $t->timestamps();
        });

        $schema->create('business_settings', function (Blueprint $t) {
            $t->increments('id');
            $t->string('type');
            $t->longText('value')->nullable();
            $t->string('lang')->nullable();
            $t->timestamps();
        });

        $schema->create('translations', function (Blueprint $t) {
            $t->increments('id');
            $t->string('lang');
            $t->string('lang_key');
            $t->text('lang_value');
            $t->timestamps();
        });

        $this->actor(1, 'admin');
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

    public function testAdminCustomerListingReturnsCustomerCollection(): void
    {
        $this->db->getConnection()->table('users')->insert([
            ['id' => 10, 'name' => 'Alice Customer', 'email' => 'alice@test.test', 'user_type' => 'customer', 'banned' => 0, 'created_at' => now()],
            ['id' => 20, 'name' => 'Bob Customer', 'email' => 'bob@test.test', 'user_type' => 'customer', 'banned' => 0, 'created_at' => now()],
            ['id' => 30, 'name' => 'Charlie Seller', 'email' => 'charlie@test.test', 'user_type' => 'seller', 'banned' => 0, 'created_at' => now()],
        ]);

        $controller = new CustomerController();
        $response = $controller->index(new Request());

        self::assertCount(1, $this->views->calls);
        self::assertSame('backend.customer.customers.index', $this->views->calls[0]['view']);

        $viewData = $this->views->calls[0]['data'];
        self::assertArrayHasKey('users', $viewData);
        self::assertCount(2, $viewData['users']);
    }

    public function testAdminCustomerBanTogglesCustomerBannedStatus(): void
    {
        $this->db->getConnection()->table('users')->insert([
            'id' => 77,
            'name' => 'Bad Actor',
            'email' => 'bad@test.test',
            'user_type' => 'customer',
            'banned' => 0,
            'created_at' => now(),
        ]);

        $controller = new CustomerController();
        $controller->ban(encrypt(77));

        $user = $this->db->getConnection()->table('users')->where('id', 77)->first();
        self::assertSame(1, (int) $user->banned);
    }

    public function testAdminSellerListingReturnsSellerCollection(): void
    {
        $this->db->getConnection()->table('users')->insert([
            ['id' => 55, 'name' => 'Mega Seller', 'email' => 'seller@test.test', 'user_type' => 'seller', 'banned' => 0, 'created_at' => now()],
        ]);

        $this->db->getConnection()->table('shops')->insert([
            ['id' => 1, 'user_id' => 55, 'name' => 'Mega Store', 'slug' => 'mega-store', 'verification_status' => 1],
        ]);

        $controller = new SellerController();
        $controller->index(new Request());

        self::assertCount(1, $this->views->calls);
        self::assertSame('backend.sellers.index', $this->views->calls[0]['view']);
    }

    public function testAdminBusinessSettingsUpdateModifiesConfiguration(): void
    {
        $this->db->getConnection()->table('business_settings')->insert([
            'id' => 1,
            'type' => 'symbol_format',
            'value' => 'USD',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request = new Request([
            'types' => ['symbol_format'],
            'symbol_format' => '2',
        ]);
        $request->setUserResolver(fn () => new class {
            public function can(string $permission): bool { return $permission === 'currency_setup'; }
        });
        app()->instance('request', $request);

        $controller = new BusinessSettingsController();
        $controller->update($request);

        $row = $this->db->getConnection()->table('business_settings')->where('type', 'symbol_format')->first();
        self::assertSame('2', $row->value);
    }

    public function testSellerVerificationFormRequiresPermissionAndPersistsValidatedFields(): void
    {
        $request = new Request();
        $request->setUserResolver(fn () => null);
        app()->instance('request', $request);
        try {
            (new BusinessSettingsController())->seller_verification_form_update($request);
            self::fail('Anonymous actor should not update seller verification fields.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        }

        $this->actor(1, 'admin');
        $this->db->getConnection()->table('business_settings')->insert([
            'id' => 1,
            'type' => 'verification_form',
            'value' => '[]',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $request = new Request([
            'type' => ['text', 'select'],
            'label' => ['Business name', 'Business type'],
            'option' => ['choice1'],
            'options_choice1' => ['Retail', 'Wholesale'],
        ]);
        $request->setUserResolver(fn () => new class {
            public function can(string $permission): bool { return $permission === 'seller_verification_form_configuration'; }
        });
        app()->instance('request', $request);

        (new BusinessSettingsController())->seller_verification_form_update($request);

        $saved = json_decode($this->db->getConnection()->table('business_settings')->where('type', 'verification_form')->value('value'), true);
        self::assertSame([
            ['type' => 'text', 'label' => 'Business name'],
            ['type' => 'select', 'label' => 'Business type', 'options' => '["Retail","Wholesale"]'],
        ], $saved);
    }

    public function testSellerVerificationFormRejectsUnmatchedOptions(): void
    {
        $request = new Request(['type' => ['select'], 'label' => ['Business type'], 'option' => ['missing']]);
        $request->setUserResolver(fn () => new class {
            public function can(string $permission): bool { return true; }
        });
        app()->instance('request', $request);

        try {
            (new BusinessSettingsController())->seller_verification_form_update($request);
            self::fail('Missing choice options should be rejected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            self::assertSame('Choice fields need between 1 and 50 options.', $exception->validator->errors()->first('options'));
        }
        self::assertSame(0, $this->db->getConnection()->table('business_settings')->count());
    }

    private function actor(?int $id, string $userType = 'admin'): void
    {
        $user = null;
        if ($id !== null) {
            $user = new User();
            $user->setRawAttributes([
                'id' => $id,
                'name' => 'Admin ' . $id,
                'email' => "admin{$id}@example.test",
                'user_type' => $userType,
                'banned' => 0,
            ]);
            $user->exists = true;
        }

        $this->request = Request::create('/admin', 'GET');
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
        $this->app->instance('validator', $this->app->make(\Illuminate\Contracts\Validation\Factory::class));

        $routes = new RouteCollection();
        foreach ([
            'admin.dashboard' => ['GET', 'admin'],
            'customers.index' => ['GET', 'admin/customers'],
            'sellers.index' => ['GET', 'admin/sellers'],
            'business_settings.general_setting' => ['GET', 'admin/general-settings'],
            'dashboard' => ['GET', 'dashboard'],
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

