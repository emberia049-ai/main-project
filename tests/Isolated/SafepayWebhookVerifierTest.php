<?php

namespace Tests\Isolated;

use App\Services\SafepayWebhookVerifier;
use Carbon\CarbonImmutable;
use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SafepayWebhookVerifierTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository());
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        parent::tearDown();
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
        } catch (HttpException $e) {
            self::assertSame($expectedCode, $e->getStatusCode(), 'Unexpected status code');
            if ($expectedMessage !== null) {
                self::assertStringContainsString($expectedMessage, $e->getMessage(), 'Unexpected message');
            }
        }
    }

    private function baseConfig(): array
    {
        return [
            'enabled' => true,
            'contract' => 'raast_v1',
            'aggregator_id' => 'agg-001',
            'secret' => base64_encode(random_bytes(32)),
            'max_body_bytes' => 1048576,
            'tolerance_seconds' => 300,
        ];
    }

    public function test_valid_safepay_webhook_passes_verification(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $config = $this->baseConfig();
        $rawBody = json_encode(['identifier' => 'evt-001', 'webhook_event_type' => 'payment.received', 'aggregator_id' => 'agg-001']);
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $secret = base64_decode($config['secret'], true);
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        $headers = [
            'x-sfpy-event-id' => 'evt-001',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $result = $verifier->verify($rawBody, $headers, $config);

        self::assertSame('evt-001', $result['event_id']);
        self::assertSame('payment.received', $result['event_type']);
        self::assertSame('agg-001', $result['aggregator_id']);
        self::assertArrayHasKey('payload_sha256', $result);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $config = $this->baseConfig();
        $rawBody = json_encode(['identifier' => 'evt-002', 'webhook_event_type' => 'payment.received', 'aggregator_id' => 'agg-001']);
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $headers = [
            'x-sfpy-event-id' => 'evt-002',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => 'sha256=' . str_repeat('0', 64),
            'x-sfpy-timestamp' => $timestamp,
        ];

        $this->assertAborts(401, 'Safepay signature mismatch.', function () use ($verifier, $rawBody, $headers, $config) {
            $verifier->verify($rawBody, $headers, $config);
        });
    }

    public function test_missing_required_headers_are_rejected(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $config = $this->baseConfig();
        $rawBody = '{}';
        $headers = [];

        $this->assertAborts(400, 'Missing x-sfpy-event-id header.', function () use ($verifier, $rawBody, $headers, $config) {
            $verifier->verify($rawBody, $headers, $config);
        });
    }

    public function test_invalid_event_id_format_is_rejected(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $config = $this->baseConfig();
        $rawBody = '{}';
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $secret = base64_decode($config['secret'], true);
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        $headers = [
            'x-sfpy-event-id' => 'invalid id with spaces',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $this->assertAborts(400, 'Invalid Safepay event id.', function () use ($verifier, $rawBody, $headers, $config) {
            $verifier->verify($rawBody, $headers, $config);
        });
    }

    public function test_invalid_event_type_format_is_rejected(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $config = $this->baseConfig();
        $rawBody = '{}';
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $secret = base64_decode($config['secret'], true);
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        $headers = [
            'x-sfpy-event-id' => 'evt-003',
            'x-sfpy-event-type' => 'invalid.event.type',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $this->assertAborts(400, 'Unsupported Safepay event type.', function () use ($verifier, $rawBody, $headers, $config) {
            $verifier->verify($rawBody, $headers, $config);
        });
    }

    public function test_aggregator_mismatch_is_rejected(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $config = $this->baseConfig();
        $rawBody = '{}';
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $secret = base64_decode($config['secret'], true);
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        $headers = [
            'x-sfpy-event-id' => 'evt-004',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'wrong-aggregator',
            'x-sfpy-signature' => $signature,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $this->assertAborts(401, 'Safepay aggregator mismatch.', function () use ($verifier, $rawBody, $headers, $config) {
            $verifier->verify($rawBody, $headers, $config);
        });
    }

    public function test_stale_timestamp_is_rejected(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $config = $this->baseConfig();
        $rawBody = '{}';
        $staleTime = CarbonImmutable::now('UTC')->subMinutes(10)->toString();
        $secret = base64_decode($config['secret'], true);
        $signature = 'sha256=' . hash_hmac('sha256', $staleTime . '.' . $rawBody, $secret);
        $headers = [
            'x-sfpy-event-id' => 'evt-005',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature,
            'x-sfpy-timestamp' => $staleTime,
        ];

        $this->assertAborts(401, 'Stale Safepay webhook.', function () use ($verifier, $rawBody, $headers, $config) {
            $verifier->verify($rawBody, $headers, $config);
        });
    }

    public function test_disabled_webhook_is_rejected(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $config = $this->baseConfig();
        $config['enabled'] = false;

        $this->assertAborts(503, 'Safepay webhook ingestion is not activated.', function () use ($verifier, $config) {
            $verifier->verify('{}', [], $config);
        });
    }

    public function test_wrong_contract_is_rejected(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $config = $this->baseConfig();
        $config['contract'] = 'wrong_contract';

        $this->assertAborts(503, 'Merchant-confirmed Safepay webhook contract is required.', function () use ($verifier, $config) {
            $verifier->verify('{}', [], $config);
        });
    }

    public function test_previous_secret_rotation_works(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $oldSecret = base64_encode(random_bytes(32));
        $newSecret = base64_encode(random_bytes(32));
        $config = $this->baseConfig();
        $config['secret'] = $newSecret;
        $config['previous_secret'] = $oldSecret;
        $rawBody = json_encode(['identifier' => 'evt-006', 'webhook_event_type' => 'payment.received', 'aggregator_id' => 'agg-001']);
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $oldSecretDecoded = base64_decode($oldSecret, true);
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $oldSecretDecoded);
        $headers = [
            'x-sfpy-event-id' => 'evt-006',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $result = $verifier->verify($rawBody, $headers, $config);

        self::assertSame('evt-006', $result['event_id']);
    }

    public function test_invalid_json_body_is_rejected(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $config = $this->baseConfig();
        $rawBody = 'not json';
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $secret = base64_decode($config['secret'], true);
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        $headers = [
            'x-sfpy-event-id' => 'evt-007',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $this->assertAborts(400, 'Invalid Safepay JSON.', function () use ($verifier, $rawBody, $headers, $config) {
            $verifier->verify($rawBody, $headers, $config);
        });
    }

    public function test_header_body_identity_mismatch_is_rejected(): void
    {
        $verifier = new SafepayWebhookVerifier();
        $config = $this->baseConfig();
        $rawBody = json_encode(['identifier' => 'evt-different', 'webhook_event_type' => 'payment.received', 'aggregator_id' => 'agg-001']);
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $secret = base64_decode($config['secret'], true);
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        $headers = [
            'x-sfpy-event-id' => 'evt-008',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $this->assertAborts(409, 'Safepay header and body identity mismatch.', function () use ($verifier, $rawBody, $headers, $config) {
            $verifier->verify($rawBody, $headers, $config);
        });
    }
}
