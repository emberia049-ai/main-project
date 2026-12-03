<?php

namespace Tests\Isolated;

use App\Http\Controllers\Seller\CouponController;
use App\Http\Controllers\Seller\ShopController;
use App\Http\Controllers\Seller\SupportTicketController;
use App\Models\Coupon;
use App\Models\Shop;
use App\Models\Ticket;
use App\Models\Upload;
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
use Symfony\Component\HttpKernel\Exception\HttpException;

class SellerOperationsTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private Request $request;
    private ViewFactory $views;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->app->instance('encrypter', new Encrypter(str_repeat('s', 32), 'aes-256-cbc'));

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

        $session = new Store('seller-ops-fixture', new ArraySessionHandler(120));
        $this->app->instance('session', $session);
        $this->app->instance('flash', new \Laracasts\Flash\FlashNotifier(new \Laracasts\Flash\LaravelSessionStore($session)));

        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = compact('view', 'data');
                return new class implements \Illuminate\Contracts\View\View {
                    public function render(): string { return 'seller-view'; }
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
            $t->string('name')->default('Merchant');
            $t->string('email')->nullable();
            $t->string('user_type')->default('seller');
            $t->string('seller_type')->default('classic');
            $t->decimal('balance', 19, 2)->default(0.00);
            $t->boolean('business_directory_flag')->default(1);
            $t->boolean('banned')->default(0);
        });

        $schema->create('shops', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('name');
            $t->string('slug');
            $t->string('address')->nullable();
            $t->string('phone')->nullable();
            $t->decimal('shipping_cost', 19, 2)->default(0.00);
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->integer('logo')->nullable();
            $t->integer('top_banner_image')->nullable();
            $t->string('top_banner_link')->nullable();
            $t->text('slider_images')->nullable();
            $t->text('slider_links')->nullable();
            $t->text('banner_full_width_1_images')->nullable();
            $t->text('banner_full_width_1_links')->nullable();
            $t->text('banners_half_width_images')->nullable();
            $t->text('banners_half_width_links')->nullable();
            $t->text('banner_full_width_2_images')->nullable();
            $t->text('banner_full_width_2_links')->nullable();
            $t->string('facebook')->nullable();
            $t->string('instagram')->nullable();
            $t->string('twitter')->nullable();
            $t->string('google')->nullable();
            $t->string('youtube')->nullable();
            $t->string('delivery_pickup_longitude')->nullable();
            $t->string('delivery_pickup_latitude')->nullable();
            $t->boolean('verification_status')->default(1);
            $t->timestamps();
        });

        $schema->create('uploads', function (Blueprint $t) {
            $t->increments('id');
            $t->string('file_original_name')->nullable();
            $t->string('file_name')->nullable();
            $t->integer('user_id')->nullable();
            $t->integer('file_size')->default(0);
            $t->string('extension')->nullable();
            $t->string('type')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });

        $schema->create('coupons', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('type')->default('cart_base');
            $t->string('code');
            $t->text('details')->nullable();
            $t->decimal('discount', 19, 2)->default(10.00);
            $t->string('discount_type')->default('amount');
            $t->integer('start_date')->default(1700000000);
            $t->integer('end_date')->default(1750000000);
            $t->timestamps();
        });

        $schema->create('tickets', function (Blueprint $t) {
            $t->increments('id');
            $t->string('code');
            $t->integer('user_id');
            $t->string('subject');
            $t->longText('details')->nullable();
            $t->text('files')->nullable();
            $t->string('status')->default('open');
            $t->integer('viewed')->default(0);
            $t->integer('client_viewed')->default(0);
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

    public function testSellerShopSettingsReturnsInertiaResponse(): void
    {
        $this->actor(21, 'seller');

        $this->db->getConnection()->table('shops')->insert([
            'id' => 1,
            'user_id' => 21,
            'name' => 'Tech Supply Co',
            'slug' => 'tech-supply-co',
            'address' => '42 Industrial Park',
            'phone' => '+1234567890',
            'meta_title' => 'Tech Supply Shop',
            'meta_description' => 'Genuine tech supplies',
            'verification_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $controller = new ShopController();
        $response = $controller->index();
        self::assertInstanceOf(InertiaResponse::class, $response);

        $compRef = new \ReflectionProperty($response, 'component');
        self::assertSame('Seller/Shop/Settings', $compRef->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertSame('Shop Settings', $props['pageTitle']);
        self::assertSame('Tech Supply Co', $props['shop']['name']);
        self::assertSame('tech-supply-co', $props['shop']['slug']);
        self::assertTrue($props['sellerContext']['verified']);
        self::assertArrayHasKey('update', $props['routes']);
    }

    public function testSellerCouponsIndexReturnsInertiaResponse(): void
    {
        $this->actor(21, 'seller');

        $this->db->getConnection()->table('coupons')->insert([
            'id' => 10,
            'user_id' => 21,
            'type' => 'cart_base',
            'code' => 'SPRING2026',
            'discount' => 15.00,
            'start_date' => strtotime('2026-03-01'),
            'end_date' => strtotime('2026-03-31'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $controller = new CouponController();
        $response = $controller->index();
        self::assertInstanceOf(InertiaResponse::class, $response);

        $compRef = new \ReflectionProperty($response, 'component');
        self::assertSame('Seller/Coupons/Index', $compRef->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertCount(1, $props['coupons']);
        self::assertSame('SPRING2026', $props['coupons'][0]['code']);
        self::assertArrayHasKey('create', $props['routes']);
    }

    public function testSellerSupportTicketsIndexReturnsInertiaResponse(): void
    {
        $this->actor(21, 'seller');

        $this->db->getConnection()->table('tickets')->insert([
            'id' => 50,
            'code' => 'TKT-8801',
            'user_id' => 21,
            'subject' => 'Settlement Payout Enquiry',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $controller = new SupportTicketController();
        $response = $controller->index();
        self::assertInstanceOf(InertiaResponse::class, $response);

        $compRef = new \ReflectionProperty($response, 'component');
        self::assertSame('Seller/SupportTickets/Index', $compRef->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertCount(1, $props['tickets']);
        self::assertSame('TKT-8801', $props['tickets'][0]['code']);
        self::assertSame('Settlement Payout Enquiry', $props['tickets'][0]['subject']);
        self::assertArrayHasKey('store', $props['routes']);
    }

    public function testUserWithoutShopAborts404OnShopSettings(): void
    {
        $this->actor(99, 'customer');

        $this->expectException(HttpException::class);
        $controller = new ShopController();
        $controller->index();
    }

    private function actor(?int $id, string $userType = 'seller'): void
    {
        $user = null;
        if ($id !== null) {
            $user = new User();
            $user->setRawAttributes([
                'id' => $id,
                'name' => 'Seller ' . $id,
                'email' => "seller{$id}@example.test",
                'user_type' => $userType,
                'seller_type' => 'classic',
                'balance' => 250.00,
                'business_directory_flag' => 1,
                'banned' => 0,
            ]);
            $user->exists = true;
        }

        $this->request = Request::create('/seller/shop-settings', 'GET');
        $this->request->setUserResolver(fn () => $user);
        $this->request->setLaravelSession($this->app->make('session'));
        $this->app->instance('request', $this->request);
        \Illuminate\Pagination\PaginationState::resolveUsing($this->app);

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
            'seller.dashboard' => ['GET', 'seller/dashboard'],
            'seller.business-directory.index' => ['GET', 'seller/business-directory'],
            'seller.market' => ['GET', 'seller/market'],
            'seller.products' => ['GET', 'seller/products'],
            'seller.imported_products' => ['GET', 'seller/imported-products'],
            'seller.orders.index' => ['GET', 'seller/orders'],
            'seller.shop.index' => ['GET', 'seller/shop-settings'],
            'seller.shop.update' => ['POST', 'seller/shop-update'],
            'seller.shop.banner.update' => ['POST', 'seller/shop-banner-update'],
            'seller.shop.media' => ['GET', 'seller/shop-media'],
            'shop.visit' => ['GET', 'shop/{slug}'],
            'logout' => ['POST', 'logout'],
            'seller.coupon.create' => ['GET', 'seller/coupon/create'],
            'seller.coupon.edit' => ['GET', 'seller/coupon/{id}/edit'],
            'seller.coupon.destroy' => ['GET', 'seller/coupon/destroy/{id}'],
            'seller.support_ticket.index' => ['GET', 'seller/support-ticket'],
            'seller.support_ticket.store' => ['POST', 'seller/support-ticket'],
            'seller.support_ticket.show' => ['GET', 'seller/support-ticket/{id}'],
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
