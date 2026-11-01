<?php

namespace Tests\Isolated;

use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Seller\InvoiceController as SellerInvoiceController;
use App\Http\Controllers\Api\V2\InvoiceController as ApiInvoiceController;
use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Models\Product;
use App\Models\Brand;
use App\Models\Currency;
use App\Services\InvoicePdfRenderer;
use App\Services\OrderDocumentAccess;
use Illuminate\Auth\Access\Gate;
use Illuminate\Auth\RequestGuard;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory as ViewFactory;
use Illuminate\View\FileViewFinder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OrderDocumentAuthorizationTest extends TestCase
{
    private Application $app;
    private Capsule $database;
    private OrderDocumentAccess $documents;
    private InvoicePdfRenderer $pdf;
    private array $loadedPrivateRows = [];

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $this->database = new Capsule($this->app);
        $this->database->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->database->setEventDispatcher(new Dispatcher($this->app));
        $this->database->bootEloquent();
        $this->app->instance('db', $this->database->getDatabaseManager());
        $session = new Store('isolated-invoice', new ArraySessionHandler(120));
        $session->put('currency_code', 'USD');
        $session->put('locale', 'en');
        $this->app->instance('session', $session);
        $gate = new Gate($this->app, fn () => $this->app->make('request')->user());
        $gate->define('view_order_details', fn (User $user) => $user->id === 77);
        $this->app->instance(GateContract::class, $gate);
        $this->createSchema();
        $this->documents = new OrderDocumentAccess();
        $this->pdf = new class extends InvoicePdfRenderer {
            public array $calls = [];
            public function download(CombinedOrder $order, string $view, string $filename): Response
            {
                $this->calls[] = ['document' => $order, 'view' => $view, 'filename' => $filename];
                return new Response('recording-renderer', 200, ['Content-Type' => 'application/pdf']);
            }
        };
        // Stop any legacy render path before it can output bytes or touch a renderer.
        $this->app->instance('view', new class {
            public function make(...$arguments)
            {
                throw new \RuntimeException('Legacy render reached before the authorized renderer boundary.');
            }
        });
        CombinedOrder::retrieved(function ($row) { $this->loadedPrivateRows[] = ['combined', $row->id]; });
        Order::retrieved(function ($row) { $this->loadedPrivateRows[] = ['order', $row->id]; });
        OrderDetail::retrieved(function ($row) { $this->loadedPrivateRows[] = ['detail', $row->id]; });
    }

    protected function tearDown(): void
    {
        CombinedOrder::clearBootedModels();
        Model::unsetConnectionResolver();
        Model::unsetEventDispatcher();
        $this->database->getDatabaseManager()->purge();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
    }

    public static function endpoints(): array
    {
        return ['web invoice' => ['web', 101], 'checkout receipt' => ['receipt', 101], 'seller invoice' => ['seller', 1001], 'API invoice' => ['api', 1001]];
    }

    /** @dataProvider endpoints */
    public function testGuestIsRejectedBeforeAnyQueryOrRenderer(string $endpoint, int $id): void
    {
        $this->actor(null, null);
        $this->assertDenied($endpoint, $id, true);
    }

    /** @dataProvider endpoints */
    public function testForeignAccountCannotLoadPrivateRowsOrRender(string $endpoint, int $id): void
    {
        $this->actor($endpoint === 'seller' ? 66 : 2, $endpoint === 'seller' ? 'seller' : 'customer');
        $this->assertDenied($endpoint, $id);
    }

    /** @dataProvider endpoints */
    public function testBannedPrincipalCannotRenderEvenWithOwnership(string $endpoint, int $id): void
    {
        $this->actor($endpoint === 'seller' ? 11 : 1, $endpoint === 'seller' ? 'seller' : 'customer', true);
        $this->assertDenied($endpoint, $id, true);
    }

    /** @dataProvider endpoints */
    public function testAuthorizedOwnerReachesRendererWithCorrectOrderScope(string $endpoint, int $id): void
    {
        $this->actor($endpoint === 'seller' ? 11 : 1, $endpoint === 'seller' ? 'seller' : 'customer');
        $response = $this->invoke($endpoint, $id);
        self::assertSame(200, $response->getStatusCode());
        self::assertCount(1, $this->pdf->calls);
        $call = $this->pdf->calls[0];
        self::assertSame(101, $call['document']->id);
        self::assertEquals(in_array($endpoint, ['seller', 'api'], true) ? [1001] : [1001, 1002], $call['document']->orders->pluck('id')->all());
        self::assertSame($endpoint === 'seller' ? 'seller.invoices.invoice' : 'backend.invoices.invoice', $call['view']);
    }

    public static function privilegedEndpoints(): array
    {
        return ['web admin' => ['web', 101, 99, 'admin'], 'web staff' => ['web', 101, 77, 'staff'], 'receipt admin' => ['receipt', 101, 99, 'admin'], 'receipt staff' => ['receipt', 101, 77, 'staff'], 'API admin' => ['api', 1001, 99, 'admin'], 'API staff' => ['api', 1001, 77, 'staff']];
    }

    /** @dataProvider privilegedEndpoints */
    public function testAuthorizedStaffAndAdminCanRender(string $endpoint, int $id, int $userId, string $type): void
    {
        $this->actor($userId, $type);
        self::assertSame(200, $this->invoke($endpoint, $id)->getStatusCode());
        self::assertCount(1, $this->pdf->calls);
    }

    /** @dataProvider endpoints */
    public function testStaffWithoutOrderPermissionCannotReadOthersDocuments(string $endpoint, int $id): void
    {
        $this->actor(78, 'staff');
        $this->assertDenied($endpoint, $id, $endpoint === 'seller');
    }

    public function testSellerCannotDownloadBuyersCombinedDocumentFromTheirChildOrder(): void
    {
        $this->actor(11, 'seller');
        $this->assertDenied('web', 101);
    }

    public function testSellerMayDownloadTheirOwnPurchaseAsBuyer(): void
    {
        $this->actor(11, 'seller');
        self::assertSame(200, $this->invoke('web', 103)->getStatusCode());
        self::assertSame(103, $this->pdf->calls[0]['document']->id);
    }

    public function testAPISellerReceivesOnlyRequestedSellerOrder(): void
    {
        $this->actor(11, 'seller');
        self::assertSame(200, $this->invoke('api', 1001)->getStatusCode());
        self::assertEquals([1001], $this->pdf->calls[0]['document']->orders->pluck('id')->all());
        self::assertNotContains(['order', 1002], $this->loadedPrivateRows);
        self::assertNotContains(['detail', 5002], $this->loadedPrivateRows);
        self::assertEquals([5001], $this->pdf->calls[0]['document']->orders->first()->orderDetails->pluck('id')->all());
    }

    public static function sellerLineGrants(): array
    {
        return ['legacy seller' => [11, null, [5001]], 'store seller' => [22, 'store_partner', [5002]], 'brand source' => [33, 'brand_partner', [5001]], 'reseller source' => [44, 'seller_partner', [5002]]];
    }

    /** @dataProvider sellerLineGrants */
    public function testSellerPartnerRightsExposeOnlyTheirLines(int $id, ?string $sellerType, array $expectedLines): void
    {
        $this->actor($id, 'seller', false, $sellerType);
        self::assertSame(200, $this->invoke('seller', 1001)->getStatusCode());
        $document = $this->pdf->calls[0]['document'];
        self::assertEquals([1001], $document->orders->pluck('id')->all());
        self::assertEquals($expectedLines, $document->orders->first()->orderDetails->pluck('id')->all());
        self::assertNotContains(['order', 1002], $this->loadedPrivateRows);
        foreach (array_diff([5001, 5002], $expectedLines) as $privateLine) {
            self::assertNotContains(['detail', $privateLine], $this->loadedPrivateRows);
        }
    }

    public function testStorePartnerCannotUseSourceOnlyGrant(): void
    {
        $this->actor(33, 'seller', false, 'store_partner');
        $this->assertDenied('seller', 1001);
    }

    public function testBrandPartnerCannotUseSellingOnlyGrant(): void
    {
        $this->actor(11, 'seller', false, 'brand_partner');
        $this->assertDenied('seller', 1001);
    }

    /** @dataProvider endpoints */
    public function testMissingDocumentNeverReachesRenderer(string $endpoint, int $id): void
    {
        $this->actor($endpoint === 'seller' ? 11 : 1, $endpoint === 'seller' ? 'seller' : 'customer');
        $this->assertDenied($endpoint, 9999);
    }

    public function testRealRendererProducesAPrivatePDFResponse(): void
    {
        $this->app->instance('view', new class {
            public function make(...$arguments)
            {
                return new class { public function render(): string { return '<html><body style="font-family:Helvetica">Synthetic authorized invoice</body></html>'; } };
            }
        });
        $response = (new InvoicePdfRenderer())->download(new CombinedOrder(), 'synthetic-fixture', 'order-101.pdf');
        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('%PDF-', $response->getContent());
        self::assertSame('application/pdf', $response->headers->get('Content-Type'));
        self::assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        self::assertStringContainsString('order-101.pdf', $response->headers->get('Content-Disposition'));
        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function testLogoUsesOnlyCanonicalFilesInsidePublicDirectory(): void
    {
        $this->database->getConnection()->table('uploads')->insert([
            ['id' => 1, 'file_name' => 'assets/img/placeholder.jpg', 'external_link' => null],
            ['id' => 2, 'file_name' => '../composer.json', 'external_link' => null],
            ['id' => 3, 'file_name' => 'assets/img/placeholder.jpg', 'external_link' => 'https://example.test/logo.png'],
        ]);
        $renderer = new InvoicePdfRenderer();
        self::assertSame(realpath(public_path('assets/img/placeholder.jpg')), $renderer->localLogo(1));
        self::assertSame(public_path('assets/img/placeholder.jpg'), $renderer->localLogo(2));
        self::assertSame(public_path('assets/img/placeholder.jpg'), $renderer->localLogo(3));
        self::assertSame(public_path('assets/img/placeholder.jpg'), $renderer->localLogo(null));
    }

    /** @dataProvider endpoints */
    public function testLaravelRouterInjectsDependenciesForEachDownloadRoute(string $endpoint, int $id): void
    {
        $this->actor($endpoint === 'seller' ? 11 : 1, $endpoint === 'seller' ? 'seller' : 'customer');
        self::assertSame(200, $this->dispatch($endpoint, $id)->getStatusCode());
        self::assertCount(1, $this->pdf->calls);
    }

    /** @dataProvider endpoints */
    public function testGuestCannotBypassChecksThroughPublicRouting(string $endpoint, int $id): void
    {
        $this->actor(null, null);
        try {
            $this->dispatch($endpoint, $id);
            self::fail('The controller must guard the document without relying on route middleware.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        }
        self::assertSame([], $this->loadedPrivateRows);
        self::assertSame([], $this->pdf->calls);
    }

    public function testInconsistentBuyerLinkCannotExposeAnotherCombinedOrder(): void
    {
        $this->database->getConnection()->table('orders')->where('id', 1001)->update(['combined_order_id' => 102]);
        $this->actor(1, 'customer');
        try {
            $this->invoke('api', 1001);
            self::fail('An inconsistent buyer link must not expose another buyer header.');
        } catch (ModelNotFoundException $exception) {
            self::assertSame(CombinedOrder::class, $exception->getModel());
        }
        self::assertNotContains(['combined', 102], $this->loadedPrivateRows);
        self::assertSame([], $this->pdf->calls);
    }

    /** @dataProvider endpoints */
    public function testActualBladeAndPDFRenderOnlyAuthorizedFixtureLines(string $endpoint, int $id): void
    {
        $this->actor($endpoint === 'seller' ? 11 : 1, $endpoint === 'seller' ? 'seller' : 'customer');
        $this->invoke($endpoint, $id);
        $call = $this->pdf->calls[0];
        $document = $call['document'];
        $document->shipping_address = json_encode(array_fill_keys(['name', 'address', 'landmark', 'area', 'city', 'country', 'postal_code', 'phone'], 'Synthetic'));
        $document->order_type = 'delivery';
        $document->created_at = '2026-10-25 10:00:00';
        $document->payment_method = 'cash_on_delivery';
        $document->payment_status = 'unpaid';
        $document->setRelation('user', (new User())->setRawAttributes(['id' => 1, 'name' => 'Synthetic Buyer', 'email' => 'buyer@example.test', 'phone' => '000000']));
        foreach ($document->orders as $order) {
            foreach ($order->orderDetails as $detail) {
                $detail->forceFill(['quantity' => 1, 'price' => 125, 'tax' => 8, 'shipping_cost' => 5, 'admin_profit_amount' => 5, 'source_seller_profit_amount' => 20, 'item_enc_skin' => 'FIXTURE']);
                $product = (new Product())->setRawAttributes(['name' => 'Panel-'.$detail->id, 'est_shipping_days' => 2]);
                $product->setRelation('brand', (new Brand())->setRawAttributes(['name' => 'Synthetic Brand']));
                $detail->setRelation('product', $product);
            }
        }
        $request = $this->app->make('request');
        $this->app->instance('url', new UrlGenerator(new RouteCollection(), $request));
        $this->app->instance('auth', new RequestGuard(fn () => $request->user(), $request));
        Cache::swap(new CacheRepository(new ArrayStore()));
        Cache::put('business_settings', collect([
            (object) ['type' => 'decimal_separator', 'value' => 1],
            (object) ['type' => 'no_of_decimals', 'value' => 2],
            (object) ['type' => 'symbol_format', 'value' => 1],
        ]));
        Cache::put('system_default_currency', (new Currency())->setRawAttributes(['code' => 'USD', 'symbol' => '$', 'exchange_rate' => 1]));

        $files = new Filesystem();
        $cache = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bighouz-invoice-test-'.bin2hex(random_bytes(8));
        $files->makeDirectory($cache);
        try {
            $resolver = new EngineResolver();
            $resolver->register('blade', fn () => new CompilerEngine(new BladeCompiler($files, $cache)));
            $views = new ViewFactory($resolver, new FileViewFinder($files, [resource_path('views')]), new Dispatcher($this->app));
            $views->setContainer($this->app);
            $views->share('app', $this->app);
            $this->app->instance('view', $views);
            $html = $views->make($call['view'], ['order' => $document])->render();
            self::assertStringContainsString('Panel-5001', $html);
            if ($endpoint === 'seller') {
                self::assertStringNotContainsString('Panel-5002', $html);
            } else {
                self::assertStringContainsString('Panel-5002', $html);
            }
            if (in_array($endpoint, ['web', 'receipt'], true)) {
                self::assertStringContainsString('Panel-5003', $html);
            } else {
                self::assertStringNotContainsString('Panel-5003', $html);
            }
            $response = (new InvoicePdfRenderer())->download($document, $call['view'], $call['filename']);
            self::assertStringStartsWith('%PDF-', $response->getContent());
        } finally {
            // Only remove the exact temporary directory created above.
            if (dirname(realpath($cache)) !== realpath(sys_get_temp_dir()) || !str_starts_with(basename($cache), 'bighouz-invoice-test-')) {
                throw new \RuntimeException('Refusing cleanup outside the isolated fixture directory.');
            }
            $files->deleteDirectory($cache);
        }
    }

    private function actor(?int $id, ?string $type, bool $banned = false, ?string $sellerType = null): void
    {
        $request = Request::create('/invoice/101', 'GET', ['user_id' => 1, 'seller_id' => 11]);
        $request->headers->set('Currency-Code', 'USD');
        $request->headers->set('App-Language', 'en');
        $user = $id === null ? null : (new User())->setRawAttributes(['id' => $id, 'user_type' => $type, 'banned' => $banned, 'seller_type' => $sellerType]);
        $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request);
    }

    private function invoke(string $endpoint, int $id)
    {
        return match ($endpoint) {
            'web' => (new InvoiceController())->invoice_download($id, $this->documents, $this->pdf),
            'receipt' => (new CheckoutController())->downloadOrderReceipt($id, $this->documents, $this->pdf),
            'seller' => (new SellerInvoiceController())->invoice_download($id, $this->documents, $this->pdf),
            'api' => (new ApiInvoiceController())->invoice_download($id, $this->documents, $this->pdf),
        };
    }

    private function dispatch(string $endpoint, int $id): Response
    {
        [$pattern, $controller, $method] = match ($endpoint) {
            'web' => ['invoice/{order_id}', InvoiceController::class, 'invoice_download'],
            'receipt' => ['checkout/order-receipt/download/{order}', CheckoutController::class, 'downloadOrderReceipt'],
            'seller' => ['seller/invoice/{order_id}', SellerInvoiceController::class, 'invoice_download'],
            'api' => ['api/v2/invoice/download/{id}', ApiInvoiceController::class, 'invoice_download'],
        };
        $user = $this->app->make('request')->user();
        $request = Request::create('/'.preg_replace('/\{[^}]+\}/', (string) $id, $pattern));
        $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request);
        $this->app->instance(OrderDocumentAccess::class, $this->documents);
        $this->app->instance(InvoicePdfRenderer::class, $this->pdf);
        $router = $this->app->make('router');
        $router->get($pattern, [$controller, $method]);

        return $router->dispatch($request);
    }

    private function assertDenied(string $endpoint, int $id, bool $beforeQuery = false): void
    {
        $before = $this->snapshot();
        $connection = $this->database->getConnection();
        $connection->enableQueryLog();
        $connection->flushQueryLog();
        try {
            $this->invoke($endpoint, $id);
            self::fail('Unauthorized or missing documents must not render.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        } catch (ModelNotFoundException $exception) {
            self::assertContains($exception->getModel(), [CombinedOrder::class, Order::class]);
        }
        if ($beforeQuery) {
            self::assertSame([], $connection->getQueryLog());
        }
        self::assertSame([], $this->loadedPrivateRows);
        self::assertSame([], $this->pdf->calls);
        self::assertEquals($before, $this->snapshot());
    }

    private function snapshot(): array
    {
        return [$this->database->getConnection()->table('combined_orders')->orderBy('id')->get()->all(), $this->database->getConnection()->table('orders')->orderBy('id')->get()->all(), $this->database->getConnection()->table('order_details')->orderBy('id')->get()->all()];
    }

    private function createSchema(): void
    {
        $schema = $this->database->getConnection()->getSchemaBuilder();
        $schema->create('combined_orders', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('user_id');
        });
        $schema->create('orders', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('user_id');
            $table->integer('seller_id');
            $table->integer('combined_order_id');
            $table->string('code');
        });
        $schema->create('languages', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->string('code');
            $table->boolean('rtl');
        });
        $schema->create('order_details', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('order_id');
            $table->integer('seller_id');
            $table->integer('source_seller_id');
        });
        $schema->create('uploads', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->text('file_name')->nullable();
            $table->text('external_link')->nullable();
            $table->softDeletes();
        });
        $connection = $this->database->getConnection();
        $connection->table('languages')->insert(['id' => 1, 'code' => 'en', 'rtl' => false]);
        $connection->table('combined_orders')->insert([['id' => 101, 'user_id' => 1], ['id' => 102, 'user_id' => 2], ['id' => 103, 'user_id' => 11]]);
        $connection->table('orders')->insert([
            ['id' => 1001, 'user_id' => 1, 'seller_id' => 11, 'combined_order_id' => 101, 'code' => 'A-1001'],
            ['id' => 1002, 'user_id' => 1, 'seller_id' => 22, 'combined_order_id' => 101, 'code' => 'A-1002'],
            ['id' => 2001, 'user_id' => 2, 'seller_id' => 22, 'combined_order_id' => 102, 'code' => 'B-2001'],
        ]);
        $connection->table('order_details')->insert([
            ['id' => 5001, 'order_id' => 1001, 'seller_id' => 11, 'source_seller_id' => 33],
            ['id' => 5002, 'order_id' => 1001, 'seller_id' => 22, 'source_seller_id' => 44],
            ['id' => 5003, 'order_id' => 1002, 'seller_id' => 22, 'source_seller_id' => 33],
            ['id' => 6001, 'order_id' => 2001, 'seller_id' => 22, 'source_seller_id' => 55],
        ]);
    }
}
