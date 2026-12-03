<?php

namespace Tests\Isolated;

use App\Models\User;
use App\Services\ManualCodPaymentConfirmation;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

class ManualCodPaymentConfirmationTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private ManualCodPaymentConfirmation $confirmation;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['database' => ['default' => 'testing']]));
        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        EloquentModel::setConnectionResolver($this->db->getDatabaseManager());

        Schema::create('combined_orders', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('payment_status');
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('combined_order_id')->nullable();
            $table->integer('user_id')->nullable();
            $table->string('payment_type');
            $table->string('payment_status');
            $table->string('payment_status_viewed')->nullable();
            $table->integer('assign_delivery_boy')->nullable();
            $table->decimal('grand_total', 12, 2);
            $table->string('delivery_status')->default('pending');
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('order_id');
            $table->integer('seller_id')->nullable();
            $table->string('payment_status');
            $table->string('delivery_status')->default('pending');
            $table->timestamps();
        });
        Schema::create('courier_cod_collections', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('order_id');
            $table->integer('delivery_boy_id');
            $table->decimal('amount', 19, 2);
            $table->string('reference')->unique();
            $table->timestamps();
        });
        Schema::create('payment_intents', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('order_id')->unique();
            $table->integer('user_id')->nullable();
            $table->string('method');
            $table->string('status');
            $table->decimal('amount', 12, 2);
            $table->text('history');
            $table->string('gateway')->nullable();
            $table->string('gateway_reference')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('combined_orders')->insert(['id' => 50, 'payment_status' => 'unpaid', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('orders')->insert([
            ['id' => 101, 'combined_order_id' => 50, 'payment_type' => 'cash_on_delivery', 'payment_status' => 'unpaid', 'assign_delivery_boy' => 9, 'grand_total' => '12.34', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 102, 'combined_order_id' => 50, 'payment_type' => 'cash_on_delivery', 'payment_status' => 'unpaid', 'assign_delivery_boy' => 9, 'grand_total' => '5.00', 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('order_details')->insert([
            ['id' => 201, 'order_id' => 101, 'payment_status' => 'unpaid', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 202, 'order_id' => 102, 'payment_status' => 'unpaid', 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('courier_cod_collections')->insert([
            ['id' => 301, 'order_id' => 101, 'delivery_boy_id' => 9, 'amount' => '12.34', 'reference' => 'cod:101:9', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 302, 'order_id' => 102, 'delivery_boy_id' => 9, 'amount' => '5.00', 'reference' => 'cod:102:9', 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('payment_intents')->insert([
            'id' => 401, 'order_id' => 101, 'method' => 'cash_on_delivery', 'status' => 'pending', 'amount' => '12.34',
            'history' => json_encode([['status' => 'pending', 'at' => '2026-12-03 00:00:00']]), 'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->confirmation = new ManualCodPaymentConfirmation();
    }

    protected function tearDown(): void
    {
        EloquentModel::clearBootedModels();
        EloquentModel::unsetConnectionResolver();
        EloquentModel::unsetEventDispatcher();
        $this->db->getDatabaseManager()->purge();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
    }

    public function testCashPaymentRequiresRecordedCollectionAndUpdatesCombinedOrderOnlyWhenEveryChildIsPaid(): void
    {
        $actor = new User();
        $actor->id = 1;

        $first = $this->confirmation->confirm(101, $actor);
        self::assertTrue($first['changed']);
        self::assertSame('paid', DB::table('orders')->where('id', 101)->value('payment_status'));
        self::assertSame('paid', DB::table('order_details')->where('id', 201)->value('payment_status'));
        self::assertSame('unpaid', DB::table('combined_orders')->where('id', 50)->value('payment_status'));
        self::assertSame('paid', DB::table('payment_intents')->where('id', 401)->value('status'));
        $history = json_decode(DB::table('payment_intents')->where('id', 401)->value('history'), true);
        self::assertSame('courier_cod_collection', $history[1]['source']);
        self::assertSame(301, $history[1]['collection_id']);

        $this->confirmation->confirm(102, $actor);
        self::assertSame('paid', DB::table('combined_orders')->where('id', 50)->value('payment_status'));
    }

    public function testWrongAmountOrOnlinePaymentCannotBeManuallyConfirmed(): void
    {
        $actor = new User();
        $actor->id = 1;
        DB::table('courier_cod_collections')->where('id', 301)->update(['amount' => '12.33']);

        try {
            $this->confirmation->confirm(101, $actor);
            self::fail('A mismatched collection amount was accepted.');
        } catch (ValidationException) {
            self::assertSame('unpaid', DB::table('orders')->where('id', 101)->value('payment_status'));
            self::assertSame('pending', DB::table('payment_intents')->where('id', 401)->value('status'));
        }

        DB::table('orders')->where('id', 101)->update(['payment_type' => 'stripe']);
        try {
            $this->confirmation->confirm(101, $actor);
            self::fail('An online payment was manually confirmed.');
        } catch (ValidationException) {
            self::assertSame('unpaid', DB::table('orders')->where('id', 101)->value('payment_status'));
        }
    }

    public function testRepeatedCashConfirmationDoesNotAppendDuplicateIntentHistory(): void
    {
        $actor = new User();
        $actor->id = 1;
        self::assertTrue($this->confirmation->confirm(101, $actor)['changed']);
        $replay = $this->confirmation->confirm(101, $actor);

        self::assertFalse($replay['changed']);
        self::assertCount(2, json_decode(DB::table('payment_intents')->where('id', 401)->value('history'), true));
    }

    public function testZeroTotalCannotBeMarkedPaidThroughCourierCashCollection(): void
    {
        $actor = new User();
        $actor->id = 1;
        $now = now();
        DB::table('orders')->insert([
            'id' => 103,
            'payment_type' => 'cash_on_delivery',
            'payment_status' => 'unpaid',
            'assign_delivery_boy' => 9,
            'grand_total' => '0.00',
            'delivery_status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('courier_cod_collections')->insert([
            'id' => 303,
            'order_id' => 103,
            'delivery_boy_id' => 9,
            'amount' => '0.00',
            'reference' => 'cod:103:9',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        try {
            $this->confirmation->confirm(103, $actor);
            self::fail('A zero-value order was treated as courier cash collection.');
        } catch (ValidationException) {
            self::assertSame('unpaid', DB::table('orders')->where('id', 103)->value('payment_status'));
        }
    }
}
