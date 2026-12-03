<?php

namespace Tests\Isolated;

require_once __DIR__.'/bootstrap.php';

use App\Http\Controllers\HomeController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderDetail;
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

class StorefrontCatalogTest extends TestCase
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

        $this->app->instance('encrypter', new Encrypter(str_repeat('c', 32), 'aes-256-cbc'));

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

        $session = new Store('storefront-fixture', new ArraySessionHandler(120));
        $this->app->instance('session', $session);
        $this->app->instance('flash', new \Laracasts\Flash\FlashNotifier(new \Laracasts\Flash\LaravelSessionStore($session)));

        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = compact('view', 'data');
                return new class implements \Illuminate\Contracts\View\View {
                    public function render(): string { return 'storefront-view'; }
                    public function name(): string { return 'mock'; }
                    public function with($key, $value = null) { return $this; }
                    public function getData(): array { return []; }
                    public function getStatusCode(): int { return 200; }
                };
            }
        };
        $this->app->instance('view', $this->views);

        $schema = $this->db->getConnection()->getSchemaBuilder();

        $schema->create('categories', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
            $t->string('slug');
            $t->integer('parent_id')->default(0);
            $t->integer('level')->default(0);
            $t->integer('order_level')->default(0);
            $t->integer('banner')->nullable();
            $t->integer('icon')->nullable();
            $t->integer('cover_image')->nullable();
            $t->boolean('featured')->default(0);
            $t->boolean('digital')->default(0);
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
            $t->string('slug');
            $t->integer('logo')->nullable();
            $t->timestamps();
        });

        $schema->create('brand_translations', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('brand_id');
            $t->string('name')->nullable();
            $t->string('lang')->default('en');
            $t->timestamps();
        });

        $schema->create('uploads', function (Blueprint $t) {
            $t->increments('id');
            $t->string('file_original_name')->nullable();
            $t->string('file_name')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });

        $schema->create('products', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->default('Test Product');
            $t->string('slug')->nullable();
            $t->string('thumbnail_img')->nullable();
            $t->decimal('unit_price', 19, 2)->default(100.00);
            $t->timestamps();
        });

        $schema->create('orders', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('combined_order_id')->nullable();
            $t->integer('user_id')->nullable();
            $t->text('shipping_address')->nullable();
            $t->string('delivery_status')->default('pending');
            $t->string('payment_type')->default('cash_on_delivery');
            $t->string('payment_status')->default('unpaid');
            $t->string('code')->default('ORD-999');
            $t->integer('date')->default(1700000000);
            $t->decimal('grand_total', 19, 2)->default(0.00);
            $t->string('tracking_code')->nullable();
            $t->timestamps();
        });

        $schema->create('order_details', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('order_id');
            $t->integer('seller_id')->default(1);
            $t->integer('product_id')->default(1);
            $t->decimal('price', 19, 2)->default(100.00);
            $t->decimal('tax', 19, 2)->default(10.00);
            $t->timestamps();
        });

        $schema->create('delivery_histories', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('order_id');
            $t->string('delivery_status');
            $t->string('payment_type')->nullable();
            $t->integer('delivery_boy_id')->nullable();
            $t->timestamps();
        });

        $schema->create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->default('Guest');
            $t->string('email')->nullable();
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
        $this->setupRouting();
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

    public function testAllCategoriesReturnsInertiaResponse(): void
    {
        $this->db->getConnection()->table('categories')->insert([
            ['id' => 1, 'name' => 'Heavy Machinery', 'slug' => 'heavy-machinery', 'parent_id' => 0, 'level' => 0],
            ['id' => 2, 'name' => 'Hydraulics', 'slug' => 'hydraulics', 'parent_id' => 1, 'level' => 1],
        ]);

        $response = $this->controller->all_categories($this->request);
        self::assertInstanceOf(InertiaResponse::class, $response);

        $compRef = new \ReflectionProperty($response, 'component');
        self::assertSame('Catalog/Categories/Index', $compRef->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertSame('All Categories', $props['pageTitle']);
        self::assertCount(1, $props['categories']);
        self::assertSame('Heavy Machinery', $props['categories'][0]['name']);
    }

    public function testAllBrandsReturnsInertiaResponse(): void
    {
        $this->db->getConnection()->table('brands')->insert([
            ['id' => 10, 'name' => 'Caterpillar', 'slug' => 'caterpillar'],
            ['id' => 20, 'name' => 'Komatsu', 'slug' => 'komatsu'],
        ]);

        $response = $this->controller->all_brands($this->request);
        self::assertInstanceOf(InertiaResponse::class, $response);

        $compRef = new \ReflectionProperty($response, 'component');
        self::assertSame('Catalog/Brands/Index', $compRef->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertSame('All Brands', $props['pageTitle']);
        self::assertCount(2, $props['brands']);
        self::assertSame('Caterpillar', $props['brands'][0]['name']);
        self::assertSame('Komatsu', $props['brands'][1]['name']);
    }

    public function testTrackOrderReturnsInertiaResponse(): void
    {
        $this->db->getConnection()->table('orders')->insert([
            'id' => 101,
            'code' => 'ORD-TRACK-555',
            'shipping_address' => json_encode(['name' => 'Ali Khan', 'address' => 'Plot 4, Sector 7', 'city' => 'Karachi', 'country' => 'Pakistan']),
            'delivery_status' => 'on_the_way',
            'payment_type' => 'online',
            'date' => time(),
            'tracking_code' => 'TRK-99001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->db->getConnection()->table('order_details')->insert([
            'id' => 501,
            'order_id' => 101,
            'price' => 200.00,
            'tax' => 20.00,
        ]);

        $request = Request::create('/track-your-order', 'GET', ['order_code' => 'ORD-TRACK-555']);
        $this->request = $request;
        $this->app->instance('request', $request);

        $response = $this->controller->trackOrder($request);
        self::assertInstanceOf(InertiaResponse::class, $response);

        $compRef = new \ReflectionProperty($response, 'component');
        self::assertSame('Storefront/TrackOrder', $compRef->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertSame('Track Order', $props['pageTitle']);
        self::assertNotNull($props['order']);
        self::assertSame('ORD-TRACK-555', $props['order']['code']);
        self::assertSame('Ali Khan', $props['order']['customerName']);
    }

    private function setupRouting(): void
    {
        $this->request = Request::create('/', 'GET');
        $this->request->setLaravelSession($this->app->make('session'));
        $this->app->instance('request', $this->request);

        $guard = new class {
            public function user() { return null; }
            public function id() { return null; }
            public function check() { return false; }
        };
        $authManager = new class($guard) {
            public function __construct(private $guard) {}
            public function guard($name = null) { return $this->guard; }
            public function user() { return null; }
            public function id() { return null; }
            public function check() { return false; }
        };
        $this->app->instance('auth', $authManager);

        $routes = new RouteCollection();
        foreach ([
            'home' => ['GET', ''],
            'products.category' => ['GET', 'category/{category_slug}'],
            'products.brand' => ['GET', 'brand/{brand_slug}'],
            'categories.all' => ['GET', 'categories'],
            'brands.all' => ['GET', 'brands'],
            'orders.track' => ['GET', 'track-your-order'],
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
