<?php

namespace Tests\Isolated;

use App\Services\OrderCancellationService;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

class OrderCancellationInventoryTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private OrderCancellationService $service;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $config = new Repository(['app' => ['locale' => 'en', 'fallback_locale' => 'en']]);
        $this->app->instance('config', $config);
        $this->app->instance('files', new \Illuminate\Filesystem\Filesystem());
        $this->app->register(\Illuminate\Translation\TranslationServiceProvider::class);
        $this->app->register(\Illuminate\Validation\ValidationServiceProvider::class);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new \Illuminate\Events\Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());

        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('orders', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('delivery_status');
            $table->string('delivery_viewed')->default('0');
            $table->string('payment_type')->default('cash_on_delivery');
            $table->string('payment_status')->default('unpaid');
            $table->timestamps();
        });
        $schema->create('order_details', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('order_id');
            $table->integer('product_id');
            $table->integer('seller_id')->default(0);
            $table->integer('seller_map_id')->nullable();
            $table->boolean('commercial_stock_consumed')->default(false);
            $table->string('variation')->nullable();
            $table->integer('quantity');
            $table->string('delivery_status');
            $table->timestamps();
        });
        $schema->create('products', function (Blueprint $table): void {
            $table->increments('id');
            $table->boolean('digital')->default(false);
            $table->integer('num_of_sale')->default(0);
            $table->timestamps();
        });
        $schema->create('product_stocks', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('product_id');
            $table->string('variant');
            $table->integer('qty');
            $table->timestamps();
        });
        $schema->create('product_seller_map', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('commercial_stock')->nullable();
            $table->timestamps();
        });

        $stamp = '2026-12-03 12:00:00';
        $this->table('orders')->insert(['id' => 1, 'delivery_status' => 'pending', 'created_at' => $stamp, 'updated_at' => $stamp]);
        $this->table('order_details')->insert([
            'id' => 1, 'order_id' => 1, 'product_id' => 1, 'seller_id' => 9, 'seller_map_id' => 1,
            'commercial_stock_consumed' => 1, 'variation' => 'blue', 'quantity' => 2,
            'delivery_status' => 'pending', 'created_at' => $stamp, 'updated_at' => $stamp,
        ]);
        $this->table('products')->insert(['id' => 1, 'digital' => 0, 'num_of_sale' => 2, 'created_at' => $stamp, 'updated_at' => $stamp]);
        $this->table('product_stocks')->insert(['id' => 1, 'product_id' => 1, 'variant' => 'blue', 'qty' => 3, 'created_at' => $stamp, 'updated_at' => $stamp]);
        $this->table('product_seller_map')->insert(['id' => 1, 'commercial_stock' => 3, 'created_at' => $stamp, 'updated_at' => $stamp]);
        $this->service = new OrderCancellationService();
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

    public function test_cancellation_restores_exact_variant_and_pool_once(): void
    {
        self::assertTrue($this->service->cancel(1));
        self::assertFalse($this->service->cancel(1));
        self::assertSame(5, (int) $this->table('product_stocks')->value('qty'));
        self::assertSame(5, (int) $this->table('product_seller_map')->value('commercial_stock'));
        self::assertSame(0, (int) $this->table('products')->value('num_of_sale'));
        self::assertSame('cancelled', $this->table('orders')->value('delivery_status'));
    }

    public function test_missing_physical_stock_row_rolls_back_status_and_seller_pool(): void
    {
        $this->table('product_stocks')->delete();

        try {
            $this->service->cancel(1);
            self::fail('Cancellation accepted without the recorded physical stock row.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('delivery', $exception->errors());
        }

        self::assertSame('pending', $this->table('orders')->value('delivery_status'));
        self::assertSame('pending', $this->table('order_details')->value('delivery_status'));
        self::assertSame(3, (int) $this->table('product_seller_map')->value('commercial_stock'));
    }

    public function test_duplicate_physical_stock_rows_fail_closed_without_mutation(): void
    {
        $this->table('product_stocks')->insert(['id' => 2, 'product_id' => 1, 'variant' => 'blue', 'qty' => 7]);

        try {
            $this->service->cancel(1);
            self::fail('Cancellation selected an ambiguous variant stock row.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('delivery', $exception->errors());
        }

        self::assertSame([3, 7], $this->table('product_stocks')->orderBy('id')->pluck('qty')->map(static fn ($qty): int => (int) $qty)->all());
        self::assertSame('pending', $this->table('orders')->value('delivery_status'));
    }

    public function test_digital_order_cancellation_does_not_invent_physical_stock(): void
    {
        $this->table('products')->update(['digital' => 1]);
        $this->table('product_stocks')->delete();
        $this->table('order_details')->update(['commercial_stock_consumed' => 0, 'seller_map_id' => null]);

        self::assertTrue($this->service->cancel(1));
        self::assertSame('cancelled', $this->table('order_details')->value('delivery_status'));
        self::assertSame(2, (int) $this->table('products')->value('num_of_sale'));
        self::assertSame(0, $this->table('product_stocks')->count());
    }

    public function test_parent_cancellation_does_not_restore_a_line_already_cancelled_by_its_seller(): void
    {
        $this->table('order_details')->update(['delivery_status' => 'cancelled']);
        $this->table('product_stocks')->update(['qty' => 5]);
        $this->table('product_seller_map')->update(['commercial_stock' => 5]);
        $this->table('products')->update(['num_of_sale' => 0]);

        self::assertTrue($this->service->cancel(1));
        self::assertSame(5, (int) $this->table('product_stocks')->value('qty'));
        self::assertSame(5, (int) $this->table('product_seller_map')->value('commercial_stock'));
        self::assertSame(0, (int) $this->table('products')->value('num_of_sale'));
    }

    public function test_cancellation_source_locks_products_before_stock_rows(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/app/Services/OrderCancellationService.php');
        $method = substr($source, strpos($source, 'private function restoreInventory'));

        self::assertLessThan(strpos($method, 'ProductStock::query()'), strpos($method, 'Product::query()'));
        self::assertLessThan(strpos($method, 'ProductSellerMap::query()'), strpos($method, 'ProductStock::query()'));
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }
}
