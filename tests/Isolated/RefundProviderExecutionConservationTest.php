<?php

namespace Tests\Isolated;

use App\Contracts\RefundProvider;
use App\Models\RefundOperation;
use App\Services\RefundAllowance;
use App\Services\RefundProviderExecution;
use App\Services\RefundEntitlementIssuer;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RefundProviderExecutionConservationTest extends TestCase
{
    private Application $app;
    private Capsule $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository());
        Facade::clearResolvedInstances(); Facade::setFacadeApplication($this->app);
        $this->db = new Capsule($this->app); $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new \Illuminate\Events\Dispatcher($this->app)); $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        $this->app->instance(\Illuminate\Contracts\Validation\Factory::class, new \Illuminate\Validation\Factory(new \Illuminate\Translation\Translator(new \Illuminate\Translation\ArrayLoader(), 'en'), $this->app));
        $this->app->singleton(RefundAllowance::class);

        $s = $this->db->getConnection()->getSchemaBuilder();
        $s->create('combined_orders', function (Blueprint $t) { $t->integer('id')->primary(); $t->integer('user_id'); $t->string('grand_total'); });
        $s->create('orders', function (Blueprint $t) { $t->integer('id')->primary(); $t->integer('combined_order_id'); $t->integer('user_id'); $t->string('grand_total'); $t->string('coupon_discount')->default('0'); $t->string('payment_status'); $t->string('delivery_status'); });
        $s->create('order_details', function (Blueprint $t) { $t->integer('id')->primary(); $t->integer('order_id'); $t->integer('seller_id'); $t->integer('quantity'); $t->string('price'); $t->string('tax'); $t->string('shipping_cost'); });
        (require dirname(__DIR__, 2).'/database/migrations/2026_10_25_130000_create_refund_requests_if_missing.php')->up();
        (require dirname(__DIR__, 2).'/database/migrations/2026_10_25_140000_create_refund_allowance_ledger.php')->up();
        (require dirname(__DIR__, 2).'/database/migrations/2026_10_26_100000_create_refund_policy_and_authority_tables.php')->up();
        (require dirname(__DIR__, 2).'/database/migrations/2026_10_26_120000_create_refund_provider_activation_tables.php')->up();

        $this->table('combined_orders')->insert(['id' => 10, 'user_id' => 11, 'grand_total' => '218.00']);
        $this->table('orders')->insert(['id' => 1001, 'combined_order_id' => 10, 'user_id' => 11, 'grand_total' => '218.00', 'coupon_discount' => '2.00', 'payment_status' => 'paid', 'delivery_status' => 'delivered']);
        $this->table('order_details')->insert([
            ['id' => 5001, 'order_id' => 1001, 'seller_id' => 33, 'quantity' => 2, 'price' => '100.00', 'tax' => '10.00', 'shipping_cost' => '10.00'],
            ['id' => 5002, 'order_id' => 1001, 'seller_id' => 33, 'quantity' => 1, 'price' => '100.00', 'tax' => '0.00', 'shipping_cost' => '0.00'],
        ]);
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels(); Model::unsetConnectionResolver(); Model::unsetEventDispatcher(); $this->db->getDatabaseManager()->purge();
        Facade::clearResolvedInstances(); Facade::setFacadeApplication(null); $this->app->flush(); Application::setInstance(null);
    }

    public function test_submit_creates_evidence_and_transitions_allowance(): void
    {
        $execution = new RefundProviderExecution(app(RefundAllowance::class));
        $operationId = $this->createFundedOperation();

        $provider = new FixtureRefundProviderExecution();
        $result = $execution->submit($operationId, $provider);

        $this->assertSame('submitted', $result->state);
        $evidence = $this->table('refund_submission_evidence')->where('refund_operation_id', $operationId)->first();
        $this->assertNotNull($evidence);
        $operation = \App\Models\RefundOperation::findOrFail($operationId);
        $this->assertSame('submitted', $operation->state);
    }

    public function test_submit_is_idempotent_on_duplicate_call(): void
    {
        $execution = new RefundProviderExecution(app(RefundAllowance::class));
        $operationId = $this->createFundedOperation();

        $provider = new FixtureRefundProviderExecution();
        $execution->submit($operationId, $provider);
        $result2 = $execution->submit($operationId, $provider);

        $this->assertSame('submitted', $result2->state);
        $this->assertSame(1, $this->table('refund_submission_evidence')->where('refund_operation_id', $operationId)->count());
    }

    public function test_reconcile_confirmed_transitions_to_confirmed(): void
    {
        $execution = new RefundProviderExecution(app(RefundAllowance::class));
        $operationId = $this->createSubmittedOperation();

        $provider = new FixtureRefundProviderExecution();
        $result = $execution->reconcile($operationId, $provider);

        $this->assertSame('confirmed', $result->state);
        $evidence = $this->table('refund_execution_evidence')->where('refund_operation_id', $operationId)->first();
        $this->assertNotNull($evidence);
        $this->assertSame('confirmed', $evidence->outcome);
    }

    public function test_reconcile_failed_transitions_to_released(): void
    {
        $execution = new RefundProviderExecution(app(RefundAllowance::class));
        $operationId = $this->createSubmittedOperation();

        $provider = new FixtureRefundProviderExecution();
        $provider->reconcileState = 'failed';
        $result = $execution->reconcile($operationId, $provider);

        $this->assertSame('released', $result->state);
        $evidence = $this->table('refund_execution_evidence')->where('refund_operation_id', $operationId)->first();
        $this->assertSame('failed', $evidence->outcome);
    }

    public function test_reconcile_outcome_unknown_transitions_to_outcome_unknown(): void
    {
        $execution = new RefundProviderExecution(app(RefundAllowance::class));
        $operationId = $this->createSubmittedOperation();

        $provider = new FixtureRefundProviderExecution();
        $provider->reconcileState = 'outcome_unknown';
        $result = $execution->reconcile($operationId, $provider);

        $this->assertSame('outcome_unknown', $result->state);
    }

    public function test_reconcile_rejects_mismatched_provider_result(): void
    {
        $execution = new RefundProviderExecution(app(RefundAllowance::class));
        $operationId = $this->createSubmittedOperation();

        // Create a provider that returns mismatched provider_account_reference
        $provider = new class implements RefundProvider {
            public function submit(array $instruction): array { return []; }
            public function reconcile(array $instruction): array {
                return ['state' => 'confirmed', 'provider_account_reference' => 'wrong_account',
                    'provider_operation_reference' => $instruction['provider_operation_reference'], 'payment_reference' => $instruction['payment_reference'],
                    'amount_minor' => $instruction['amount_minor'], 'currency' => $instruction['currency'], 'evidence_reference' => 'provider-reconcile:test'];
            }
        };

        $this->assertAborts(409, 'Provider result does not match', function () use ($execution, $operationId, $provider) {
            $execution->reconcile($operationId, $provider);
        });
    }

    public function test_submit_requires_three_independent_authorities(): void
    {
        $execution = new RefundProviderExecution(app(RefundAllowance::class));
        $operationId = $this->createFundedOperation();

        // Remove one authority
        $this->table('refund_authorizations')->where('refund_operation_id', $operationId)
            ->where('authority', 'execution')->delete();

        $provider = new FixtureRefundProviderExecution();

        $this->assertAborts(409, 'Approved execution authority required', function () use ($execution, $operationId, $provider) {
            $execution->submit($operationId, $provider);
        });
    }

    public function test_submit_requires_verified_seller_funding(): void
    {
        $execution = new RefundProviderExecution(app(RefundAllowance::class));
        $operationId = $this->createFundedOperation();

        // Corrupt funding evidence
        $this->table('refund_funding_evidence')->where('refund_operation_id', $operationId)
            ->update(['amount_minor' => '9999']);

        $provider = new FixtureRefundProviderExecution();

        $this->assertAborts(409, 'Verified seller funding required', function () use ($execution, $operationId, $provider) {
            $execution->submit($operationId, $provider);
        });
    }

    public function test_reconcile_requires_submitted_operation(): void
    {
        $execution = new RefundProviderExecution(app(RefundAllowance::class));
        $operationId = $this->createFundedOperation(); // Not submitted yet

        $provider = new FixtureRefundProviderExecution();

        $this->assertAborts(409, 'Submitted original refund required', function () use ($execution, $operationId, $provider) {
            $execution->reconcile($operationId, $provider);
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

    private function createFundedOperation(): int
    {
        $issuer = new RefundEntitlementIssuer();
        $issuer->issueDeliveredOrder(1001, $this->capture(), $this->delivery());

        $claim = (new \App\Services\RefundIntake())->submit($this->user(11), 5001, 'One damaged unit', 1, 'damaged');
        $operation = RefundOperation::where('refund_request_id', $claim['claim']->id)->firstOrFail();

        // Approve all three authorities
        $this->addAuthorization($operation->id, 'eligibility', 'approve', 'ref-elig-001');
        $this->addAuthorization($operation->id, 'funding', 'approve', 'ref-fund-001');
        $this->addAuthorization($operation->id, 'execution', 'approve', 'ref-exec-001');

        // Add funding evidence matching operation amount
        $this->table('refund_funding_evidence')->insert([
            'refund_operation_id' => $operation->id,
            'seller_id' => 33,
            'amount_minor' => $operation->amount_minor,
            'currency' => 'PKR',
            'reference' => 'fund-ref-001',
            'verified_at' => now(),
        ]);

        $operation->state = 'funded';
        $operation->save();

        return (int) $operation->id;
    }

    private function createSubmittedOperation(): int
    {
        $operationId = $this->createFundedOperation();

        $execution = new RefundProviderExecution(app(RefundAllowance::class));
        $provider = new FixtureRefundProviderExecution();
        $execution->submit($operationId, $provider);

        return $operationId;
    }

    private function user(int $id)
    {
        return (new RefundExecutionPermissionUser())->setRawAttributes(['id' => $id, 'banned' => false]);
    }

    private function capture()
    {
        return [
            'provider' => 'safepay',
            'provider_account_reference' => 'acc_123',
            'payment_reference' => 'pay_ref_001',
            'capture_reference' => 'capture:ref_001',
            'combined_order_id' => 10,
            'total_minor' => '21800',
            'currency' => 'PKR',
            'status' => 'captured',
            'verified_at' => now()->toISOString(),
            'items' => [
                ['order_detail_id' => 5001, 'unit_price_minor' => '11000', 'unit_tax_minor' => '1100', 'unit_shipping_minor' => '1100', 'quantity' => 2],
                ['order_detail_id' => 5002, 'unit_price_minor' => '11000', 'unit_tax_minor' => '0', 'unit_shipping_minor' => '0', 'quantity' => 1],
            ],
        ];
    }

    private function delivery()
    {
        return [
            'status' => 'delivered',
            'reference' => 'delivery:ref_001',
            'verified_at' => now()->toISOString(),
            'items' => [
                ['order_detail_id' => 5001, 'delivered_quantity' => 2],
                ['order_detail_id' => 5002, 'delivered_quantity' => 1],
            ],
        ];
    }

    private function addAuthorization(int $operationId, string $authority, string $decision, string $reference): void
    {
        $actorIdMap = [
            'eligibility' => 90,
            'funding' => 91,
            'execution' => 92,
        ];
        $this->table('refund_authorizations')->insert([
            'refund_operation_id' => $operationId,
            'actor_id' => $actorIdMap[$authority],
            'authority' => $authority,
            'decision' => $decision,
            'decision_reference' => $reference,
            'reason' => 'Test reason',
            'created_at' => now(),
        ]);
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }
}

class RefundExecutionPermissionUser extends \App\Models\User
{
    public function can($abilities, $arguments = []): bool
    {
        return in_array($abilities, [
            'review_refund_requests',
            'approve_refund_funding',
            'execute_refund_payments',
            'review_refund_appeals',
        ], true);
    }
}

class FixtureRefundProviderExecution implements RefundProvider
{
    public int $submitCalls = 0;
    public int $reconcileCalls = 0;
    public string $reconcileState = 'confirmed';

    public function submit(array $instruction): array
    {
        $this->submitCalls++;
        return ['state' => 'submitted', 'provider_account_reference' => 'agg_test_1',
            'provider_operation_reference' => 'refund_op_fixture', 'payment_reference' => $instruction['payment_reference'],
            'amount_minor' => $instruction['amount_minor'], 'currency' => $instruction['currency'], 'evidence_reference' => 'provider-submit:fixture'];
    }

    public function reconcile(array $instruction): array
    {
        $this->reconcileCalls++;
        return ['state' => $this->reconcileState, 'provider_account_reference' => $instruction['expected_provider_account_reference'],
            'provider_operation_reference' => $instruction['provider_operation_reference'], 'payment_reference' => $instruction['payment_reference'],
            'amount_minor' => $instruction['amount_minor'], 'currency' => $instruction['currency'], 'evidence_reference' => 'provider-reconcile:fixture'];
    }
}