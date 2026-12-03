<?php

namespace Tests\Isolated;

use App\Http\Controllers\PurchaseHistoryController;
use App\Models\Order;
use App\Models\CombinedOrder;
use App\Models\OrderDetail;
use App\Models\User;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\HtmlString;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory as ViewFactory;
use Illuminate\View\FileViewFinder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Real encryption, Eloquent and controller; synthetic rows, recording view boundary. */
class PurchaseHistoryAuthorizationTest extends TestCase
{
    private Application $app;
    private Capsule $database;
    private PurchaseHistoryController $controller;
    private object $views;
    private array $loadedOrders = [];

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        Cache::swap(new CacheRepository(new ArrayStore()));
        Cache::put('business_settings', collect([(object) ['type' => 'decimal_separator', 'value' => 1], (object) ['type' => 'no_of_decimals', 'value' => 2], (object) ['type' => 'symbol_format', 'value' => 1]]));
        Cache::put('system_default_currency', (object) ['code' => 'USD', 'symbol' => '$', 'exchange_rate' => 1]);
        $this->app->instance('encrypter', new Encrypter(str_repeat('s', 32), 'aes-256-cbc'));
        $this->database = new Capsule($this->app);
        $this->database->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->database->setEventDispatcher(new Dispatcher($this->app));
        $this->database->bootEloquent();
        $this->app->instance('db', $this->database->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->database->getConnection()->getSchemaBuilder());
        $this->database->getConnection()->getSchemaBuilder()->create('addons', function (Blueprint $t) {
            $t->increments('id');
            $t->string('unique_identifier');
            $t->boolean('activated')->default(false);
        });
        $this->database->getConnection()->getSchemaBuilder()->create('users', function (Blueprint $t) {
            $t->integer('id')->primary();
            $t->string('name')->default('Synthetic User');
            $t->string('email')->nullable();
            $t->string('user_type')->default('customer');
            $t->boolean('banned')->default(false);
        });
        $this->database->getConnection()->table('users')->insert([
            ['id' => 11, 'name' => 'Buyer A', 'user_type' => 'customer'],
            ['id' => 22, 'name' => 'Buyer B', 'user_type' => 'customer'],
            ['id' => 33, 'name' => 'Seller 33', 'user_type' => 'seller'],
            ['id' => 44, 'name' => 'Seller 44', 'user_type' => 'seller'],
        ]);
        $schema = $this->database->getConnection()->getSchemaBuilder();
        if (!$schema->hasTable('translations')) {
            $schema->create('translations', function (Blueprint $table) {
                $table->increments('id');
                $table->text('lang');
                $table->text('lang_key');
                $table->text('lang_value');
                $table->timestamps();
            });
        }
        $this->database->getConnection()->getSchemaBuilder()->create('order_details', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('order_id');
            $table->integer('seller_id')->nullable();
            $table->integer('product_id')->nullable();
            $table->integer('variation')->nullable();
            $table->double('price', 20, 2)->default(0);
            $table->double('tax', 20, 2)->default(0);
            $table->double('shipping_cost', 20, 2)->default(0);
            $table->integer('quantity')->default(1);
            $table->string('payment_status')->default('unpaid');
            $table->string('delivery_status')->default('pending');
            $table->string('shipping_type')->nullable();
            $table->integer('pickup_point_id')->nullable();
            $table->integer('product_referral_code')->nullable();
            $table->timestamps();
        });
        $session = new Store('isolated-history-list', new ArraySessionHandler(120));
        $this->app->instance('session', $session);
        $router = $this->app->make('router');
        foreach (['order.re_payment' => 'order/re-payment', 'offline_order_re_payment_modal' => 'offline-order-re-payment-modal', 'product_review_modal' => 'product-review-modal', 'customer.refunds.create' => 'customer/refunds/create/{order}', 'customer.refunds.index' => 'customer/refunds'] as $name => $uri) {
            $router->get($uri, fn () => 'unused')->name($name);
        }
        $router->getRoutes()->refreshNameLookups();
        $this->app->instance('url', new UrlGenerator($router->getRoutes(), Request::create('/')));
        $this->app->instance('routes', $router->getRoutes());
        $this->database->getConnection()->getSchemaBuilder()->create('orders', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('user_id');
            $table->integer('seller_id');
            $table->integer('delivery_viewed')->default(0);
            $table->integer('payment_status_viewed')->default(0);
            $table->string('code');
            $table->string('delivery_status');
            $table->string('payment_status');
            $table->timestamps();
        });
        $this->database->getConnection()->table('orders')->insert([
            ['id' => 101, 'user_id' => 11, 'seller_id' => 33, 'code' => 'BUYER-A', 'delivery_status' => 'delivered', 'payment_status' => 'paid'],
            ['id' => 102, 'user_id' => 11, 'seller_id' => 44, 'code' => 'BUYER-A-SECOND', 'delivery_status' => 'pending', 'payment_status' => 'unpaid'],
            ['id' => 202, 'user_id' => 22, 'seller_id' => 33, 'code' => 'BUYER-B', 'delivery_status' => 'pending', 'payment_status' => 'unpaid'],
        ]);
        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = ['view' => $view, 'data' => $data];
                return new class implements \Illuminate\Contracts\View\View {
                    public function render(): string { return 'recording-history-view'; }
                    public function name(): string { return 'mock'; }
                    public function with($key, $value = null) { return $this; }
                    public function getData(): array { return []; }
                };
            }
        };
        $this->app->instance('view', $this->views);
        $this->controller = new PurchaseHistoryController();
        Order::retrieved(function (Order $order) { $this->loadedOrders[] = $order->id; });
    }

    protected function tearDown(): void
    {
        Order::clearBootedModels();
        Model::unsetConnectionResolver();
        Model::unsetEventDispatcher();
        $this->database->getDatabaseManager()->purge();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
    }

    public static function owners(): array
    {
        return ['buyer A' => [11, 101], 'buyer B' => [22, 202]];
    }

    /** @dataProvider owners */
    public function testOwnerCanViewAndMarkOnlyTheirRequestedOrder(int $buyer, int $id): void
    {
        $this->actor($buyer);
        $others = $this->snapshotExcept($id);
        $response = $this->controller->purchase_history_details(encrypt($id));

        self::assertSame(200, $this->responseStatus($response));
        self::assertSame([$id], $this->loadedOrders);
        if ($response instanceof \Inertia\Response) {
            $ref = new \ReflectionProperty($response, 'props');
            $props = $ref->getValue($response);
            self::assertSame($id, $props['order']['id']);
            self::assertSame($buyer, $props['order']['userId']);
        } else {
            self::assertCount(1, $this->views->calls);
            self::assertSame('frontend.user.order_details_customer', $this->views->calls[0]['view']);
            $displayed = $this->views->calls[0]['data']['order'];
            self::assertSame($id, $displayed->id);
            self::assertSame($buyer, $displayed->user_id);
            self::assertSame(1, $displayed->delivery_viewed);
            self::assertSame(1, $displayed->payment_status_viewed);
        }
        $saved = $this->database->getConnection()->table('orders')->find($id);
        self::assertSame(1, (int) $saved->delivery_viewed);
        self::assertSame(1, (int) $saved->payment_status_viewed);
        self::assertEquals($others, $this->snapshotExcept($id));
    }

    public static function foreignBuyers(): array
    {
        return ['A requesting B' => [11, 202], 'B requesting A' => [22, 101]];
    }

    /** @dataProvider foreignBuyers */
    public function testOtherBuyerCannotReadOrMarkViewed(int $buyer, int $id): void
    {
        $this->actor($buyer, 'customer', false, ['user_id' => $id === 101 ? 11 : 22, 'order_id' => encrypt(101)]);
        $this->assertDenied(encrypt($id), 404);
    }

    public static function deniedPrincipals(): array
    {
        return ['guest' => [null, null, false], 'banned buyer' => [11, 'customer', true], 'seller' => [11, 'seller', false], 'delivery account' => [11, 'delivery_boy', false], 'admin' => [11, 'admin', false], 'staff' => [11, 'staff', false]];
    }

    /** @dataProvider deniedPrincipals */
    public function testDeniedPrincipalCannotReadOrWriteEvenWithOwnerId(?int $id, ?string $type, bool $banned): void
    {
        $this->actor($id, $type, $banned);
        $this->assertDenied(encrypt(101), 403, true);
    }

    public static function invalidIds(): array
    {
        return ['array of IDs' => [[101, 202]], 'null' => [null], 'boolean' => [true], 'float' => [101.5], 'zero' => [0], 'negative' => [-1], 'non-numeric' => ['101 invalid'], 'object' => [(object) ['id' => 101]]];
    }

    /** @dataProvider invalidIds */
    public function testAuthenticatedNonIdPayloadIsRejectedBeforeAnyQuery($payload): void
    {
        $this->actor(11);
        $this->assertDenied(encrypt($payload), 404, true);
    }

    public function testMalformedCiphertextIsNotAnInternalErrorOrDatabaseRead(): void
    {
        $this->actor(11);
        $this->assertDenied('not-a-valid-encrypted-id', 404, true);
    }

    public function testWrongSigningKeyCannotAuthorizeAnId(): void
    {
        $this->actor(11);
        $foreignCipher = new Encrypter(str_repeat('x', 32), 'aes-256-cbc');
        $this->assertDenied($foreignCipher->encrypt(101), 404, true);
    }

    public function testMissingOrderDoesNotRenderOrWrite(): void
    {
        $this->actor(11);
        $this->assertDenied(encrypt(9999), 404);
    }

    public function testNumericStringIdRemainsCompatible(): void
    {
        $this->actor(11);
        $res = $this->controller->purchase_history_details(encrypt('101'));
        self::assertSame(200, $this->responseStatus($res));
        if ($res instanceof \Inertia\Response) {
            $ref = new \ReflectionProperty($res, 'props');
            self::assertSame(101, $ref->getValue($res)['order']['id']);
        } else {
            self::assertSame(101, $this->views->calls[0]['data']['order']->id);
        }
    }

    public function testQueryStringOrderIdCannotOverrideTheRoute(): void
    {
        $this->actor(11, 'customer', false, ['order_id' => encrypt(202)]);
        $res = $this->controller->purchase_history_details(encrypt(101));
        self::assertSame([101], $this->loadedOrders);
        if ($res instanceof \Inertia\Response) {
            $ref = new \ReflectionProperty($res, 'props');
            self::assertSame(101, $ref->getValue($res)['order']['id']);
        } else {
            self::assertSame(101, $this->views->calls[0]['data']['order']->id);
        }
        self::assertSame(0, (int) $this->database->getConnection()->table('orders')->find(202)->delivery_viewed);
    }

    public function testRepeatedOwnViewsStaySuccessful(): void
    {
        $this->actor(11);
        foreach ([1, 2] as $attempt) {
            self::assertSame(200, $this->responseStatus($this->controller->purchase_history_details(encrypt(101))));
        }
        self::assertSame(1, (int) $this->database->getConnection()->table('orders')->find(101)->payment_status_viewed);
    }

    public function testDemoModeAllowsOwnReadWithoutViewedStateWrites(): void
    {
        $this->withDemoMode(function () {
            $this->actor(11);
            $before = $this->snapshot();
            $this->database->getConnection()->enableQueryLog();
            $this->database->getConnection()->flushQueryLog();
            self::assertSame(200, $this->responseStatus($this->controller->purchase_history_details(encrypt(101))));
            foreach ($this->database->getConnection()->getQueryLog() as $query) {
                if (str_contains(strtolower($query['query']), 'translations')) {
                    continue;
                }
                self::assertStringStartsWith('select', strtolower(ltrim($query['query'])));
            }
            self::assertEquals($before, $this->snapshot());
            self::assertSame([101], $this->loadedOrders);
        });
    }

    public function testDemoModeDoesNotBypassOwnership(): void
    {
        $this->withDemoMode(function () {
            $this->actor(22);
            $this->assertDenied(encrypt(101), 404);
        });
    }

    public function testGuestDenialPrecedesDecryption(): void
    {
        $this->actor(null, null);
        $this->assertDenied('not-a-valid-encrypted-id', 403, true);
    }

    /** @dataProvider owners */
    public function testLaravelRouteAllowsTheOwner(int $buyer, int $id): void
    {
        $this->actor($buyer);
        $res = $this->dispatch(encrypt($id));
        self::assertSame(200, $this->responseStatus($res));
        $orderId = null;
        if ($res instanceof \Inertia\Response) {
            $ref = new \ReflectionProperty($res, 'props');
            $props = $ref->getValue($res);
            $orderId = $props['order']['id'] ?? null;
        } elseif (!empty($this->views->calls)) {
            $data = $this->views->calls[0]['data'];
            $orderId = $data['page']['props']['order']['id'] ?? ($data['order']->id ?? null);
        }
        self::assertSame($id, $orderId);
    }

    public function testLaravelRouteDeniesOtherBuyerBeforeViewedStateUpdate(): void
    {
        $this->actor(22);
        $before = $this->snapshot();
        try {
            $this->dispatch(encrypt(101));
            self::fail('Another buyer must not view the order through routing.');
        } catch (ModelNotFoundException $exception) {
            self::assertSame(Order::class, $exception->getModel());
        }
        self::assertSame([], $this->loadedOrders);
        self::assertSame([], $this->views->calls);
        self::assertEquals($before, $this->snapshot());
    }

    public static function purchaseLists(): array
    {
        return ['completed purchases' => ['frontend.user.purchase_history'], 'pending orders' => ['frontend.user.orders.index']];
    }

    /** @dataProvider purchaseLists */
    public function testRenderedListLinksOpenTheSelectedChildOrder(string $view): void
    {
        $this->actor(11);
        $order = Order::findOrFail(101);
        $order->date = 1790000000;
        $order->setRelation('orderDetails', new \Illuminate\Database\Eloquent\Collection([new OrderDetail()]));
        $combined = (new CombinedOrder())->setRawAttributes(['id' => 909, 'user_id' => 11, 'grand_total' => 133, 'order_type' => 'delivery', 'payment_method' => 'cash_on_delivery', 'status' => 'delivered']);
        $combined->setRelation('orders', new \Illuminate\Database\Eloquent\Collection([$order]));
        $rows = new class ([$combined]) extends \Illuminate\Support\Collection {
            public function links(): HtmlString { return new HtmlString(''); }
        };
        $routes = new RouteCollection();
        foreach (['purchase_history.details' => 'purchase_history/details/{id}', 're_order' => 're-order/{id}', 'invoice.download' => 'invoice/{id}', 'purchase_history.destroy' => 'purchase_history/destroy/{id}', 'download_order_receipt' => 'checkout/order-receipt/download/{order}', 'customer.refunds.create' => 'customer/refunds/create/{order}', 'customer.refunds.index' => 'customer/refunds'] as $name => $path) {
            $routes->add(new RouteDefinition('GET', $path, ['as' => $name, 'uses' => fn () => 'unused']));
        }
        $this->app->instance('url', new UrlGenerator($routes, $this->app->make('request')));
        $this->app->instance('session', new Store('isolated-history-list', new ArraySessionHandler(120)));
        $this->app->make('config')->set('app.locale', 'en');
        Cache::swap(new CacheRepository(new ArrayStore()));
        Cache::put('business_settings', collect([(object) ['type' => 'decimal_separator', 'value' => 1], (object) ['type' => 'no_of_decimals', 'value' => 2], (object) ['type' => 'symbol_format', 'value' => 1]]));
        Cache::put('system_default_currency', (object) ['code' => 'USD', 'symbol' => '$', 'exchange_rate' => 1]);
        $schema = $this->database->getConnection()->getSchemaBuilder();
        if (!$schema->hasTable('translations')) {
            $schema->create('translations', function (Blueprint $table) {
                $table->increments('id');
                $table->text('lang');
                $table->text('lang_key');
                $table->text('lang_value');
                $table->timestamps();
            });
        }

        $files = new Filesystem();
        $cache = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bighouz-history-test-'.bin2hex(random_bytes(8));
        $files->makeDirectory($cache.'/views/frontend/layouts', 0755, true);
        // Render real list templates with a minimal layout boundary, without booting the app shell.
        $files->put($cache.'/views/frontend/layouts/user_panel.blade.php', "@yield('panel_content')");
        try {
            $resolver = new EngineResolver();
            $resolver->register('blade', fn () => new CompilerEngine(new BladeCompiler($files, $cache)));
            $views = new ViewFactory($resolver, new FileViewFinder($files, [$cache.'/views', resource_path('views')]), new Dispatcher($this->app));
            $views->setContainer($this->app);
            $views->share('app', $this->app);
            $this->app->instance('view', $views);
            $html = $views->make($view, ['combined_orders' => $rows])->render();
            $dom = new \DOMDocument();
            $oldErrors = libxml_use_internal_errors(true);
            try { $dom->loadHTML($html); } finally { libxml_clear_errors(); libxml_use_internal_errors($oldErrors); }
            $links = (new \DOMXPath($dom))->query('//a[contains(@href, "/purchase_history/details/")]');
            self::assertGreaterThan(0, $links->length);
            $firstCiphertext = null;
            foreach ($links as $link) {
                $href = $link->getAttribute('href');
                $ciphertext = rawurldecode(basename(parse_url($href, PHP_URL_PATH)));
                self::assertSame(101, decrypt($ciphertext));
                self::assertNull(parse_url($href, PHP_URL_QUERY));
                $firstCiphertext ??= $ciphertext;
            }
            $this->app->instance('view', $this->views);
            $dispatched = $this->dispatch($firstCiphertext);
            self::assertSame(200, $this->responseStatus($dispatched));
            $orderId = null;
            if ($dispatched instanceof \Inertia\Response) {
                $ref = new \ReflectionProperty($dispatched, 'props');
                $props = $ref->getValue($dispatched);
                $orderId = $props['order']['id'] ?? null;
            } elseif (!empty($this->views->calls)) {
                $data = $this->views->calls[0]['data'];
                $orderId = $data['page']['props']['order']['id'] ?? ($data['order']->id ?? null);
            }
            self::assertSame(101, $orderId);
        } finally {
            if (dirname(realpath($cache)) !== realpath(sys_get_temp_dir()) || !str_starts_with(basename($cache), 'bighouz-history-test-')) {
                throw new \RuntimeException('Refusing cleanup outside the isolated fixture directory.');
            }
            $files->deleteDirectory($cache);
        }
    }

    private function actor(?int $id, ?string $type = 'customer', bool $banned = false, array $payload = []): void
    {
        $request = Request::create('/purchase_history/details/fixture', 'GET', $payload);
        $user = $id === null ? null : (new User())->setRawAttributes(['id' => $id, 'user_type' => $type, 'banned' => $banned]);
        $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request);
    }

    private function dispatch(string $ciphertext): mixed
    {
        $user = $this->app->make('request')->user();
        $request = Request::create('/purchase_history/details/'.$ciphertext);
        $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request);
        $router = $this->app->make('router');
        $router->get('purchase_history/details/{id}', [PurchaseHistoryController::class, 'purchase_history_details'])->name('purchase_history.details');
        $router->get('customer/refunds/create/{order}', fn () => 'unused')->name('customer.refunds.create');
        $router->get('customer/refunds', fn () => 'unused')->name('customer.refunds.index');
        $router->getRoutes()->refreshNameLookups();
        $this->app->instance('url', new UrlGenerator($router->getRoutes(), $request));

        return $router->dispatch($request);
    }

    private function assertDenied(string $ciphertext, int $status, bool $beforeQuery = false): void
    {
        $before = $this->snapshot();
        $connection = $this->database->getConnection();
        $connection->enableQueryLog();
        $connection->flushQueryLog();
        try {
            $this->controller->purchase_history_details($ciphertext);
            self::fail('Denied access must not render order details.');
        } catch (ModelNotFoundException $exception) {
            self::assertSame(404, $status);
            self::assertSame(Order::class, $exception->getModel());
        } catch (HttpException $exception) {
            self::assertSame($status, $exception->getStatusCode());
        }
        $queries = $connection->getQueryLog();
        if ($beforeQuery) {
            self::assertSame([], $queries);
        } else {
            foreach ($queries as $query) {
                self::assertStringStartsWith('select', strtolower(ltrim($query['query'])));
            }
        }
        self::assertSame([], $this->loadedOrders);
        self::assertSame([], $this->views->calls);
        self::assertEquals($before, $this->snapshot());
    }

    private function snapshot(): array
    {
        return $this->database->getConnection()->table('orders')->orderBy('id')->get()->all();
    }

    private function snapshotExcept(int $id): array
    {
        return $this->database->getConnection()->table('orders')->where('id', '!=', $id)->orderBy('id')->get()->all();
    }

    private function withDemoMode(callable $callback): void
    {
        $savedEnv = $_ENV['DEMO_MODE'] ?? null;
        $savedServer = $_SERVER['DEMO_MODE'] ?? null;
        $savedProcess = getenv('DEMO_MODE');
        $_ENV['DEMO_MODE'] = $_SERVER['DEMO_MODE'] = 'On';
        putenv('DEMO_MODE=On');
        try {
            self::assertSame('On', env('DEMO_MODE'));
            $callback();
        } finally {
            if ($savedEnv === null) { unset($_ENV['DEMO_MODE']); } else { $_ENV['DEMO_MODE'] = $savedEnv; }
            if ($savedServer === null) { unset($_SERVER['DEMO_MODE']); } else { $_SERVER['DEMO_MODE'] = $savedServer; }
            putenv($savedProcess === false ? 'DEMO_MODE' : 'DEMO_MODE='.$savedProcess);
        }
    }

    private function responseStatus($res): int
    {
        return $res instanceof \Inertia\Response ? $res->toResponse(request())->getStatusCode() : $res->getStatusCode();
    }
}
