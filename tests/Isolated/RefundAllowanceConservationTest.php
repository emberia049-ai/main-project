<?php

namespace Tests\Isolated;

use App\Services\RefundAllowance;
use App\Services\RefundPolicy;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RefundAllowanceConservationTest extends TestCase
{
    private Application $app;
    private Capsule $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository([
            'app' => ['locale' => 'en'],
            'commerce' => ['import_requires_kyc_approved' => false],
        ]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        Facade::setFacadeApplication($this->app);
        Model::setConnectionResolver($this->db->getDatabaseManager());

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));

        $cache = new CacheRepository(new ArrayStore());
        $cache->put('business_settings', new Collection([
            (object) ['type' => 'vendor_commission_activation', 'value' => '0'],
            (object) ['type' => 'seller_commission_type', 'value' => 'product_based'],
            (object) ['type' => 'vendor_commission', 'value' => '10.00'],
        ]));
        $this->app->instance('cache', $cache);
        \Illuminate\Support\Facades\Cache::swap($cache);

        $this->schema();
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
        if (class_exists(\Mockery::class)) {
            \Mockery::close();
        }
        parent::tearDown();
    }

    public function test_ready_returns_false_when_tables_missing(): void
    {
        $allowance = new RefundAllowance();
        self::assertFalse($allowance->ready());
    }

    public function test_ready_returns_true_when_all_tables_exist(): void
    {
        $this->createTables();
        $allowance = new RefundAllowance();
        self::assertTrue($allowance->ready());
    }

    public function test_amount_validates_positive_minor_units(): void
    {
        $allowance = new RefundAllowance();

        $this->assertAborts(409, 'A positive canonical integer minor-unit amount is required.', function () use ($allowance) {
            $this->callPrivate($allowance, 'amount', ['0']);
        });

        $this->assertAborts(409, 'A positive canonical integer minor-unit amount is required.', function () use ($allowance) {
            $this->callPrivate($allowance, 'amount', ['-1']);
        });

        // Valid amount should not throw
        $this->callPrivate($allowance, 'amount', ['100']);
    }

    private function callPrivate(object $object, string $method, array $args = [])
    {
        $reflection = new \ReflectionMethod($object, $method);
        $reflection->setAccessible(true);
        return $reflection->invokeArgs($object, $args);
    }

    private function createTables(): void
    {
        Schema::create('refund_entitlements', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_detail_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('seller_id');
            $table->string('currency');
            $table->unsignedInteger('currency_exponent');
            $table->string('net_minor');
            $table->string('payment_reference');
            $table->string('allocation_reference');
            $table->string('policy_reference');
            $table->string('eligibility_reference');
            $table->timestamp('eligible_until')->nullable();
            $table->timestamp('verified_at');
            $table->timestamps();
        });
        Schema::create('refund_operations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('refund_entitlement_id');
            $table->unsignedBigInteger('refund_request_id')->nullable();
            $table->string('operation_key');
            $table->string('kind');
            $table->string('amount_minor');
            $table->string('state');
            $table->timestamps();
        });
        Schema::create('refund_operation_events', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('refund_operation_id');
            $table->string('event_key');
            $table->string('from_state');
            $table->string('to_state');
            $table->string('evidence_reference');
            $table->timestamps();
        });
        Schema::create('refund_funding_evidence', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('refund_operation_id');
            $table->unsignedBigInteger('seller_id');
            $table->string('amount_minor');
            $table->string('currency');
            $table->string('reference');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('refund_submission_evidence', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('refund_operation_id');
            $table->string('amount_minor');
            $table->string('currency');
            $table->string('provider_account_reference');
            $table->string('provider_operation_reference');
            $table->string('payment_reference');
            $table->string('reference');
            $table->timestamp('authorized_at')->nullable();
            $table->timestamps();
        });
        Schema::create('refund_execution_evidence', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('refund_operation_id');
            $table->string('amount_minor');
            $table->string('currency');
            $table->string('provider_account_reference');
            $table->string('provider_operation_reference');
            $table->string('payment_reference');
            $table->string('outcome');
            $table->string('reference');
            $table->timestamp('verified_at');
            $table->timestamps();
        });
    }

    /**
     * @param  int  $expectedCode
     * @param  string|null  $expectedMessage
     * @return void
     */
    private function assertAborts(int $expectedCode, ?string $expectedMessage, callable $action): void
    {
        try {
            $action();
            self::fail('Expected HttpException with code ' . $expectedCode . ' but none was thrown.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            self::assertSame($expectedCode, $e->getStatusCode(), 'Unexpected status code');
            if ($expectedMessage !== null) {
                self::assertStringContainsString($expectedMessage, $e->getMessage(), 'Unexpected message');
            }
        }
    }

    private function schema(): void
    {
    }
}
