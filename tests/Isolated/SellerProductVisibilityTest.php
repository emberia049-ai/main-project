<?php

namespace Tests\Isolated;

use App\Http\Controllers\Seller\ProductController;
use App\Models\Product;
use App\Models\User;
use App\Services\FrequentlyBoughtProductService;
use App\Services\ProductFlashDealService;
use App\Services\ProductService;
use App\Services\ProductStockService;
use App\Services\ProductTaxService;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Config\Repository as Config;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * AUD-02 / IMP-01: real controller and Eloquent, synthetic in-memory rows.
 * Console cache clearing is a recording fake; no kernel or providers boot.
 */
class SellerProductVisibilityTest extends TestCase
{
    private Application $app;
    private Capsule $database;
    private ProductController $controller;
    private object $console;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Config());
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->database = new Capsule($this->app);
        $this->database->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $this->database->setEventDispatcher(new Dispatcher($this->app));
        $this->database->bootEloquent();
        $this->app->instance('db', $this->database->getDatabaseManager());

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

        $schema = $this->database->getConnection()->getSchemaBuilder();
        $schema->create('products', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('thumbnail_img')->nullable();
            $table->boolean('published')->default(false);
            $table->boolean('seller_featured')->default(false);
            $table->timestamps();
        });
        $schema->create('addons', function (Blueprint $table) {
            $table->increments('id');
            $table->string('unique_identifier');
            $table->boolean('activated');
        });
        $this->database->getConnection()->table('products')->insert([
            ['id' => 101, 'user_id' => 11],
            ['id' => 202, 'user_id' => 22],
        ]);

        $this->controller = new ProductController(
            new ProductService(),
            new ProductTaxService(),
            new ProductFlashDealService(),
            new ProductStockService(),
            new FrequentlyBoughtProductService()
        );
    }

    protected function tearDown(): void
    {
        Product::clearBootedModels();
        Model::unsetConnectionResolver();
        Model::unsetEventDispatcher();
        $this->database->getDatabaseManager()->purge();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        parent::tearDown();
    }

    public static function visibilityActions(): array
    {
        return [
            'publish' => ['updatePublished', 'published'],
            'feature' => ['updateFeatured', 'seller_featured'],
        ];
    }

    /** @dataProvider visibilityActions */
    public function testOwnerCanEnableAndDisableOnlyTheirOwnProduct(string $action, string $column): void
    {
        foreach ([[11, 101, 202], [22, 202, 101]] as [$seller, $ownedId, $otherId]) {
            foreach ([1, 0] as $status) {
                $result = $this->controller->$action($this->request($seller, 'seller', $ownedId, $status));

                self::assertSame(1, $result);
                self::assertSame($status, (int) $this->row($ownedId)->$column);
                self::assertSame(0, (int) $this->row($otherId)->$column);
                $otherColumn = $column === 'published' ? 'seller_featured' : 'published';
                self::assertSame(0, (int) $this->row($ownedId)->$otherColumn);
            }
        }

        self::assertSame(
            $action === 'updateFeatured' ? array_merge(...array_fill(0, 4, ['view:clear', 'cache:clear'])) : [],
            $this->console->commands
        );
    }

    /** @dataProvider visibilityActions */
    public function testOtherSellerIsDeniedWithoutLoadingOrChangingTheProduct(string $action, string $column): void
    {
        $before = $this->rows();
        $loadedProducts = [];
        Product::retrieved(function (Product $product) use (&$loadedProducts) {
            $loadedProducts[] = $product->id;
        });

        try {
            $this->controller->$action($this->request(22, 'seller', 101, 1));
            self::fail('Another seller must not change product visibility.');
        } catch (ModelNotFoundException $exception) {
            self::assertSame(Product::class, $exception->getModel());
        }

        self::assertSame([], $loadedProducts);
        self::assertEquals($before, $this->rows());
        self::assertSame([], $this->console->commands);
    }

    /** @dataProvider visibilityActions */
    public function testMissingProductIsDeniedWithoutSideEffects(string $action, string $column): void
    {
        $before = $this->rows();

        try {
            $this->controller->$action($this->request(11, 'seller', 999, 1));
            self::fail('A missing product must not be updated.');
        } catch (ModelNotFoundException $exception) {
            self::assertSame(Product::class, $exception->getModel());
        }

        self::assertEquals($before, $this->rows());
        self::assertSame([], $this->console->commands);
    }

    /** @dataProvider visibilityActions */
    public function testGuestIsDeniedBeforeAnyDatabaseQuery(string $action, string $column): void
    {
        $this->assertPrincipalDenied($action, null, null);
    }

    /** @dataProvider visibilityActions */
    public function testBuyerCannotUseSellerActionEvenWhenTheyOwnTheRow(string $action, string $column): void
    {
        $this->assertPrincipalDenied($action, 11, 'customer');
    }

    /** @dataProvider visibilityActions */
    public function testAdminMustUseTheirSeparatePrivilegedSurface(string $action, string $column): void
    {
        $this->assertPrincipalDenied($action, 11, 'admin');
    }

    public function testDatabaseIsOnlyTheExplicitInMemoryConnection(): void
    {
        self::assertSame(['default'], array_keys($this->database->getDatabaseManager()->getConnections()));
        self::assertSame('sqlite', $this->database->getConnection()->getDriverName());
        self::assertSame(':memory:', $this->database->getConnection()->getDatabaseName());
        self::assertFalse($this->app->isBooted());
        self::assertFalse($this->app->hasBeenBootstrapped());
        self::assertFalse($this->app->configurationIsCached());
        self::assertFalse(function_exists('mfPutFileContent'));
        foreach (['curl_exec', 'curl_multi_exec', 'fsockopen', 'pfsockopen', 'stream_socket_client', 'socket_connect'] as $function) {
            self::assertFalse(function_exists($function));
        }
        self::assertFalse(filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN));
    }

    private function assertPrincipalDenied(string $action, ?int $id, ?string $type): void
    {
        $before = $this->rows();
        $connection = $this->database->getConnection();
        $connection->enableQueryLog();
        $connection->flushQueryLog();

        try {
            $this->controller->$action($this->request($id, $type, 101, 1));
            self::fail('A non-seller principal must be denied.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        }

        self::assertSame([], $connection->getQueryLog());
        self::assertEquals($before, $this->rows());
        self::assertSame([], $this->console->commands);
    }

    private function request(?int $id, ?string $type, int $productId, int $status): Request
    {
        $request = Request::create('/seller/products/visibility', 'POST', [
            'id' => $productId,
            'status' => $status,
            // These untrusted fields must never determine the principal.
            'user_id' => 11,
            'seller_id' => 11,
        ]);
        $user = $id === null ? null : (new User())->setRawAttributes(['id' => $id, 'user_type' => $type]);
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    private function row(int $id): object
    {
        return $this->database->getConnection()->table('products')->find($id);
    }

    private function rows(): array
    {
        return $this->database->getConnection()->table('products')->orderBy('id')->get()->all();
    }
}
