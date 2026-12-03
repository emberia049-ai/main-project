<?php

namespace Tests\Isolated;

use App\Services\CourierAssignmentService;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CourierAssignmentServiceTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private CourierAssignmentService $service;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['database' => ['default' => 'testing']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        Model::setConnectionResolver($this->db->getDatabaseManager());

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('user_type');
            $table->boolean('banned')->default(false);
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('combined_order_id')->nullable();
            $table->integer('assign_delivery_boy')->nullable();
            $table->timestamp('delivery_history_date')->nullable();
            $table->string('delivery_status');
            $table->string('payment_type');
            $table->timestamps();
        });
        Schema::create('delivery_histories', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('order_id');
            $table->integer('delivery_boy_id')->nullable();
            $table->string('delivery_status')->nullable();
            $table->string('payment_type')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('users')->insert([
            ['id' => 10, 'user_type' => 'delivery_boy', 'banned' => false, 'name' => 'Old courier', 'email' => null, 'phone' => null, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'user_type' => 'delivery_boy', 'banned' => false, 'name' => 'New courier', 'email' => null, 'phone' => null, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 30, 'user_type' => 'seller', 'banned' => false, 'name' => null, 'email' => null, 'phone' => null, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 40, 'user_type' => 'delivery_boy', 'banned' => true, 'name' => null, 'email' => null, 'phone' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('orders')->insert([
            ['id' => 100, 'assign_delivery_boy' => 10, 'delivery_status' => 'pending', 'payment_type' => 'cash_on_delivery', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 101, 'assign_delivery_boy' => 10, 'delivery_status' => 'delivered', 'payment_type' => 'cash_on_delivery', 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('delivery_histories')->insert([
            'id' => 1, 'order_id' => 100, 'delivery_boy_id' => 10, 'delivery_status' => 'pending', 'payment_type' => 'cash_on_delivery', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->service = new CourierAssignmentService();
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

    public function testReassignmentAppendsHistoryAndReplayDoesNotDuplicateIt(): void
    {
        $result = $this->service->assign(100, 20);
        self::assertTrue($result['changed']);
        self::assertSame(20, (int) DB::table('orders')->where('id', 100)->value('assign_delivery_boy'));
        self::assertSame([10, 20], DB::table('delivery_histories')->where('order_id', 100)->orderBy('id')->pluck('delivery_boy_id')->map(fn ($id) => (int) $id)->all());

        $replay = $this->service->assign(100, 20);
        self::assertFalse($replay['changed']);
        self::assertSame(2, DB::table('delivery_histories')->where('order_id', 100)->count());
    }

    public function testOnlyActiveCourierAccountsCanBeAssignedAndTerminalOrdersAreRejected(): void
    {
        foreach ([30, 40] as $invalidCourierId) {
            try {
                $this->service->assign(100, $invalidCourierId);
                self::fail('A non-courier or banned account was assigned.');
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
                self::assertSame(10, (int) DB::table('orders')->where('id', 100)->value('assign_delivery_boy'));
            }
        }

        try {
            $this->service->assign(101, 20);
            self::fail('A courier was assigned to a delivered order.');
        } catch (HttpException $exception) {
            self::assertSame(409, $exception->getStatusCode());
            self::assertSame(10, (int) DB::table('orders')->where('id', 101)->value('assign_delivery_boy'));
        }
    }
}
