<?php

namespace Tests\Isolated;

use App\Services\CustomerRefundWorkflow;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

class CustomerRefundTransitionTest extends TestCase
{
    private Application $app;
    private Capsule $db;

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
        Model::setConnectionResolver($this->db->getDatabaseManager());

        Schema::create('customer_refund_requests', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('order_id');
            $table->string('reason');
            $table->text('note')->nullable();
            $table->string('status');
            $table->text('history');
            $table->timestamps();
        });
        DB::table('customer_refund_requests')->insert([
            'id' => 1,
            'user_id' => 20,
            'order_id' => 30,
            'reason' => 'Damaged',
            'status' => 'pending',
            'history' => json_encode([['status' => 'pending', 'at' => '2026-12-02 00:00:00']]),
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

    public function testRefundTransitionsAreAtomicStateBoundAndHistoried(): void
    {
        $workflow = new CustomerRefundWorkflow();
        $workflow->transition(1, 'approved');

        $row = DB::table('customer_refund_requests')->where('id', 1)->first();
        self::assertSame('approved', $row->status);
        self::assertSame(['pending', 'approved'], collect(json_decode($row->history, true))->pluck('status')->all());

        $workflow->transition(1, 'processed');
        self::assertSame('processed', DB::table('customer_refund_requests')->where('id', 1)->value('status'));
        self::assertSame(['pending', 'approved', 'processed'], collect(json_decode(
            DB::table('customer_refund_requests')->where('id', 1)->value('history'), true
        ))->pluck('status')->all());
    }

    public function testInvalidDuplicateAndOutOfOrderRefundTransitionsAreRejectedWithoutMutation(): void
    {
        $workflow = new CustomerRefundWorkflow();
        foreach (['processed', 'banana'] as $status) {
            try {
                $workflow->transition(1, $status);
                self::fail('Invalid refund transition was accepted.');
            } catch (ValidationException) {
                self::assertSame('pending', DB::table('customer_refund_requests')->where('id', 1)->value('status'));
            }
        }

        $workflow->transition(1, 'rejected');
        try {
            $workflow->transition(1, 'rejected');
            self::fail('Duplicate refund decision was accepted.');
        } catch (ValidationException) {
            self::assertSame('rejected', DB::table('customer_refund_requests')->where('id', 1)->value('status'));
            self::assertCount(2, json_decode(DB::table('customer_refund_requests')->where('id', 1)->value('history'), true));
        }
    }
}
