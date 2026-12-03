<?php

namespace Tests\Isolated;

require_once __DIR__.'/bootstrap.php';

use App\Http\Controllers\ConversationController;
use App\Http\Controllers\CustomerPackageController;
use App\Http\Controllers\CustomerProductController;
use App\Http\Controllers\DeliveryBoyController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PurchaseHistoryController;
use App\Http\Controllers\Seller\ConversationController as SellerConversationController;
use App\Http\Controllers\Seller\DashboardController as SellerDashboardController;
use App\Http\Controllers\Seller\OrderController as SellerOrderController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\WalletController;
use App\Models\BusinessSetting;
use App\Models\CombinedOrder;
use App\Models\Conversation;
use App\Models\DeliveryBoy;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Wallet;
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

class BladeRetirementGateTest extends TestCase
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

        $this->app->instance('encrypter', new Encrypter(str_repeat('g', 32), 'aes-256-cbc'));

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
        $this->db->getConnection()->getPdo()->sqliteCreateFunction('DATE_FORMAT', fn ($val, $format) => date('d M', strtotime($val ?: 'now')));
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance(\Illuminate\Contracts\Validation\Factory::class, new ValidationFactory($translator, $this->app));

        $session = new Store('gate-fixture', new ArraySessionHandler(120));
        $this->app->instance('session', $session);
        $this->app->instance('flash', new \Laracasts\Flash\FlashNotifier(new \Laracasts\Flash\LaravelSessionStore($session)));

        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = compact('view', 'data');
                return new class implements \Illuminate\Contracts\View\View {
                    public function render(): string { return 'mock-view'; }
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
            $t->string('name')->default('Test User');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('user_type')->default('customer');
            $t->string('seller_type')->nullable();
            $t->string('avatar_original')->nullable();
            $t->boolean('banned')->default(0);
            $t->timestamps();
        });

        $schema->create('shops', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('name')->default('Test Shop');
            $t->string('slug')->nullable();
            $t->string('logo')->nullable();
            $t->integer('verification_status')->default(1);
            $t->timestamps();
        });

        $schema->create('business_settings', function (Blueprint $t) {
            $t->increments('id');
            $t->string('type');
            $t->text('value')->nullable();
            $t->timestamps();
        });

        $schema->create('orders', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->integer('seller_id')->nullable();
            $t->integer('combined_order_id')->nullable();
            $t->integer('assign_delivery_boy')->nullable();
            $t->string('code')->default('ORD-TEST');
            $t->string('delivery_status')->default('pending');
            $t->string('payment_status')->default('unpaid');
            $t->string('payment_type')->default('cod');
            $t->string('cancel_request')->default('0');
            $t->boolean('viewed')->default(0);
            $t->decimal('grand_total', 19, 2)->default(0.00);
            $t->timestamps();
        });

        $schema->create('combined_orders', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('status')->default('pending');
            $t->string('payment_status')->default('unpaid');
            $t->decimal('grand_total', 19, 2)->default(0.00);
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
            $t->string('address')->nullable();
            $t->string('phone')->nullable();
            $t->string('type')->default('Home');
            $t->boolean('set_default')->default(0);
            $t->timestamps();
        });

        $schema->create('carts', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->timestamps();
        });

        $schema->create('wishlists', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->timestamps();
        });

        $schema->create('product_seller_map', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('seller_id');
            $t->integer('product_id')->default(1);
            $t->boolean('imported')->default(0);
            $t->timestamps();
        });

        $schema->create('seller_category_preferences', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->integer('category_id')->nullable();
            $t->timestamps();
        });

        $schema->create('categories', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->default('Cat');
            $t->timestamps();
        });

        $schema->create('order_details', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('order_id');
            $t->integer('seller_id')->default(1);
            $t->integer('product_id')->default(1);
            $t->decimal('price', 19, 2)->default(0.00);
            $t->integer('quantity')->default(1);
            $t->string('payment_status')->default('unpaid');
            $t->string('delivery_status')->default('pending');
            $t->timestamps();
        });

        $schema->create('products', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->default('Test Product');
            $t->integer('user_id')->default(1);
            $t->boolean('published')->default(1);
            $t->boolean('approved')->default(1);
            $t->timestamps();
        });

        $schema->create('customer_packages', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->default('Basic');
            $t->decimal('amount', 19, 2)->default(0.00);
            $t->integer('product_upload')->default(10);
            $t->string('logo')->nullable();
            $t->timestamps();
        });

        $schema->create('customer_products', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->default('Used Phone');
            $t->integer('user_id')->default(1);
            $t->boolean('status')->default(1);
            $t->timestamps();
        });

        $schema->create('tickets', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('code')->default('TCK-1');
            $t->string('subject')->default('Help needed');
            $t->string('status')->default('pending');
            $t->timestamps();
        });

        $schema->create('conversations', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('sender_id');
            $t->integer('receiver_id');
            $t->string('title')->default('Chat');
            $t->timestamps();
        });

        $schema->create('messages', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('conversation_id');
            $t->integer('user_id');
            $t->text('message');
            $t->timestamps();
        });

        $schema->create('delivery_boys', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->decimal('total_earning', 19, 2)->default(0.00);
            $t->decimal('total_collection', 19, 2)->default(0.00);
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
            $t->timestamps();
        });

        $schema->create('customer_wallet_deposit_requests', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->decimal('amount', 19, 2)->default(0.00);
            $t->timestamps();
        });

        $schema->create('transfer_payment_methods', function (Blueprint $t) {
            $t->increments('id');
            $t->boolean('status')->default(1);
            $t->timestamps();
        });

        $schema->create('addons', function (Blueprint $t) {
            $t->increments('id');
            $t->string('unique_identifier');
            $t->boolean('activated')->default(0);
            $t->timestamps();
        });

        $schema->create('translations', function (Blueprint $t) {
            $t->increments('id');
            $t->string('lang');
            $t->string('lang_key');
            $t->text('lang_value');
            $t->timestamps();
        });

        $this->db->getConnection()->table('business_settings')->insert([
            ['type' => 'conversation_system', 'value' => '1'],
            ['type' => 'classified_product', 'value' => '1'],
        ]);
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

    public function testCustomerPortalEndpointsReturnInertiaResponses(): void
    {
        $this->actor(101, 'customer');

        // 1. Dashboard
        $dashboardResponse = (new HomeController())->dashboard();
        self::assertInstanceOf(InertiaResponse::class, $dashboardResponse);
        self::assertSame('Customer/Dashboard/Index', $this->componentName($dashboardResponse));

        // 2. Profile
        $profileResponse = (new HomeController())->profile(new Request());
        self::assertInstanceOf(InertiaResponse::class, $profileResponse);
        self::assertSame('Customer/Profile/Index', $this->componentName($profileResponse));

        // 3. Purchase History
        $historyResponse = (new PurchaseHistoryController())->index();
        self::assertInstanceOf(InertiaResponse::class, $historyResponse);
        self::assertSame('Customer/Orders/PurchaseHistory', $this->componentName($historyResponse));

        // 4. Wallet
        $walletResponse = (new WalletController())->index();
        self::assertInstanceOf(InertiaResponse::class, $walletResponse);
        self::assertSame('Customer/Wallet/Index', $this->componentName($walletResponse));

        // 5. Support Tickets
        $ticketResponse = (new SupportTicketController())->index();
        self::assertInstanceOf(InertiaResponse::class, $ticketResponse);
        self::assertSame('Customer/SupportTickets/Index', $this->componentName($ticketResponse));

        // 6. Classified Products
        $productsResponse = (new CustomerProductController())->index();
        self::assertInstanceOf(InertiaResponse::class, $productsResponse);
        self::assertSame('Customer/Products/Index', $this->componentName($productsResponse));
    }

    public function testSellerPortalEndpointsReturnInertiaResponses(): void
    {
        $this->actor(202, 'seller');

        // 1. Seller Dashboard
        $sellerDashboard = (new SellerDashboardController())->index();
        self::assertInstanceOf(InertiaResponse::class, $sellerDashboard);
        self::assertSame('Seller/Dashboard/Index', $this->componentName($sellerDashboard));

        // 2. Seller Orders
        $sellerOrders = (new SellerOrderController())->index(new Request());
        self::assertInstanceOf(InertiaResponse::class, $sellerOrders);
        self::assertSame('Seller/Orders/Index', $this->componentName($sellerOrders));

        // 3. Seller Conversations
        $sellerConvs = (new SellerConversationController())->index();
        self::assertInstanceOf(InertiaResponse::class, $sellerConvs);
        self::assertSame('Seller/Conversations/Index', $this->componentName($sellerConvs));
    }

    public function testDeliveryPortalEndpointsReturnInertiaResponses(): void
    {
        $this->actor(303, 'delivery_boy');

        // 1. Delivery Boy Dashboard via HomeController
        $deliveryDashboard = (new HomeController())->dashboard();
        self::assertInstanceOf(InertiaResponse::class, $deliveryDashboard);
        self::assertSame('Delivery/Dashboard', $this->componentName($deliveryDashboard));

        // 2. Delivery Boy Profile
        $deliveryProfile = (new HomeController())->profile(new Request());
        self::assertInstanceOf(InertiaResponse::class, $deliveryProfile);
        self::assertSame('Delivery/Profile', $this->componentName($deliveryProfile));

        // 3. Assigned Deliveries
        $assigned = (new DeliveryBoyController())->assigned_delivery(new Request());
        self::assertInstanceOf(InertiaResponse::class, $assigned);
        self::assertSame('Delivery/Orders/Index', $this->componentName($assigned));

        // 4. Total Earnings
        $earnings = (new DeliveryBoyController())->total_earning(new Request());
        self::assertInstanceOf(InertiaResponse::class, $earnings);
        self::assertSame('Delivery/Earnings/Index', $this->componentName($earnings));
    }

    public function testViteManifestIntegrityAndZeroLegacyMixDependencies(): void
    {
        $manifestPath = dirname(__DIR__, 2) . '/public/build/manifest.json';
        self::assertFileExists($manifestPath, 'Vite manifest.json must exist in public/build');

        $manifestContent = json_decode(file_get_contents($manifestPath), true);
        self::assertIsArray($manifestContent);
        self::assertArrayHasKey('resources/js/inertia.js', $manifestContent, 'inertia.js must be present in manifest');

        $mixManifestPath = dirname(__DIR__, 2) . '/public/mix-manifest.json';
        self::assertFileDoesNotExist($mixManifestPath, 'Legacy mix-manifest.json must not exist in public/');
    }

    public function testStorefrontHomeReturnsInertiaResponseWithZeroBladeThemeDependencies(): void
    {
        $controllerContent = file_get_contents(dirname(__DIR__, 2) . '/app/Http/Controllers/HomeController.php');
        self::assertStringNotContainsString("return view(\$view", $controllerContent, 'HomeController must not return dynamic Blade theme views for index');
        self::assertStringContainsString("Inertia::render('Storefront/Home/Index'", $controllerContent, 'HomeController must return Inertia Storefront/Home/Index');

        $vueHome = file_get_contents(dirname(__DIR__, 2) . '/resources/js/Pages/Storefront/Home/Index.vue');
        foreach ([
            'HomeCategoryGrid',
            'v-if="sortedDiscoveryCategories.length"',
            'HomeCompareHint',
            'HomeFeaturedOffers',
            'HomeProductRail',
            'HomePartnerPaths',
            'HomeTechnology',
            'HomeTrustStrip',
            'compareHref',
            'cardRoutes.skinExplain',
        ] as $contract) {
            self::assertStringContainsString($contract, $vueHome, "Storefront/Home/Index.vue must contain {$contract}");
        }

        $appTemplate = file_get_contents(dirname(__DIR__, 2) . '/resources/views/app.php');
        self::assertStringContainsString('bh-inertia bh-homepage', $appTemplate, 'Root app.php template must have bh-homepage on body');
        self::assertStringContainsString('resources/js/inertia.js', $appTemplate, 'Root app.php template must load inertia.js via Vite');
    }

    private function actor(int $id, string $type): void
    {
        $this->db->getConnection()->table('users')->updateOrInsert(
            ['id' => $id],
            [
                'name' => ucfirst($type).' Partner',
                'email' => "{$type}{$id}@example.com",
                'phone' => '+1555444333',
                'user_type' => $type,
                'seller_type' => $type === 'seller' ? 'seller_partner' : null,
                'avatar_original' => null,
                'banned' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        if ($type === 'seller') {
            $this->db->getConnection()->table('shops')->updateOrInsert(
                ['user_id' => $id],
                ['name' => 'Partner Store', 'slug' => "store-{$id}", 'verification_status' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        if ($type === 'delivery_boy') {
            $this->db->getConnection()->table('delivery_boys')->updateOrInsert(
                ['user_id' => $id],
                ['total_earning' => 100.00, 'total_collection' => 500.00, 'created_at' => now(), 'updated_at' => now()]
            );
        }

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
            'home' => ['GET', '/'],
            'purchase_history.index' => ['GET', 'purchase_history'],
            'purchase_history.details' => ['GET', 'purchase_history/details/{id}'],
            'wallet.index' => ['GET', 'wallet'],
            'wallet.recharge' => ['POST', 'wallet/recharge'],
            'wallet.deposit.store' => ['POST', 'wallet/deposit/store'],
            'customer.deposit-requests' => ['GET', 'customer/deposit-requests'],
            'customer.refunds.index' => ['GET', 'customer/refunds'],
            'customer.refunds.create' => ['GET', 'customer/refunds/create/{order}'],
            'wishlists.index' => ['GET', 'wishlists'],
            'support_ticket.index' => ['GET', 'support_ticket'],
            'support_ticket.store' => ['POST', 'support_ticket/store'],
            'customer_addresses.index' => ['GET', 'my-addresses'],
            'customer_products.index' => ['GET', 'customer-products'],
            'customer_products.create' => ['GET', 'customer-products/create'],
            'customer_products.update.status' => ['POST', 'customer-products/update-status'],
            'customer_packages_list_show' => ['GET', 'customer-packages'],
            'seller.dashboard' => ['GET', 'seller/dashboard'],
            'seller.orders.index' => ['GET', 'seller/orders'],
            'seller.order-bulk-export' => ['GET', 'seller/order-bulk-export'],
            'seller.products' => ['GET', 'seller/products'],
            'seller.profile.index' => ['GET', 'seller/profile'],
            'seller.conversations.index' => ['GET', 'seller/conversations'],
            'seller.conversations.show' => ['GET', 'seller/conversations/show/{id}'],
            'seller.money_withdraw_requests.index' => ['GET', 'seller/money-withdraw-requests'],
            'seller.payments.index' => ['GET', 'seller/payments'],
            'conversations.index' => ['GET', 'conversations'],
            'conversations.show' => ['GET', 'conversations/show/{id}'],
            'assigned-deliveries' => ['GET', 'assigned-deliveries'],
            'pickup-deliveries' => ['GET', 'pickup-deliveries'],
            'on-the-way-deliveries' => ['GET', 'on-the-way-deliveries'],
            'completed-deliveries' => ['GET', 'completed-deliveries'],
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

    private function componentName(InertiaResponse $response): string
    {
        $closure = function () {
            return $this->component;
        };
        return $closure->call($response);
    }
}
