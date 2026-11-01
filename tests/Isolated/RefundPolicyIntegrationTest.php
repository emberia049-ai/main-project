<?php

namespace Tests\Isolated;

use App\Contracts\RefundProvider;
use App\Models\RefundOperation;
use App\Models\User;
use App\Services\RefundAllowance;
use App\Services\RefundAuthority;
use App\Services\RefundEntitlementIssuer;
use App\Services\RefundIntake;
use App\Services\RefundPolicy;
use App\Services\SafepayRefundProvider;
use App\Services\SafepayWebhookInbox;
use App\Services\SafepayWebhookVerifier;
use App\Services\RefundTrustedEvidence;
use App\Services\RefundProviderExecution;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RefundPolicyIntegrationTest extends TestCase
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
        $this->app->singleton(RefundPolicy::class); $this->app->singleton(RefundAllowance::class);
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

    public function testVerifiedCaptureAndDeliveryCreateConservedImmutableUnitSnapshots(): void
    {
        $issuer = new RefundEntitlementIssuer();
        $snapshots = $issuer->issueDeliveredOrder(1001, $this->capture(), $this->delivery());
        self::assertCount(2, $snapshots);
        $first = $this->table('refund_allocation_snapshots')->where('order_detail_id', 5001)->first();
        self::assertSame('11900', (string) $first->net_minor);
        self::assertSame(['5950', '5950'], json_decode($first->unit_net_minor, true));
        self::assertSame('100', (string) $this->table('refund_allocation_snapshots')->where('order_detail_id', 5002)->value('discount_minor'));
        self::assertSame('21800', (string) $this->table('refund_allocation_snapshots')->sum('net_minor'));
        self::assertCount(2, $issuer->issueDeliveredOrder(1001, $this->capture(), $this->delivery()));
        self::assertSame(2, $this->table('refund_entitlements')->count());
        $this->denied(fn () => $issuer->issueDeliveredOrder(1001, array_merge($this->capture(), ['capture_reference' => 'capture:changed']), $this->delivery()));
    }

    public function testRequestedQuantityReservesOnlyItsSavedUnitNet(): void
    {
        (new RefundEntitlementIssuer())->issueDeliveredOrder(1001, $this->capture(), $this->delivery());
        $result = (new RefundIntake())->submit($this->user(11), 5001, 'One damaged unit', 1, 'damaged');
        self::assertSame(1, (int) $result['claim']->requested_quantity);
        self::assertSame('5950', RefundOperation::where('refund_request_id', $result['claim']->id)->firstOrFail()->amount_minor);
        self::assertFalse((new RefundIntake())->submit($this->user(11), 5001, 'Retry must not overwrite', 2, 'other')['created']);
        self::assertSame(1, (int) $result['claim']->fresh()->requested_quantity);
        try { (new RefundIntake())->submit($this->user(11), 5002, 'Too many', 2, 'damaged'); self::fail('Invalid quantity accepted'); }
        catch (\Illuminate\Validation\ValidationException $e) { self::assertArrayHasKey('quantity', $e->errors()); }
    }

    public function testPolicyUsesDeterministicLargestRemainderAndFourteenDayWindow(): void
    {
        $policy = new RefundPolicy();
        self::assertSame(['10' => '1', '20' => '1', '30' => '0'], $policy->allocate('2', ['10' => '1', '20' => '1', '30' => '1']));
        self::assertSame('2026-11-09 12:00:00', $policy->automaticDeadline('2026-10-26 12:00:00')->format('Y-m-d H:i:s'));
    }

    public function testEligibilityFundingAndExecutionRequireSeparatePermissionedActors(): void
    {
        (new RefundEntitlementIssuer())->issueDeliveredOrder(1001, $this->capture(), $this->delivery());
        $claim = (new RefundIntake())->submit($this->user(11), 5001, 'Damaged', 1, 'damaged')['claim'];
        $operation = RefundOperation::where('refund_request_id', $claim->id)->firstOrFail();
        $authority = new RefundAuthority();
        $reviewer = $this->staff(90, ['review_refund_requests']);
        $finance = $this->staff(91, ['approve_refund_funding']);
        $executor = $this->staff(92, ['execute_refund_payments']);
        self::assertSame('eligibility', $authority->decide($reviewer, $operation, 'eligibility', 'approve', 'decision:eligibility:1', 'Evidence meets policy')->authority);
        $this->denied(fn () => $authority->decide($reviewer, $operation, 'funding', 'approve', 'decision:funding:bad', 'Same actor'), 403);
        self::assertSame('funding', $authority->decide($finance, $operation, 'funding', 'approve', 'decision:funding:1', 'Seller funds verified')->authority);
        self::assertSame('execution', $authority->decide($executor, $operation, 'execution', 'approve', 'decision:execution:1', 'Original route approved')->authority);
        self::assertSame(3, $this->table('refund_authorizations')->count());
    }

    public function testSafepayAdapterIsDisabledByDefaultAndUsesExactOriginalOperation(): void
    {
        $history = []; $mock = new MockHandler([
            new Response(200, [], json_encode(['data' => ['action' => ['request_id' => 'refund_op_1']]], JSON_THROW_ON_ERROR)),
            new Response(200, [], json_encode(['data' => ['action' => ['request_id' => 'refund_op_1'], 'refund' => ['state' => 'REFUND_COMPLETED']]], JSON_THROW_ON_ERROR)),
        ]);
        $stack = HandlerStack::create($mock); $stack->push(Middleware::history($history));
        $client = new Client(['handler' => $stack]);
        $base = ['enabled' => true, 'production_approved' => false, 'base_url' => 'https://sandbox.api.getsafepay.com', 'secret' => 'sandbox-secret',
            'merchant_account_reference' => 'merchant:test', 'submit_path' => '/refunds/{payment_reference}',
            'reconcile_path' => '/refunds/{payment_reference}/{provider_operation_reference}', 'operation_reference_path' => 'data.action.request_id', 'state_path' => 'data.refund.state'];
        $adapter = new SafepayRefundProvider($client, $base);
        $instruction = ['payment_reference' => 'track_abc-123', 'amount_minor' => '5950', 'currency' => 'PKR', 'idempotency_key' => 'refund:operation:12345'];
        $submitted = $adapter->submit($instruction);
        self::assertSame('refund_op_1', $submitted['provider_operation_reference']);
        $confirmed = $adapter->reconcile(array_merge($instruction, ['provider_operation_reference' => 'refund_op_1']));
        self::assertSame('confirmed', $confirmed['state']);
        self::assertSame('refund:operation:12345', $history[0]['request']->getHeaderLine('Idempotency-Key'));
        self::assertSame('sandbox-secret', $history[0]['request']->getHeaderLine('X-SFPY-MERCHANT-SECRET'));
        self::assertSame('https://sandbox.api.getsafepay.com/refunds/track_abc-123/refund_op_1', (string) $history[1]['request']->getUri());
        $this->denied(fn () => (new SafepayRefundProvider($client, array_merge($base, ['enabled' => false])))->submit($instruction), 503);
    }

    public function testSafepayWebhookIsAuthenticatedStoredIdempotentlyAndProducesBoundCapture(): void
    {
        $secret = random_bytes(32);
        $config = ['enabled' => true, 'contract' => 'raast_v1', 'aggregator_id' => 'agg_test_1',
            'secret' => base64_encode($secret), 'tolerance_seconds' => 300, 'max_body_bytes' => 10000,
            'payment_reference_path' => 'subject.payment.reference', 'payment_amount_path' => 'subject.payment.amount',
            'payment_currency_path' => 'subject.payment.currency'];
        $timestamp = now('UTC')->toRfc3339String();
        $payload = ['identifier' => 'evt_payment_1', 'webhook_event_type' => 'payment.completed', 'aggregator_id' => 'agg_test_1',
            'subject' => ['payment' => ['reference' => 'track_payment_10', 'amount' => 21800, 'currency' => 'PKR']]];
        $raw = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $headers = ['X-SFPY-EVENT-ID' => 'evt_payment_1', 'X-SFPY-EVENT-TYPE' => 'payment.completed',
            'X-SFPY-AGGREGATOR-ID' => 'agg_test_1', 'X-SFPY-TIMESTAMP' => $timestamp,
            'X-SFPY-SIGNATURE' => 'sha256='.hash_hmac('sha256', $timestamp.'.'.$raw, $secret)];
        $inbox = new SafepayWebhookInbox(new SafepayWebhookVerifier(), new Encrypter(random_bytes(32), 'AES-256-CBC'));
        $event = $inbox->accept($raw, $headers, $config);
        self::assertSame($event->id, $inbox->accept($raw, $headers, $config)->id);
        self::assertSame(1, $this->table('safepay_webhook_events')->count());
        self::assertStringNotContainsString('track_payment_10', $event->payload_ciphertext);
        $bad = $headers; $bad['X-SFPY-SIGNATURE'] = 'sha256='.str_repeat('0', 64);
        $this->denied(fn () => $inbox->accept($raw, $bad, $config), 401);
        self::assertSame(1, $this->table('safepay_webhook_events')->count());
        $staleTime = now('UTC')->subMinutes(10)->toRfc3339String();
        $stale = $headers; $stale['X-SFPY-TIMESTAMP'] = $staleTime;
        $stale['X-SFPY-SIGNATURE'] = 'sha256='.hash_hmac('sha256', $staleTime.'.'.$raw, $secret);
        $this->denied(fn () => $inbox->accept($raw, $stale, $config), 401);
        $mismatchRaw = json_encode(array_merge($payload, ['identifier' => 'evt_other']), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $mismatch = $headers;
        $mismatch['X-SFPY-SIGNATURE'] = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$mismatchRaw, $secret);
        $this->denied(fn () => $inbox->accept($mismatchRaw, $mismatch, $config), 409);
        self::assertSame(1, $this->table('safepay_webhook_events')->count());

        $producer = new RefundTrustedEvidence($inbox, new RefundEntitlementIssuer(), new RefundAllowance());
        $producer->bindPayment(10, ['provider_account_reference' => 'agg_test_1', 'payment_reference' => 'track_payment_10',
            'amount_minor' => '21800', 'currency' => 'PKR', 'binding_reference' => 'checkout-attempt:10']);
        $producer->recordDelivery(1001, ['source' => 'carrier-signed', 'reference' => 'carrier-delivery:1001', 'verified_at' => now()],
            ['trusted_sources' => ['carrier-signed']]);
        self::assertSame(0, $this->table('refund_entitlements')->count());
        self::assertTrue($producer->processWebhook($event, $config));
        self::assertSame(1, $this->table('refund_payment_captures')->count());
        self::assertSame(2, $this->table('refund_entitlements')->count());
        self::assertNotNull($this->table('safepay_webhook_events')->where('id', $event->id)->value('processed_at'));
    }

    public function testDeliveryEvidenceRejectsUntrustedProducerWithoutWriting(): void
    {
        $inbox = new SafepayWebhookInbox(new SafepayWebhookVerifier(), new Encrypter(random_bytes(32), 'AES-256-CBC'));
        $producer = new RefundTrustedEvidence($inbox, new RefundEntitlementIssuer(), new RefundAllowance());
        $this->denied(fn () => $producer->recordDelivery(1001,
            ['source' => 'browser-request', 'reference' => 'delivery:forged', 'verified_at' => now()],
            ['trusted_sources' => ['carrier-signed']]), 403);
        self::assertSame(0, $this->table('refund_delivery_evidence')->count());
    }

    public function testAuthenticatedRefundOutcomeConfirmsOnlyTheOriginalSubmittedOperation(): void
    {
        (new RefundEntitlementIssuer())->issueDeliveredOrder(1001, $this->capture(), $this->delivery());
        $claim = (new RefundIntake())->submit($this->user(11), 5001, 'Damaged', 1, 'damaged')['claim'];
        $operation = RefundOperation::where('refund_request_id', $claim->id)->firstOrFail();
        $allowance = new RefundAllowance();
        $this->table('refund_funding_evidence')->insert(['refund_operation_id' => $operation->id, 'seller_id' => 33,
            'amount_minor' => $operation->amount_minor, 'currency' => 'PKR', 'reference' => 'funding:'.$operation->id, 'verified_at' => now()]);
        $allowance->transition(5001, $operation->operation_key, 'funding_pending', 'event:funding-pending', 'owner assigned', 'finance:91');
        $allowance->transition(5001, $operation->operation_key, 'funded', 'event:funded', 'funding:'.$operation->id);
        $this->table('refund_submission_evidence')->insert(['refund_operation_id' => $operation->id, 'amount_minor' => $operation->amount_minor,
            'currency' => 'PKR', 'provider_account_reference' => 'agg_test_1', 'provider_operation_reference' => 'refund_op_1',
            'payment_reference' => 'track_payment_10', 'reference' => 'submission:'.$operation->id, 'authorized_at' => now()]);
        $allowance->transition(5001, $operation->operation_key, 'submitted', 'event:submitted', 'submission:'.$operation->id);

        $secret = random_bytes(32); $timestamp = now('UTC')->toRfc3339String();
        $config = ['enabled' => true, 'contract' => 'raast_v1', 'aggregator_id' => 'agg_test_1', 'secret' => base64_encode($secret),
            'tolerance_seconds' => 300, 'max_body_bytes' => 10000, 'refund_operation_path' => 'subject.refund.reference'];
        $payload = ['identifier' => 'evt_refund_1', 'webhook_event_type' => 'refund.completed', 'aggregator_id' => 'agg_test_1',
            'subject' => ['refund' => ['reference' => 'refund_op_1']]];
        $raw = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $headers = ['X-SFPY-EVENT-ID' => 'evt_refund_1', 'X-SFPY-EVENT-TYPE' => 'refund.completed',
            'X-SFPY-AGGREGATOR-ID' => 'agg_test_1', 'X-SFPY-TIMESTAMP' => $timestamp,
            'X-SFPY-SIGNATURE' => 'sha256='.hash_hmac('sha256', $timestamp.'.'.$raw, $secret)];
        $inbox = new SafepayWebhookInbox(new SafepayWebhookVerifier(), new Encrypter(random_bytes(32), 'AES-256-CBC'));
        $event = $inbox->accept($raw, $headers, $config);
        $producer = new RefundTrustedEvidence($inbox, new RefundEntitlementIssuer(), $allowance);
        self::assertTrue($producer->processWebhook($event, $config));
        self::assertSame('confirmed', $operation->fresh()->state);
        self::assertSame('confirmed', $this->table('refund_execution_evidence')->where('refund_operation_id', $operation->id)->value('outcome'));
    }

    public function testProviderExecutionRequiresIndependentApprovalsAndReconcilesOriginalAttempt(): void
    {
        (new RefundEntitlementIssuer())->issueDeliveredOrder(1001, $this->capture(), $this->delivery());
        $claim = (new RefundIntake())->submit($this->user(11), 5001, 'Damaged', 1, 'damaged')['claim'];
        $operation = RefundOperation::where('refund_request_id', $claim->id)->firstOrFail();
        $provider = new FixtureRefundProvider();
        $execution = new RefundProviderExecution(new RefundAllowance());
        $this->denied(fn () => $execution->submit($operation->id, $provider));
        self::assertSame(0, $provider->submitCalls);

        $authority = new RefundAuthority();
        $authority->decide($this->staff(90, ['review_refund_requests']), $operation, 'eligibility', 'approve', 'decision:exec:eligibility', 'Eligible');
        $authority->decide($this->staff(91, ['approve_refund_funding']), $operation, 'funding', 'approve', 'decision:exec:funding', 'Funded');
        $authority->decide($this->staff(92, ['execute_refund_payments']), $operation, 'execution', 'approve', 'decision:exec:execution', 'Execute');
        $allowance = new RefundAllowance();
        $allowance->transition(5001, $operation->operation_key, 'funding_pending', 'event:exec:pending', 'finance queue', 'finance:91');
        $this->table('refund_funding_evidence')->insert(['refund_operation_id' => $operation->id, 'seller_id' => 33,
            'amount_minor' => $operation->amount_minor, 'currency' => 'PKR', 'reference' => 'funding:exec', 'verified_at' => now()]);
        $allowance->transition(5001, $operation->operation_key, 'funded', 'event:exec:funded', 'funding:exec');

        self::assertSame('submitted', $execution->submit($operation->id, $provider)->state);
        self::assertSame(1, $provider->submitCalls);
        self::assertSame('submitted', $execution->submit($operation->id, $provider)->state);
        self::assertSame(1, $provider->submitCalls);
        self::assertSame('refund_op_fixture', $this->table('refund_submission_evidence')->where('refund_operation_id', $operation->id)->value('provider_operation_reference'));
        self::assertSame('confirmed', $execution->reconcile($operation->id, $provider)->state);
        self::assertSame(1, $provider->reconcileCalls);
        self::assertSame('confirmed', $execution->reconcile($operation->id, $provider)->state);
        self::assertSame(1, $provider->reconcileCalls);
        self::assertSame('confirmed', $this->table('refund_execution_evidence')->where('refund_operation_id', $operation->id)->value('outcome'));
    }

    private function capture(): array
    {
        return ['provider' => 'safepay', 'provider_account_reference' => 'merchant:test', 'payment_reference' => 'track_payment_10',
            'capture_reference' => 'capture:event:10', 'combined_order_id' => 10, 'total_minor' => '21800', 'currency' => 'PKR',
            'status' => 'captured', 'verified_at' => '2026-10-25 12:00:00'];
    }
    private function delivery(): array { return ['status' => 'delivered', 'reference' => 'delivery:1001', 'verified_at' => now()]; }
    private function user(int $id): User { return (new User())->setRawAttributes(['id' => $id, 'banned' => false]); }
    private function staff(int $id, array $permissions): User { return (new RefundPermissionUser($permissions))->setRawAttributes(['id' => $id, 'banned' => false]); }
    private function table(string $name) { return $this->db->getConnection()->table($name); }
    private function denied(callable $call, int $status = 409): void
    {
        try { $call(); self::fail('Unsafe operation accepted'); } catch (HttpException $e) { self::assertSame($status, $e->getStatusCode()); }
    }
}

class RefundPermissionUser extends User
{
    public function __construct(private array $allowed = []) { parent::__construct(); }
    public function can($abilities, $arguments = []): bool { return in_array($abilities, $this->allowed, true); }
}

class FixtureRefundProvider implements RefundProvider
{
    public int $submitCalls = 0;
    public int $reconcileCalls = 0;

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
        return ['state' => 'confirmed', 'provider_account_reference' => $instruction['expected_provider_account_reference'],
            'provider_operation_reference' => $instruction['provider_operation_reference'], 'payment_reference' => $instruction['payment_reference'],
            'amount_minor' => $instruction['amount_minor'], 'currency' => $instruction['currency'], 'evidence_reference' => 'provider-reconcile:fixture'];
    }
}
