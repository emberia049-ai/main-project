<?php

namespace Tests\Isolated;

use App\Services\SafepayWebhookInbox;
use App\Services\SafepayWebhookVerifier;
use Carbon\CarbonImmutable;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SafepayWebhookInboxTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private Encrypter $encrypter;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository([
            'refunds' => [
                'safepay' => [
                    'webhook' => [
                        'enabled' => true,
                        'contract' => 'raast_v1',
                        'aggregator_id' => 'agg-001',
                        'secret' => base64_encode(random_bytes(32)),
                        'previous_secret' => null,
                        'tolerance_seconds' => 300,
                        'max_body_bytes' => 1048576,
                    ],
                ],
            ],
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

        $this->encrypter = new Encrypter(str_repeat('t', 32), 'aes-256-cbc');
        $this->app->instance('encrypter', $this->encrypter);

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
        parent::tearDown();
    }

    public function test_first_acceptance_stores_event_and_returns_it(): void
    {
        $inbox = new SafepayWebhookInbox(
            new SafepayWebhookVerifier(),
            $this->encrypter
        );

        $rawBody = json_encode(['identifier' => 'evt-inbox-1', 'webhook_event_type' => 'payment.received', 'aggregator_id' => 'agg-001']);
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $secret = base64_decode($this->app->make('config')->get('refunds.safepay.webhook.secret'), true);
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        $headers = [
            'x-sfpy-event-id' => 'evt-inbox-1',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $event = $inbox->accept($rawBody, $headers);

        self::assertNotNull($event->id);
        self::assertSame('evt-inbox-1', $event->event_id);
        self::assertSame('payment.received', $event->event_type);
        self::assertSame('agg-001', $event->aggregator_id);
        self::assertNotNull($event->payload_ciphertext);
        self::assertNotNull($event->signed_at);
        self::assertNotNull($event->received_at);

        // Payload round-trips through encryption/decryption with integrity check
        $payload = $inbox->payload($event);
        self::assertSame('evt-inbox-1', $payload['identifier']);
        self::assertSame('payment.received', $payload['webhook_event_type']);
        self::assertSame('agg-001', $payload['aggregator_id']);
    }

    public function test_replay_with_same_event_id_returns_existing_event_idempotently(): void
    {
        $inbox = new SafepayWebhookInbox(
            new SafepayWebhookVerifier(),
            $this->encrypter
        );

        $rawBody = json_encode(['identifier' => 'evt-inbox-2', 'webhook_event_type' => 'payment.received', 'aggregator_id' => 'agg-001']);
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $secret = base64_decode($this->app->make('config')->get('refunds.safepay.webhook.secret'), true);
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        $headers = [
            'x-sfpy-event-id' => 'evt-inbox-2',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $first = $inbox->accept($rawBody, $headers);
        $second = $inbox->accept($rawBody, $headers);

        self::assertSame($first->id, $second->id, 'Replay returns the same event row');
        self::assertSame(1, $this->table('safepay_webhook_events')->where('event_id', 'evt-inbox-2')->count(), 'Only one row stored');
    }

    public function test_replay_with_different_event_type_is_rejected(): void
    {
        $inbox = new SafepayWebhookInbox(
            new SafepayWebhookVerifier(),
            $this->encrypter
        );

        $rawBody1 = json_encode(['identifier' => 'evt-inbox-3', 'webhook_event_type' => 'payment.received', 'aggregator_id' => 'agg-001']);
        $rawBody2 = json_encode(['identifier' => 'evt-inbox-3', 'webhook_event_type' => 'refund.processed', 'aggregator_id' => 'agg-001']);
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $secret = base64_decode($this->app->make('config')->get('refunds.safepay.webhook.secret'), true);
        $signature1 = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody1, $secret);
        $signature2 = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody2, $secret);
        $headers1 = [
            'x-sfpy-event-id' => 'evt-inbox-3',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature1,
            'x-sfpy-timestamp' => $timestamp,
        ];
        $headers2 = [
            'x-sfpy-event-id' => 'evt-inbox-3',
            'x-sfpy-event-type' => 'refund.processed',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature2,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $inbox->accept($rawBody1, $headers1);

        $this->assertAborts(409, 'Safepay event id conflict.', function () use ($inbox, $rawBody2, $headers2) {
            $inbox->accept($rawBody2, $headers2);
        });
    }

    public function test_replay_with_different_payload_is_rejected(): void
    {
        $inbox = new SafepayWebhookInbox(
            new SafepayWebhookVerifier(),
            $this->encrypter
        );

        $rawBody1 = json_encode(['identifier' => 'evt-inbox-4', 'webhook_event_type' => 'payment.received', 'aggregator_id' => 'agg-001', 'amount' => 100]);
        $rawBody2 = json_encode(['identifier' => 'evt-inbox-4', 'webhook_event_type' => 'payment.received', 'aggregator_id' => 'agg-001', 'amount' => 200]);
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $secret = base64_decode($this->app->make('config')->get('refunds.safepay.webhook.secret'), true);
        $signature1 = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody1, $secret);
        $signature2 = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody2, $secret);
        $headers1 = [
            'x-sfpy-event-id' => 'evt-inbox-4',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature1,
            'x-sfpy-timestamp' => $timestamp,
        ];
        $headers2 = [
            'x-sfpy-event-id' => 'evt-inbox-4',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature2,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $inbox->accept($rawBody1, $headers1);

        $this->assertAborts(409, 'Safepay event id conflict.', function () use ($inbox, $rawBody2, $headers2) {
            $inbox->accept($rawBody2, $headers2);
        });
    }

    public function test_payload_integrity_hash_matches_stored_value(): void
    {
        $inbox = new SafepayWebhookInbox(
            new SafepayWebhookVerifier(),
            $this->encrypter
        );

        $rawBody = json_encode(['identifier' => 'evt-inbox-5', 'webhook_event_type' => 'payment.received', 'aggregator_id' => 'agg-001']);
        $timestamp = CarbonImmutable::now('UTC')->toString();
        $secret = base64_decode($this->app->make('config')->get('refunds.safepay.webhook.secret'), true);
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        $headers = [
            'x-sfpy-event-id' => 'evt-inbox-5',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => $signature,
            'x-sfpy-timestamp' => $timestamp,
        ];

        $event = $inbox->accept($rawBody, $headers);

        $stored = $this->table('safepay_webhook_events')->where('id', $event->id)->first();
        self::assertSame(hash('sha256', $rawBody), $stored->payload_sha256, 'Stored hash matches raw body hash');

        // Payload round-trips correctly
        $payload = $inbox->payload($event);
        self::assertSame('evt-inbox-5', $payload['identifier']);
    }

    public function test_invalid_webhook_body_is_rejected_before_storage(): void
    {
        $inbox = new SafepayWebhookInbox(
            new SafepayWebhookVerifier(),
            $this->encrypter
        );

        $headers = [
            'x-sfpy-event-id' => 'evt-inbox-bad',
            'x-sfpy-event-type' => 'payment.received',
            'x-sfpy-aggregator-id' => 'agg-001',
            'x-sfpy-signature' => 'sha256=' . str_repeat('0', 64),
            'x-sfpy-timestamp' => CarbonImmutable::now('UTC')->toString(),
        ];

        $this->assertAborts(401, 'Safepay signature mismatch.', function () use ($inbox, $headers) {
            $inbox->accept('{}', $headers);
        });

        self::assertSame(0, $this->table('safepay_webhook_events')->count(), 'No row stored on rejected webhook');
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

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }

    private function schema(): void
    {
        Schema::create('safepay_webhook_events', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('event_id')->unique();
            $table->string('event_type', 64)->index();
            $table->string('aggregator_id');
            $table->char('payload_sha256', 64);
            $table->longText('payload_ciphertext');
            $table->timestamp('signed_at');
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->string('processing_error', 255)->nullable();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->timestamp('next_attempt_at')->nullable()->index();
        });
    }
}
