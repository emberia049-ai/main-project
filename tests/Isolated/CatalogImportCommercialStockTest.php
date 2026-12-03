<?php

namespace Tests\Isolated;

use App\Models\ProductSellerMap;
use App\Services\CatalogImport;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

class CatalogImportCommercialStockTest extends TestCase
{
    private Application $app;
    private Capsule $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository());
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new \Illuminate\Events\Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());

        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('products', function (Blueprint $table): void {
            $table->bigIncrements('id');
        });
        $schema->create('product_seller_map', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('seller_id');
            $table->boolean('imported')->default(false);
            $table->unsignedBigInteger('store_merchandise_paisa')->nullable();
            $table->unsignedBigInteger('upstream_merchandise_paisa')->nullable();
            $table->unsignedInteger('commercial_stock')->nullable();
            $table->integer('margin_amount')->nullable();
            $table->string('margin_type')->nullable();
            $table->decimal('commercial_discount', 8, 2)->nullable();
            $table->unsignedSmallInteger('est_shipping_days')->nullable();
            $table->boolean('is_live')->default(true);
            $table->timestamps();
        });

        $this->db->getConnection()->table('products')->insert(['id' => 1]);
        $this->db->getConnection()->table('product_seller_map')->insert([
            'id' => 10,
            'product_id' => 1,
            'seller_id' => 2,
            'store_merchandise_paisa' => 10000,
            'commercial_stock' => 4,
            'is_live' => true,
            'created_at' => now(),
            'updated_at' => now(),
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

    public function testCommercialStockAndPriceUpdateOnTheLockedOffer(): void
    {
        $map = ProductSellerMap::query()->findOrFail(10);

        app(CatalogImport::class)->applyCommercial($map, [
            'commercial_price' => '125.75',
            'commercial_stock' => 7,
            'is_live' => false,
        ]);

        $stored = $this->db->getConnection()->table('product_seller_map')->where('id', 10)->first();
        self::assertSame(12575, (int) $stored->store_merchandise_paisa);
        self::assertSame(7, (int) $stored->commercial_stock);
        self::assertSame(0, (int) $stored->is_live);
    }

    public function testImportCommercialValuesAreSavedToTheNewOffer(): void
    {
        $map = new ProductSellerMap();
        $map->product_id = 1;
        $map->seller_id = 3;
        $map->imported = 1;

        app(CatalogImport::class)->applyCommercial($map, [
            'commercial_price' => '99.99',
            'commercial_stock' => 2,
        ]);

        self::assertSame(1, $this->db->getConnection()->table('product_seller_map')->where('seller_id', 3)->count());
        self::assertSame(9999, (int) $this->db->getConnection()->table('product_seller_map')->where('seller_id', 3)->value('store_merchandise_paisa'));
    }
}
