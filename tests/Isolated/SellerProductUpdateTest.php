<?php

namespace Tests\Isolated;

use App\Http\Controllers\Seller\ProductController;
use App\Http\Requests\ProductRequest;
use App\Http\Requests\SellerProductUpdateRequest;
use App\Models\Product;
use App\Models\User;
use App\Services\FrequentlyBoughtProductService;
use App\Services\ProductFlashDealService;
use App\Services\ProductService;
use App\Services\ProductStockService;
use App\Services\ProductTaxService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Config\Repository as Config;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Providers\FormRequestServiceProvider;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Redirector;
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
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Laracasts\Flash\FlashNotifier;
use Laracasts\Flash\LaravelSessionStore;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Real controller/services and SQLite relations; no full application bootstrap. */
class SellerProductUpdateTest extends TestCase
{
    private Application $app;
    private Capsule $database;
    private ProductController $controller;
    private object $console;
    private Store $session;
    private string|false $previousDefaultLanguage = false;

    protected function setUp(): void
    {
        $this->previousDefaultLanguage = getenv('DEFAULT_LANGUAGE');
        putenv('DEFAULT_LANGUAGE=en');
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Config(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $this->database = new Capsule($this->app);
        $this->database->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->database->setEventDispatcher(new Dispatcher($this->app));
        $this->database->bootEloquent();
        $this->app->instance('db', $this->database->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->database->getConnection()->getSchemaBuilder());
        Cache::swap(new Repository(new ArrayStore()));
        $this->console = new class {
            public array $commands = [];
            public function call($command): int
            {
                $this->commands[] = $command;
                return 0;
            }
        };
        Artisan::swap($this->console);
        $this->session = new Store('isolated-update', new ArraySessionHandler(120));
        $this->app->instance('session', $this->session);
        $this->app->instance('flash', new FlashNotifier(new LaravelSessionStore($this->session)));
        $this->app->instance(ValidationFactory::class, new Factory(new Translator(new ArrayLoader(), 'en'), $this->app));
        $this->createSchema();
        $connection = $this->database->getConnection();
        foreach ([[101, 11], [202, 22]] as [$id, $owner]) {
            $connection->table('products')->insert([
                'id' => $id, 'user_id' => $owner, 'added_by' => 'seller',
                'name' => "Original $id", 'slug' => "original-$id", 'category_id' => 1,
            ]);
            $connection->table('product_categories')->insert(['product_id' => $id, 'category_id' => 1]);
            $connection->table('product_stocks')->insert(['product_id' => $id, 'sku' => "OLD-$id", 'qty' => 3, 'price' => 10]);
            $connection->table('product_taxes')->insert(['product_id' => $id, 'tax_id' => 1, 'tax' => 5, 'tax_type' => 'percent']);
            $connection->table('frequently_bought_products')->insert(['product_id' => $id, 'frequently_bought_product_id' => 303]);
            $connection->table('product_translations')->insert(['product_id' => $id, 'lang' => 'en', 'name' => "Original $id"]);
        }
        $this->controller = new ProductController(new ProductService(), new ProductTaxService(), new ProductFlashDealService(), new ProductStockService(), new FrequentlyBoughtProductService());
    }

    protected function tearDown(): void
    {
        if ($this->previousDefaultLanguage === false) putenv('DEFAULT_LANGUAGE');
        else putenv('DEFAULT_LANGUAGE='.$this->previousDefaultLanguage);
        Product::clearBootedModels();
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
        return ['seller A' => [11, 101, 202], 'seller B' => [22, 202, 101]];
    }

    /** @dataProvider owners */
    public function testOwnerUpdatesRealProductRelationsWithoutChangingTheOtherSeller(int $owner, int $id, int $otherId): void
    {
        $beforeOther = $this->snapshot($otherId);
        $product = Product::findOrFail($id);
        $request = $this->request($owner, 'seller', $product);
        $request->validateResolved();
        $response = $this->controller->update($request, $product);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('http://localhost/seller/products', $response->getTargetUrl());
        $row = $this->database->getConnection()->table('products')->find($id);
        self::assertSame('Updated panel', $row->name);
        self::assertSame($owner, (int) $row->user_id);
        self::assertSame('seller', $row->added_by);
        self::assertEquals($beforeOther, $this->snapshot($otherId));
        self::assertEquals([2], $this->table('product_categories')->where('product_id', $id)->pluck('category_id')->all());
        $stock = $this->table('product_stocks')->where('product_id', $id)->sole();
        self::assertSame('NEW-SKU', $stock->sku);
        self::assertSame(7, (int) $stock->qty);
        self::assertEquals(125, $stock->price);
        $tax = $this->table('product_taxes')->where('product_id', $id)->sole();
        self::assertSame(2, (int) $tax->tax_id);
        self::assertEquals(8, $tax->tax);
        self::assertEquals([404], $this->table('frequently_bought_products')->where('product_id', $id)->pluck('frequently_bought_product_id')->all());
        self::assertSame('Updated panel', $this->table('product_translations')->where('product_id', $id)->where('lang', 'en')->sole()->name);
        self::assertSame(['view:clear', 'cache:clear'], $this->console->commands);
    }

    /** @dataProvider deniedPrincipals */
    public function testControllerDeniesPrincipalBeforeWritesEvenWithoutFormRequestResolution(?int $id, ?string $type, bool $banned): void
    {
        $product = Product::findOrFail(101);
        $before = $this->snapshot();
        $request = $this->request($id, $type, $product, [], $banned);
        $this->database->getConnection()->enableQueryLog();
        $this->database->getConnection()->flushQueryLog();

        try {
            $this->controller->update($request, $product);
            self::fail('Unauthorized update must be denied.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        }
        self::assertSame([], $this->database->getConnection()->getQueryLog());
        self::assertEquals($before, $this->snapshot());
        self::assertSame([], $this->console->commands);
        self::assertSame([], $this->app->make('flash')->messages->all());
    }

    public static function deniedPrincipals(): array
    {
        return ['guest' => [null, null, false], 'other seller' => [22, 'seller', false], 'buyer' => [11, 'customer', false], 'admin' => [11, 'admin', false], 'banned seller' => [11, 'seller', true]];
    }

    /** @dataProvider deniedPrincipals */
    public function testAuthorizationPrecedesValidationForDeniedPrincipal(?int $id, ?string $type, bool $banned): void
    {
        $product = Product::findOrFail(101);
        $before = $this->snapshot();
        $request = $this->request($id, $type, $product, ['name' => null, 'category_ids' => null], $banned);
        $this->expectException(AuthorizationException::class);
        try {
            $request->validateResolved();
        } finally {
            self::assertEquals($before, $this->snapshot());
            self::assertSame([], $this->console->commands);
        }
    }

    public function testOwnerCannotTransferOwnershipOrRewritePrimaryIdentity(): void
    {
        $product = Product::findOrFail(101);
        $request = $this->request(11, 'seller', $product, ['id' => 909, 'user_id' => 22, 'added_by' => 'admin', 'seller_id' => 22, 'product_id' => 202]);
        $request->validateResolved();
        $beforeOther = $this->snapshot(202);
        $this->controller->update($request, $product);

        self::assertSame(0, $this->table('products')->where('id', 909)->count());
        $saved = $this->table('products')->find(101);
        self::assertNotNull($saved);
        self::assertSame(11, (int) $saved->user_id);
        self::assertSame('seller', $saved->added_by);
        self::assertSame('Updated panel', $saved->name);
        self::assertEquals($beforeOther, $this->snapshot(202));
    }

    public function testOwnerStillReceivesValidationErrorsBeforeControllerWrites(): void
    {
        $before = $this->snapshot();
        $request = $this->request(11, 'seller', Product::findOrFail(101), ['name' => null]);
        try {
            $request->validateResolved();
            self::fail('Existing required-name validation must be retained.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('name', $exception->errors());
        }
        self::assertEquals($before, $this->snapshot());
    }

    public function testSharedProductRequestIsUnchangedForOtherControllers(): void
    {
        self::assertTrue((new ProductRequest())->authorize());
    }

    public function testFailedStockReplacementRollsBackProductAndAllRelations(): void
    {
        $product = Product::findOrFail(101);
        $before = $this->snapshot();
        $request = $this->request(11, 'seller', $product);
        $request->validateResolved();
        $this->database->getConnection()->unprepared("CREATE TRIGGER reject_stock_insert BEFORE INSERT ON product_stocks BEGIN SELECT RAISE(ABORT, 'fixture stock rejection'); END;");

        try {
            $this->controller->update($request, $product);
            self::fail('The injected stock failure must propagate.');
        } catch (QueryException $exception) {
            self::assertStringContainsString('fixture stock rejection', $exception->getMessage());
        }
        self::assertEquals($before, $this->snapshot());
        self::assertSame([], $this->console->commands);
        self::assertSame([], $this->app->make('flash')->messages->all());
        self::assertSame(0, $this->database->getConnection()->transactionLevel());
    }

    public function testRequestRequiresAPersistedBoundProduct(): void
    {
        $product = new Product();
        $product->setRawAttributes(['id' => 101, 'user_id' => 11]);
        self::assertFalse($this->request(11, 'seller', $product)->authorize());
        $request = $this->request(11, 'seller', Product::findOrFail(101));
        $request->route()->setParameter('product', '101');
        self::assertFalse($request->authorize());
    }

    public function testControllerChecksTheActualProductArgument(): void
    {
        $request = $this->request(11, 'seller', Product::findOrFail(101));
        $request->validateResolved();
        $before = $this->snapshot();
        try {
            $this->controller->update($request, Product::findOrFail(202));
            self::fail('An owned bound route must not authorize a different product argument.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        }
        self::assertEquals($before, $this->snapshot());
    }

    public function testRouterResolvesTheSellerRequestAndUpdatesOwnedProduct(): void
    {
        $request = $this->request(11, 'seller', Product::findOrFail(101));
        $response = $this->dispatch($request);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('Updated panel', $this->table('products')->find(101)->name);
        self::assertSame('NEW-SKU', $this->table('product_stocks')->where('product_id', 101)->sole()->sku);
    }

    public function testRouterRejectsCrossSellerBeforeInvalidPayloadValidation(): void
    {
        $request = $this->request(22, 'seller', Product::findOrFail(101), ['name' => null, 'category_ids' => null]);
        $before = $this->snapshot();
        try {
            $this->dispatch($request);
            self::fail('Routing must resolve the ownership-aware request before validation.');
        } catch (AuthorizationException $exception) {
            self::assertTrue($exception->toResponse()->denied());
        }
        self::assertEquals($before, $this->snapshot());
        self::assertSame([], $this->console->commands);
    }

    private function dispatch(SellerProductUpdateRequest $request): \Symfony\Component\HttpFoundation\Response
    {
        (new FormRequestServiceProvider($this->app))->boot();
        $this->app->instance(ProductController::class, $this->controller);
        $router = $this->app->make('router');
        $router->post('seller/products/update/{product}', [ProductController::class, 'update'])
            ->name('seller.products.update')->middleware(SubstituteBindings::class);

        return $router->dispatch($request);
    }

    private function request(?int $id, ?string $type, Product $product, array $overrides = [], bool $banned = false): SellerProductUpdateRequest
    {
        $request = SellerProductUpdateRequest::create('http://localhost/seller/products/update/'.$product->id, 'POST', array_replace([
            'name' => 'Updated panel', 'category_ids' => [2], 'category_id' => 2,
            'unit' => 'piece', 'unit_price' => 125, 'current_stock' => 7, 'sku' => 'NEW-SKU',
            'slug' => 'updated-panel', 'tags' => [null], 'date_range' => null,
            'description' => 'Updated description', 'short_description' => 'Updated summary',
            'meta_title' => null, 'meta_description' => null, 'meta_img' => null, 'thumbnail_img' => null,
            'lang' => 'en', 'tax_id' => [2], 'tax' => [8], 'tax_type' => ['percent'],
            'frequently_bought_selection_type' => 'product', 'fq_bought_product_ids' => [404],
        ], $overrides));
        $request->headers->set('referer', 'http://localhost/seller/products');
        $user = $id === null ? null : (new User())->setRawAttributes(['id' => $id, 'user_type' => $type, 'banned' => $banned]);
        $request->setUserResolver(fn () => $user);
        $route = new Route('POST', 'seller/products/update/{product}', ['as' => 'seller.products.update', 'uses' => ProductController::class.'@update']);
        $route->bind($request);
        $route->setParameter('product', $product);
        $request->setRouteResolver(fn () => $route);
        $request->setContainer($this->app);
        $request->setLaravelSession($this->session);
        $redirector = new Redirector(new UrlGenerator(new RouteCollection(), $request));
        $redirector->setSession($this->session);
        $request->setRedirector($redirector);
        $this->app->instance('redirect', $redirector);
        $this->app->instance('request', $request);

        return $request;
    }

    private function createSchema(): void
    {
        $schema = $this->database->getConnection()->getSchemaBuilder();
        $schema->create('products', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('user_id');
            foreach (['added_by', 'name', 'slug', 'unit', 'description', 'short_description', 'tags', 'meta_title', 'meta_description', 'meta_img', 'thumbnail_img', 'frequently_bought_selection_type', 'colors', 'choice_options', 'attributes'] as $column) {
                $table->text($column)->nullable();
            }
            foreach (['category_id', 'unit_price', 'current_stock', 'is_quantity_multiplied', 'cash_on_delivery', 'featured', 'todays_deal', 'has_warranty', 'approved', 'commission', 'shipping_cost', 'discount_start_date', 'discount_end_date'] as $column) {
                $table->decimal($column)->nullable();
            }
            $table->timestamps();
        });
        $schema->create('product_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('product_id');
            $table->integer('category_id');
        });
        foreach (['product_stocks' => ['sku', 'variant', 'price', 'qty'], 'product_taxes' => ['tax_id', 'tax', 'tax_type'], 'product_translations' => ['lang', 'name', 'unit', 'description']] as $name => $columns) {
            $schema->create($name, function (Blueprint $table) use ($columns) {
                $table->increments('id');
                $table->integer('product_id');
                foreach ($columns as $column) {
                    $table->text($column)->nullable();
                }
                $table->timestamps();
            });
        }
        $schema->create('frequently_bought_products', function (Blueprint $table) {
            $table->integer('product_id');
            $table->integer('frequently_bought_product_id')->nullable();
            $table->integer('category_id')->nullable();
        });
        $schema->create('addons', function (Blueprint $table) {
            $table->increments('id');
            $table->string('unique_identifier');
            $table->boolean('activated');
        });
        $schema->create('translations', function (Blueprint $table) {
            $table->increments('id');
            $table->text('lang');
            $table->text('lang_key');
            $table->text('lang_value');
            $table->timestamps();
        });
    }

    private function table(string $name): \Illuminate\Database\Query\Builder
    {
        return $this->database->getConnection()->table($name);
    }

    private function snapshot(?int $productId = null): array
    {
        $snapshot = [];
        foreach (['products', 'product_categories', 'product_stocks', 'product_taxes', 'frequently_bought_products', 'product_translations'] as $name) {
            $query = $this->table($name);
            if ($productId !== null) {
                $query->where($name === 'products' ? 'id' : 'product_id', $productId);
            }
            $snapshot[$name] = $query->orderBy($name === 'products' ? 'id' : 'product_id')->get()->all();
        }
        return $snapshot;
    }
}
