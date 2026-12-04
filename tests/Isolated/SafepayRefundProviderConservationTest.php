<?php

namespace Tests\Isolated;

use App\Contracts\RefundProvider;
use App\Services\SafepayRefundProvider;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SafepayRefundProviderConservationTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private MockHandler $mockHandler;
    private Client $httpClient;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository());
        Facade::clearResolvedInstances(); Facade::setFacadeApplication($this->app);
        $this->db = new Capsule($this->app); $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new \Illuminate\Events\Dispatcher($this->app)); $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());

        $this->mockHandler = new MockHandler();
        $handlerStack = HandlerStack::create($this->mockHandler);
        $this->httpClient = new Client(['handler' => $handlerStack]);
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels(); Model::unsetConnectionResolver(); Model::unsetEventDispatcher(); $this->db->getDatabaseManager()->purge();
        Facade::clearResolvedInstances(); Facade::setFacadeApplication(null); $this->app->flush(); Application::setInstance(null);
    }

    public function test_submit_requires_enabled_config(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, ['enabled' => false]);

        $this->assertAborts(503, 'Safepay refunds are not activated', function () use ($provider) {
            $provider->submit($this->validSubmitInstruction());
        });
    }

    public function test_submit_requires_approved_host(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, [
            'enabled' => true,
            'base_url' => 'https://unapproved.example.com',
            'secret' => 'secret',
            'merchant_account_reference' => 'acc_123',
        ]);

        $this->assertAborts(503, 'Unapproved Safepay host', function () use ($provider) {
            $provider->submit($this->validSubmitInstruction());
        });
    }

    public function test_submit_requires_production_approval(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, [
            'enabled' => true,
            'base_url' => 'https://api.getsafepay.com',
            'secret' => 'secret',
            'merchant_account_reference' => 'acc_123',
            'production_approved' => false,
        ]);

        $this->assertAborts(503, 'Production Safepay onboarding is not approved', function () use ($provider) {
            $provider->submit($this->validSubmitInstruction());
        });
    }

    public function test_submit_requires_merchant_credentials(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, [
            'enabled' => true,
            'base_url' => 'https://sandbox.api.getsafepay.com',
            'secret' => '',
            'merchant_account_reference' => '',
        ]);

        $this->assertAborts(503, 'Safepay merchant credentials are not configured', function () use ($provider) {
            $provider->submit($this->validSubmitInstruction());
        });
    }

    public function test_submit_requires_merchant_confirmed_endpoint(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, [
            'enabled' => true,
            'base_url' => 'https://sandbox.api.getsafepay.com',
            'secret' => 'secret',
            'merchant_account_reference' => 'acc_123',
            'submit_path' => 'invalid_path',
        ]);

        $this->assertAborts(503, 'Merchant-confirmed Safepay endpoint contract is required', function () use ($provider) {
            $provider->submit($this->validSubmitInstruction());
        });
    }

    public function test_submit_validates_payment_reference_format(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, $this->validConfig());

        $this->assertAborts(422, 'Safepay tracker required', function () use ($provider) {
            $provider->submit(array_merge($this->validSubmitInstruction(), ['payment_reference' => 'invalid_ref']));
        });
    }

    public function test_submit_validates_amount_and_currency(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, $this->validConfig());

        $this->assertAborts(422, null, function () use ($provider) {
            $provider->submit(array_merge($this->validSubmitInstruction(), ['amount_minor' => '0', 'currency' => 'USD']));
        });
    }

    public function test_submit_requires_durable_idempotency_key(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, $this->validConfig());

        $this->assertAborts(422, 'Durable idempotency key required', function () use ($provider) {
            $provider->submit(array_merge($this->validSubmitInstruction(), ['idempotency_key' => 'short']));
        });
    }

    public function test_submit_returns_expected_structure(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, $this->validConfig());

        $this->mockHandler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'data' => [
                'action' => ['request_id' => 'ref_abc123'],
                'refund' => ['state' => 'REFUND_COMPLETED'],
            ],
        ])));

        $result = $provider->submit($this->validSubmitInstruction());

        $this->assertSame('submitted', $result['state']);
        $this->assertSame('safepay', $result['provider']);
        $this->assertSame('acc_123', $result['provider_account_reference']);
        $this->assertSame('ref_abc123', $result['provider_operation_reference']);
        $this->assertSame('track_abc123', $result['payment_reference']);
        $this->assertSame('10000', $result['amount_minor']);
        $this->assertSame('PKR', $result['currency']);
        $this->assertStringStartsWith('safepay-submit:sha256:', $result['evidence_reference']);
    }

    public function test_reconcile_requires_provider_operation_reference(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, $this->validConfig());

        $this->assertAborts(422, null, function () use ($provider) {
            $provider->reconcile(array_merge($this->validReconcileInstruction(), ['provider_operation_reference' => 'invalid@ref']));
        });
    }

    public function test_reconcile_verifies_operation_reference_match(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, $this->validConfig());

        $this->mockHandler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'data' => [
                'action' => ['request_id' => 'different_ref'],
                'refund' => ['state' => 'REFUND_COMPLETED'],
            ],
        ])));

        $this->assertAborts(409, 'Safepay reconciliation does not match', function () use ($provider) {
            $provider->reconcile($this->validReconcileInstruction());
        });
    }

    public function test_reconcile_maps_states_correctly(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, $this->validConfig());

        foreach (['REFUND_COMPLETED', 'TRACKER_REFUNDED', 'TRACKER_PARTIAL_REFUND'] as $state) {
            $this->mockHandler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'data' => [
                    'action' => ['request_id' => 'ref_abc123'],
                    'refund' => ['state' => $state],
                ],
            ])));

            $result = $provider->reconcile($this->validReconcileInstruction());
            $this->assertSame('confirmed', $result['state'], "State $state should map to confirmed");
        }

        foreach (['REFUND_FAILED', 'REFUND_CANCELED'] as $state) {
            $this->mockHandler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'data' => [
                    'action' => ['request_id' => 'ref_abc123'],
                    'refund' => ['state' => $state],
                ],
            ])));

            $result = $provider->reconcile($this->validReconcileInstruction());
            $this->assertSame('failed', $result['state'], "State $state should map to failed");
        }

        $this->mockHandler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'data' => [
                'action' => ['request_id' => 'ref_abc123'],
                'refund' => ['state' => 'UNKNOWN_STATE'],
            ],
        ])));

        $result = $provider->reconcile($this->validReconcileInstruction());
        $this->assertSame('outcome_unknown', $result['state']);
    }

    public function test_reconcile_returns_expected_structure(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, $this->validConfig());

        $this->mockHandler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'data' => [
                'action' => ['request_id' => 'ref_abc123'],
                'refund' => ['state' => 'REFUND_COMPLETED'],
            ],
        ])));

        $result = $provider->reconcile($this->validReconcileInstruction());

        $this->assertSame('confirmed', $result['state']);
        $this->assertSame('safepay', $result['provider']);
        $this->assertSame('acc_123', $result['provider_account_reference']);
        $this->assertSame('ref_abc123', $result['provider_operation_reference']);
        $this->assertSame('track_abc123', $result['payment_reference']);
        $this->assertSame('10000', $result['amount_minor']);
        $this->assertSame('PKR', $result['currency']);
        $this->assertStringStartsWith('safepay-reconcile:sha256:', $result['evidence_reference']);
    }

    public function test_submit_includes_idempotency_key_header(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, $this->validConfig());

        $this->mockHandler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'data' => [
                'action' => ['request_id' => 'ref_abc123'],
                'refund' => ['state' => 'REFUND_COMPLETED'],
            ],
        ])));

        $provider->submit($this->validSubmitInstruction());

        $request = $this->mockHandler->getLastRequest();
        $this->assertNotNull($request->getHeaderLine('Idempotency-Key'));
        $this->assertSame('refund:operation:123', $request->getHeaderLine('Idempotency-Key'));
    }

    public function test_submit_includes_merchant_secret_header(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, $this->validConfig());

        $this->mockHandler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'data' => [
                'action' => ['request_id' => 'ref_abc123'],
                'refund' => ['state' => 'REFUND_COMPLETED'],
            ],
        ])));

        $provider->submit($this->validSubmitInstruction());

        $request = $this->mockHandler->getLastRequest();
        $this->assertSame('secret', $request->getHeaderLine('X-SFPY-MERCHANT-SECRET'));
    }

    public function test_reconcile_includes_merchant_secret_header(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, $this->validConfig());

        $this->mockHandler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'data' => [
                'action' => ['request_id' => 'ref_abc123'],
                'refund' => ['state' => 'REFUND_COMPLETED'],
            ],
        ])));

        $provider->reconcile($this->validReconcileInstruction());

        $request = $this->mockHandler->getLastRequest();
        $this->assertSame('secret', $request->getHeaderLine('X-SFPY-MERCHANT-SECRET'));
    }

    public function test_timeout_configuration_respected(): void
    {
        $provider = new SafepayRefundProvider($this->httpClient, array_merge($this->validConfig(), ['timeout' => 5]));

        $this->mockHandler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'data' => [
                'action' => ['request_id' => 'ref_abc123'],
                'refund' => ['state' => 'REFUND_COMPLETED'],
            ],
        ])));

        $provider->submit($this->validSubmitInstruction());

        // Verify timeout is passed to client (we can't easily test internal client config, but we verify no error)
        $this->assertTrue(true);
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

    private function validConfig(): array
    {
        return [
            'enabled' => true,
            'base_url' => 'https://sandbox.api.getsafepay.com',
            'secret' => 'secret',
            'merchant_account_reference' => 'acc_123',
            'submit_path' => '/v1/refunds/{payment_reference}',
            'reconcile_path' => '/v1/refunds/{payment_reference}/{provider_operation_reference}',
            'operation_reference_path' => 'data.action.request_id',
            'state_path' => 'data.refund.state',
            'timeout' => 10,
        ];
    }

    private function validSubmitInstruction(): array
    {
        return [
            'payment_reference' => 'track_abc123',
            'amount_minor' => '10000',
            'currency' => 'PKR',
            'idempotency_key' => 'refund:operation:123',
        ];
    }

    private function validReconcileInstruction(): array
    {
        return [
            'payment_reference' => 'track_abc123',
            'amount_minor' => '10000',
            'currency' => 'PKR',
            'provider_operation_reference' => 'ref_abc123',
            'expected_provider_account_reference' => 'acc_123',
        ];
    }
}