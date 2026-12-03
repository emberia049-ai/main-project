<?php

namespace Tests\Isolated;

use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\TestCase;

class CommercialStockConsumptionMigrationTest extends TestCase
{
    private Application $app;
    private Capsule $database;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['database' => ['default' => 'testing']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->database = new Capsule($this->app);
        $this->database->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->database->setEventDispatcher(new Dispatcher($this->app));
        $this->database->bootEloquent();
        $this->app->instance('db', $this->database->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->database->getConnection()->getSchemaBuilder());
        Model::setConnectionResolver($this->database->getDatabaseManager());

        Schema::create('order_details', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('seller_map_id')->nullable();
        });
        Schema::create('combined_orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
        });
        $this->database->getConnection()->table('combined_orders')->insert(['id' => 1, 'user_id' => 11]);
        $this->database->getConnection()->table('order_details')->insert([
            'id' => 1,
            'seller_map_id' => 55,
        ]);
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels();
        Model::unsetConnectionResolver();
        Model::unsetEventDispatcher();
        $this->database->getDatabaseManager()->purge();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        parent::tearDown();
    }

    public function test_migration_adds_a_false_marker_without_changing_existing_order_lines_and_is_repeatable(): void
    {
        $migration = require dirname(__DIR__, 2).'/database/migrations/2026_12_03_000000_add_commercial_stock_consumed_to_order_details.php';
        $migration->up();

        self::assertTrue(Schema::hasColumn('order_details', 'commercial_stock_consumed'));
        self::assertSame(0, (int) $this->database->getConnection()->table('order_details')->where('id', 1)->value('commercial_stock_consumed'));

        $migration->up();
        $this->database->getConnection()->table('order_details')->insert([
            'id' => 2,
            'seller_map_id' => 55,
            'commercial_stock_consumed' => true,
        ]);

        self::assertSame(2, $this->database->getConnection()->table('order_details')->count());
        self::assertSame(1, (int) $this->database->getConnection()->table('order_details')->where('id', 2)->value('commercial_stock_consumed'));
    }

    public function test_checkout_key_migration_preserves_existing_orders_and_enforces_unique_replay_keys(): void
    {
        $migration = require dirname(__DIR__, 2).'/database/migrations/2026_12_03_120000_add_checkout_key_to_combined_orders.php';
        $migration->up();
        self::assertTrue(Schema::hasColumn('combined_orders', 'checkout_key'));
        self::assertNull($this->database->getConnection()->table('combined_orders')->where('id', 1)->value('checkout_key'));

        $migration->up();
        $this->database->getConnection()->table('combined_orders')->insert(['id' => 2, 'user_id' => 11, 'checkout_key' => 'e56c6c08-6c19-49de-b35e-478823910590']);
        $this->expectException(\Illuminate\Database\QueryException::class);
        $this->database->getConnection()->table('combined_orders')->insert(['id' => 3, 'user_id' => 11, 'checkout_key' => 'e56c6c08-6c19-49de-b35e-478823910590']);
    }
}
