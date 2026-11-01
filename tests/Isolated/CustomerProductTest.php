<?php

namespace Tests\Isolated;

use App\Http\Controllers\CustomerProductController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CustomerProduct;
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
use Symfony\Component\HttpKernel\Exception\HttpException;

class CustomerProductTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private Request $request;
    private ViewFactory $views;
    private CustomerProductController $controller;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->app->instance('encrypter', new Encrypter(str_repeat('e', 32), 'aes-256-cbc'));

        Cache::swap(new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()));
        Cache::put('business_settings', collect([
            (object) ['type' => 'decimal_separator', 'value' => 1],
            (object) ['type' => 'no_of_decimals', 'value' => 2],
            (object) ['type' => 'symbol_format', 'value' => 1],
            (object) ['type' => 'classified_product', 'value' => 1],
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

        $session = new Store('customer-products-fixture', new ArraySessionHandler(120));
        $this->app->instance('session', $session);
        $this->app->instance('flash', new \Laracasts\Flash\FlashNotifier(new \Laracasts\Flash\LaravelSessionStore($session)));

        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = compact('view', 'data');
                return new class implements \Illuminate\Contracts\View\View {
                    public function render(): string { return 'product-view'; }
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
            $t->string('name')->default('Classified Seller');
            $t->string('email')->nullable();
            $t->string('user_type')->default('customer');
            $t->integer('remaining_uploads')->default(5);
            $t->integer('customer_package_id')->nullable();
            $t->boolean('banned')->default(0);
        });

        $schema->create('customer_products', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
            $t->string('added_by')->default('customer');
            $t->integer('user_id');
            $t->integer('category_id')->nullable();
            $t->integer('brand_id')->nullable();
            $t->string('conditon')->default('new');
            $t->string('location')->nullable();
            $t->text('photos')->nullable();
            $t->string('thumbnail_img')->nullable();
            $t->string('unit')->nullable();
            $t->text('tags')->nullable();
            $t->longText('description')->nullable();
            $t->string('video_provider')->nullable();
            $t->string('video_link')->nullable();
            $t->decimal('unit_price', 19, 2)->default(0.00);
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->string('meta_img')->nullable();
            $t->string('pdf')->nullable();
            $t->string('slug')->nullable();
            $t->boolean('status')->default(1);
            $t->boolean('published')->default(1);
            $t->timestamps();
        });

        $schema->create('customer_product_translations', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('customer_product_id');
            $t->string('name')->nullable();
            $t->string('unit')->nullable();
            $t->longText('description')->nullable();
            $t->string('lang')->default('en');
            $t->timestamps();
        });

        $schema->create('categories', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
            $t->integer('parent_id')->default(0);
            $t->boolean('digital')->default(0);
            $t->string('slug')->nullable();
            $t->timestamps();
        });

        $schema->create('category_translations', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('category_id');
            $t->string('name')->nullable();
            $t->string('lang')->default('en');
            $t->timestamps();
        });

        $schema->create('brands', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
            $t->string('slug')->nullable();
            $t->timestamps();
        });

        $schema->create('brand_translations', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('brand_id');
            $t->string('name')->nullable();
            $t->string('lang')->default('en');
            $t->timestamps();
        });

        $schema->create('translations', function (Blueprint $t) {
            $t->increments('id');
            $t->string('lang');
            $t->string('lang_key');
            $t->text('lang_value');
            $t->timestamps();
        });

        $schema->create('addons', function (Blueprint $t) {
            $t->increments('id');
            $t->string('unique_identifier');
            $t->boolean('activated')->default(0);
            $t->timestamps();
        });

        $this->controller = new CustomerProductController();
        $this->actor(10, 'customer', 5);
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

    public function testIndexReturnsInertiaResponseWithScopedProductsAndMetrics(): void
    {
        $this->actor(10, 'customer', 4);

        $this->db->getConnection()->table('customer_products')->insert([
            [
                'id' => 1,
                'name' => 'My iPhone 12',
                'user_id' => 10,
                'unit_price' => 450.00,
                'slug' => 'my-iphone-12-abcde',
                'status' => 1,
                'published' => 1,
                'created_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'Other User Laptop',
                'user_id' => 99,
                'unit_price' => 800.00,
                'slug' => 'other-laptop-xyz',
                'status' => 1,
                'published' => 1,
                'created_at' => now(),
            ],
        ]);

        $response = $this->controller->index();
        self::assertInstanceOf(InertiaResponse::class, $response);

        $compRef = new \ReflectionProperty($response, 'component');
        self::assertSame('Customer/Products/Index', $compRef->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertSame(4, $props['remainingUploads']);
        self::assertCount(1, $props['products']);
        self::assertSame('My iPhone 12', $props['products'][0]['name']);
        self::assertSame(450.0, $props['products'][0]['unitPrice']);
        self::assertSame(1, $props['products'][0]['status']);
        self::assertArrayHasKey('create', $props['routes']);
        self::assertArrayHasKey('updateStatus', $props['routes']);
        self::assertArrayHasKey('packages', $props['routes']);
    }

    public function testCreateReturnsInertiaFormWhenUploadsRemain(): void
    {
        $this->actor(10, 'customer', 2);

        $this->db->getConnection()->table('categories')->insert([
            ['id' => 101, 'name' => 'Electronics', 'parent_id' => 0, 'digital' => 0, 'slug' => 'electronics'],
        ]);

        $this->db->getConnection()->table('brands')->insert([
            ['id' => 501, 'name' => 'Apple', 'slug' => 'apple'],
        ]);

        $response = $this->controller->create();
        self::assertInstanceOf(InertiaResponse::class, $response);

        $compRef = new \ReflectionProperty($response, 'component');
        self::assertSame('Customer/Products/Form', $compRef->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertFalse($props['isEdit']);
        self::assertNull($props['product']);
        self::assertCount(1, $props['categories']);
        self::assertSame('Electronics', $props['categories'][0]['name']);
        self::assertCount(1, $props['brands']);
        self::assertSame('Apple', $props['brands'][0]['name']);
    }

    public function testCreateRedirectsToPackagesWhenUploadsExhausted(): void
    {
        $this->actor(10, 'customer', 0);

        $response = $this->controller->create();
        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame('http://localhost/customer_packages', $response->getTargetUrl());
    }

    public function testEditReturnsInertiaFormWithPrefilledProduct(): void
    {
        $this->actor(10, 'customer', 2);

        $this->db->getConnection()->table('categories')->insert([
            ['id' => 101, 'name' => 'Electronics', 'parent_id' => 0, 'digital' => 0, 'slug' => 'electronics'],
        ]);

        $this->db->getConnection()->table('brands')->insert([
            ['id' => 501, 'name' => 'Apple', 'slug' => 'apple'],
        ]);

        $this->db->getConnection()->table('customer_products')->insert([
            [
                'id' => 1,
                'name' => 'MacBook Pro 16',
                'user_id' => 10,
                'category_id' => 101,
                'brand_id' => 501,
                'conditon' => 'used',
                'location' => 'New York',
                'unit' => 'pc',
                'unit_price' => 1500.00,
                'tags' => 'apple,laptop',
                'description' => 'Mint condition',
                'slug' => 'macbook-pro-16',
                'status' => 1,
                'published' => 1,
                'created_at' => now(),
            ],
        ]);

        $request = Request::create('/customer_products/1/edit', 'GET');
        $response = $this->controller->edit($request, 1);
        self::assertInstanceOf(InertiaResponse::class, $response);

        $compRef = new \ReflectionProperty($response, 'component');
        self::assertSame('Customer/Products/Form', $compRef->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertTrue($props['isEdit']);
        self::assertSame(1, $props['product']['id']);
        self::assertSame('MacBook Pro 16', $props['product']['name']);
        self::assertSame(101, $props['product']['categoryId']);
        self::assertSame(501, $props['product']['brandId']);
        self::assertSame('used', $props['product']['condition']);
        self::assertSame(1500.0, $props['product']['unitPrice']);
    }

    public function testEditAborts403IfProductBelongsToAnotherUser(): void
    {
        $this->actor(10, 'customer', 2);

        $this->db->getConnection()->table('customer_products')->insert([
            [
                'id' => 5,
                'name' => 'Other User Drone',
                'user_id' => 99,
                'unit_price' => 600.00,
                'created_at' => now(),
            ],
        ]);

        $this->expectException(HttpException::class);
        $request = Request::create('/customer_products/5/edit', 'GET');
        $this->controller->edit($request, 5);
    }

    public function testUpdateStatusTogglesProductStatus(): void
    {
        $this->actor(10, 'customer', 2);

        $this->db->getConnection()->table('customer_products')->insert([
            [
                'id' => 7,
                'name' => 'Camera Lens',
                'user_id' => 10,
                'status' => 0,
                'created_at' => now(),
            ],
        ]);

        $request = Request::create('/customer_products/status', 'POST', [
            'id' => 7,
            'status' => 1,
        ]);

        $result = $this->controller->updateStatus($request);
        self::assertSame(1, $result);

        $updated = $this->db->getConnection()->table('customer_products')->where('id', 7)->first();
        self::assertSame(1, (int) $updated->status);
    }

    private function actor(?int $id, string $userType = 'customer', int $remainingUploads = 5): void
    {
        $user = null;
        if ($id !== null) {
            $user = new User();
            $user->setRawAttributes([
                'id' => $id,
                'name' => 'User ' . $id,
                'email' => "user{$id}@example.test",
                'user_type' => $userType,
                'remaining_uploads' => $remainingUploads,
                'customer_package_id' => null,
                'banned' => 0,
            ]);
            $user->exists = true;
        }

        $this->request = Request::create('/customer_products', 'GET');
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
            'customer_products.index' => ['GET', 'customer_products'],
            'customer_products.create' => ['GET', 'customer_products/create'],
            'customer_products.store' => ['POST', 'customer_products'],
            'customer_products.edit' => ['GET', 'customer_products/{id}/edit'],
            'customer_products.update' => ['PATCH', 'customer_products/{id}'],
            'customer_products.destroy' => ['GET', 'customer_products/destroy/{id}'],
            'customer_products.update.status' => ['POST', 'customer_products/status'],
            'customer_packages_list_show' => ['GET', 'customer_packages'],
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
