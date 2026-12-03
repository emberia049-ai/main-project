<?php

namespace Tests\Isolated;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\Models\User;
use App\Services\ManualCodPaymentConfirmation;
use App\Services\PaymentConfirmation;
use App\Services\PaymentIntentRecorder;
use App\Services\PaymentGateway\GatewayResult;
use App\Services\PaymentGateway\RazorpayGateway;
use App\Services\PaymentGateway\StripeGateway;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PaymentSettlementGapTest extends TestCase
{
    private Application $app;
    private Capsule $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository([
            'app' => ['locale' => 'en'],
            'payments' => [
                'stripe' => ['enabled' => false, 'currency' => 'PKR', 'minor_unit' => 100, 'secret' => '', 'webhook_secret' => ''],
                'razorpay' => ['enabled' => false, 'currency' => 'PKR', 'key' => '', 'secret' => '', 'webhook_secret' => ''],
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

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));

        // Auth facade - no authenticated user in isolated tests
        $this->app->instance('auth', new class {
            public function user(): ?object { return null; }
            public function check(): bool { return false; }
            public function id(): ?int { return null; }
            public function guest(): bool { return true; }
        });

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

    /* =================== PaymentIntentRecorder state transitions =================== */

    public function test_intent_create_then_transition_paid_sets_order_paid(): void
    {
        $recorder = new PaymentIntentRecorder();
        $order = $this->order(1, 1, 'pending', 'unpaid', 250.00, 11);

        $intent = $recorder->create($order);

        $this->assertSame('pending', $intent->status);
        $this->assertSame(250.00, (float) $intent->amount);

        $updated = $recorder->transition($order, 'paid');

        $this->assertSame('paid', $updated->status);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('paid', $order->orderDetails()->first()->payment_status);
    }

    public function test_intent_transition_pending_to_failed_is_allowed(): void
    {
        $recorder = new PaymentIntentRecorder();
        $order = $this->order(2, 1, 'pending', 'unpaid', 100.00, 11);
        $recorder->create($order);

        $updated = $recorder->transition($order, 'failed');

        $this->assertSame('failed', $updated->status);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_intent_transition_pending_to_cancelled_is_allowed(): void
    {
        $recorder = new PaymentIntentRecorder();
        $order = $this->order(3, 1, 'pending', 'unpaid', 100.00, 11);
        $recorder->create($order);

        $updated = $recorder->transition($order, 'cancelled');

        $this->assertSame('cancelled', $updated->status);
        // Intent status 'cancelled' maps to order payment_status 'unpaid'
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_intent_transition_paid_to_paid_is_rejected(): void
    {
        $recorder = new PaymentIntentRecorder();
        $order = $this->order(4, 1, 'pending', 'unpaid', 100.00, 11);
        $recorder->create($order);
        $recorder->transition($order, 'paid');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('This payment is already paid.');

        $recorder->transition($order, 'paid');
    }

    public function test_intent_transition_failed_to_paid_is_rejected(): void
    {
        $recorder = new PaymentIntentRecorder();
        $order = $this->order(5, 1, 'pending', 'unpaid', 100.00, 11);
        $recorder->create($order);
        $recorder->transition($order, 'failed');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('That payment status change is not allowed.');

        $recorder->transition($order, 'paid');
    }

    public function test_intent_create_for_non_pending_order_is_rejected(): void
    {
        $recorder = new PaymentIntentRecorder();
        $order = $this->order(6, 1, 'delivered', 'paid', 100.00, 11);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('This order is not pending.');

        $recorder->create($order);
    }

    public function test_intent_idempotent_create_returns_existing(): void
    {
        $recorder = new PaymentIntentRecorder();
        $order = $this->order(7, 1, 'pending', 'unpaid', 100.00, 11);

        $first = $recorder->create($order);
        $second = $recorder->create($order);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $this->table('payment_intents')->where('order_id', $order->id)->count());
    }

    /* =================== PaymentConfirmation idempotency + amount/currency =================== */

    public function test_confirmation_is_idempotent_replay_does_not_double_credit(): void
    {
        $recorder = new PaymentIntentRecorder();
        $confirmation = new PaymentConfirmation($recorder);
        $order = $this->order(8, 1, 'pending', 'unpaid', 250.00, 11);
        $intent = $recorder->create($order);
        $this->attachGatewayReference($intent, 'stripe', 'pi_test_001');

        $result = new GatewayResult('paid', 'pi_test_001', null, [
            'order_id' => $order->id,
            'amount_minor' => 25000,
            'currency' => 'PKR',
        ]);

        $first = $confirmation->confirm('stripe', 'pi_test_001', $result);
        $second = $confirmation->confirm('stripe', 'pi_test_001', $result);

        $this->assertSame($first->id, $second->id);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_confirmation_rejects_wrong_gateway(): void
    {
        $recorder = new PaymentIntentRecorder();
        $confirmation = new PaymentConfirmation($recorder);
        $order = $this->order(9, 1, 'pending', 'unpaid', 250.00, 11);
        $intent = $recorder->create($order);
        $this->attachGatewayReference($intent, 'stripe', 'pi_test_002');

        $result = new GatewayResult('paid', 'pi_test_002', null, [
            'order_id' => $order->id,
            'amount_minor' => 25000,
            'currency' => 'PKR',
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('That payment reference is not known.');

        $confirmation->confirm('razorpay', 'pi_test_002', $result);
    }

    public function test_confirmation_rejects_wrong_order_identity(): void
    {
        $recorder = new PaymentIntentRecorder();
        $confirmation = new PaymentConfirmation($recorder);
        $order = $this->order(10, 1, 'pending', 'unpaid', 250.00, 11);
        $intent = $recorder->create($order);
        $this->attachGatewayReference($intent, 'stripe', 'pi_test_003');

        $result = new GatewayResult('paid', 'pi_test_003', null, [
            'order_id' => 999,
            'amount_minor' => 25000,
            'currency' => 'PKR',
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('The gateway result does not match this order.');

        $confirmation->confirm('stripe', 'pi_test_003', $result);
    }

    public function test_confirmation_rejects_amount_mismatch(): void
    {
        $recorder = new PaymentIntentRecorder();
        $confirmation = new PaymentConfirmation($recorder);
        $order = $this->order(11, 1, 'pending', 'unpaid', 250.00, 11);
        $intent = $recorder->create($order);
        $this->attachGatewayReference($intent, 'stripe', 'pi_test_004');

        $result = new GatewayResult('paid', 'pi_test_004', null, [
            'order_id' => $order->id,
            'amount_minor' => 99999,
            'currency' => 'PKR',
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('The gateway amount or currency does not match this order.');

        $confirmation->confirm('stripe', 'pi_test_004', $result);
    }

    public function test_confirmation_rejects_currency_mismatch(): void
    {
        $recorder = new PaymentIntentRecorder();
        $confirmation = new PaymentConfirmation($recorder);
        $order = $this->order(12, 1, 'pending', 'unpaid', 250.00, 11);
        $intent = $recorder->create($order);
        $this->attachGatewayReference($intent, 'stripe', 'pi_test_005');

        $result = new GatewayResult('paid', 'pi_test_005', null, [
            'order_id' => $order->id,
            'amount_minor' => 25000,
            'currency' => 'USD',
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('The gateway amount or currency does not match this order.');

        $confirmation->confirm('stripe', 'pi_test_005', $result);
    }

    public function test_confirmation_rejects_non_pending_intent(): void
    {
        $recorder = new PaymentIntentRecorder();
        $confirmation = new PaymentConfirmation($recorder);
        $order = $this->order(13, 1, 'pending', 'unpaid', 250.00, 11, 'wallet');
        $intent = $recorder->create($order);
        $recorder->transition($order, 'paid');
        $this->attachGatewayReference($intent, 'stripe', 'pi_test_006');

        // Intent is already 'paid', result is 'failed' - cannot change
        $result = new GatewayResult('failed', 'pi_test_006', null, [
            'order_id' => $order->id,
            'amount_minor' => 25000,
            'currency' => 'PKR',
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('This payment can no longer change status.');

        $confirmation->confirm('stripe', 'pi_test_006', $result);
    }

    /* =================== Gateway fail-closed + sandbox =================== */

    public function test_stripe_gateway_disabled_throws_503(): void
    {
        $gateway = new StripeGateway();

        $this->assertAborts(503, 'The payment gateway is disabled.', function () use ($gateway) {
            $order = $this->order(14, 1, 'pending', 'unpaid', 100.00, 11);
            $intent = new class {
                public $id = 1;
                public $amount = 100.00;
                public $gateway_reference = null;
            };
            $gateway->createReference($order, $intent);
        });
    }

    public function test_stripe_gateway_webhook_disabled_throws_503(): void
    {
        $gateway = new StripeGateway();

        $this->assertAborts(503, 'The payment gateway webhook is not configured.', function () use ($gateway) {
            $gateway->verifyWebhook('{}', []);
        });
    }

    public function test_razorpay_gateway_disabled_throws_502(): void
    {
        $gateway = new RazorpayGateway();

        // Razorpay wraps client() errors inside createReference as 502
        $this->assertAborts(502, 'The payment gateway call failed.', function () use ($gateway) {
            $order = $this->order(15, 1, 'pending', 'unpaid', 100.00, 11);
            $intent = new class {
                public $id = 1;
                public $amount = 100.00;
                public $gateway_reference = null;
            };
            $gateway->createReference($order, $intent);
        });
    }

    public function test_razorpay_gateway_invalid_signature_throws_400(): void
    {
        // Set webhook_secret so we reach the signature check
        $this->app->instance('config', new Repository([
            'app' => ['locale' => 'en'],
            'payments' => [
                'stripe' => ['enabled' => false, 'currency' => 'PKR', 'minor_unit' => 100, 'secret' => '', 'webhook_secret' => ''],
                'razorpay' => ['enabled' => false, 'currency' => 'PKR', 'key' => '', 'secret' => '', 'webhook_secret' => 'test_secret'],
            ],
        ]));

        $gateway = new RazorpayGateway();

        $this->assertAborts(400, 'The payment gateway signature is invalid.', function () use ($gateway) {
            $gateway->verifyWebhook('{}', ['X-Razorpay-Signature' => 'invalid']);
        });
    }

    public function test_gateway_result_is_confirmed_only_when_paid(): void
    {
        $pending = new GatewayResult('pending', 'ref_001', null, []);
        $paid = new GatewayResult('paid', 'ref_002', null, []);
        $failed = new GatewayResult('failed', 'ref_003', null, []);

        $this->assertFalse($pending->isConfirmed());
        $this->assertTrue($paid->isConfirmed());
        $this->assertFalse($failed->isConfirmed());
    }

    public function test_gateway_result_order_id_extraction(): void
    {
        $result = new GatewayResult('paid', 'ref_001', null, ['order_id' => '42']);
        $this->assertSame(42, $result->orderId());

        $result2 = new GatewayResult('paid', 'ref_002', null, []);
        $this->assertNull($result2->orderId());
    }

    /* =================== ManualCodPaymentConfirmation amount matching =================== */

    public function test_cod_confirmation_matches_exact_amount(): void
    {
        $confirmation = new ManualCodPaymentConfirmation();
        $order = $this->order(16, 1, 'pending', 'unpaid', 250.00, 11, 'cash_on_delivery');
        $this->codCollection($order->id, $order->assign_delivery_boy, 250.00);
        $actor = $this->user(90, 'admin');

        $result = $confirmation->confirm($order->id, $actor);

        $this->assertTrue($result['changed']);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_cod_confirmation_rejects_amount_mismatch(): void
    {
        $confirmation = new ManualCodPaymentConfirmation();
        $order = $this->order(17, 1, 'pending', 'unpaid', 250.00, 11, 'cash_on_delivery');
        $this->codCollection($order->id, $order->assign_delivery_boy, 100.00);
        $actor = $this->user(90, 'admin');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('A matching courier cash-collection record is required before confirming payment.');

        $confirmation->confirm($order->id, $actor);
    }

    public function test_cod_confirmation_rejects_non_cod_order(): void
    {
        $confirmation = new ManualCodPaymentConfirmation();
        $order = $this->order(18, 1, 'pending', 'unpaid', 250.00, 11, 'wallet');
        $actor = $this->user(90, 'admin');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('Manual confirmation is limited to collected cash-on-delivery orders.');

        $confirmation->confirm($order->id, $actor);
    }

    public function test_cod_confirmation_already_paid_is_idempotent(): void
    {
        $confirmation = new ManualCodPaymentConfirmation();
        $order = $this->order(19, 1, 'pending', 'paid', 250.00, 11);
        $actor = $this->user(90, 'admin');

        $result = $confirmation->confirm($order->id, $actor);

        $this->assertFalse($result['changed']);
    }

    /* =================== Minor-unit rounding oracle =================== */

    public function test_stripe_minor_units_rounds_correctly(): void
    {
        $gateway = new StripeGateway();

        $this->app->instance('config', new Repository([
            'payments' => [
                'stripe' => ['enabled' => true, 'currency' => 'PKR', 'minor_unit' => 100, 'secret' => 'sk_test_xxx', 'webhook_secret' => ''],
            ],
        ]));

        $this->assertSame(2500, $this->invokePrivate($gateway, 'minorUnits', [25.00]));
        $this->assertSame(1000, $this->invokePrivate($gateway, 'minorUnits', [10.00]));
        $this->assertSame(1, $this->invokePrivate($gateway, 'minorUnits', [0.01]));
    }

    public function test_razorpay_amount_in_minor_units_rounds_correctly(): void
    {
        $gateway = new RazorpayGateway();

        $this->app->instance('config', new Repository([
            'payments' => [
                'razorpay' => ['enabled' => true, 'currency' => 'PKR', 'key' => 'rzp_test_xxx', 'secret' => 'secret_xxx', 'webhook_secret' => ''],
            ],
        ]));

        $this->assertSame(2500, $this->invokePrivate($gateway, 'amountInMinorUnits', [25.00]));
        $this->assertSame(1000, $this->invokePrivate($gateway, 'amountInMinorUnits', [10.00]));
        $this->assertSame(1, $this->invokePrivate($gateway, 'amountInMinorUnits', [0.01]));
    }

    /* =================== Helpers =================== */

    private function order(int $id, int $userId, string $deliveryStatus, string $paymentStatus, float $grandTotal, int $deliveryBoyId, string $paymentType = 'wallet'): Order
    {
        $orderId = $this->table('orders')->insertGetId([
            'id' => $id,
            'user_id' => $userId,
            'code' => 'ORD-' . $id,
            'delivery_status' => $deliveryStatus,
            'payment_status' => $paymentStatus,
            'payment_type' => $paymentType,
            'delivery_viewed' => '0',
            'payment_status_viewed' => '0',
            'grand_total' => $grandTotal,
            'assign_delivery_boy' => $deliveryBoyId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->table('order_details')->insert([
            'id' => $id * 100 + 1,
            'order_id' => $orderId,
            'seller_id' => 11,
            'product_id' => 1,
            'price' => $grandTotal,
            'tax' => 0,
            'shipping_cost' => 0,
            'shipping_type' => 'standard',
            'quantity' => 1,
            'variation' => 'default',
            'item_skin' => 'default',
            'delivery_status' => $deliveryStatus,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Order::findOrFail($orderId);
    }

    private function attachGatewayReference(object $intent, string $gateway, string $reference): void
    {
        $this->table('payment_intents')->where('id', $intent->id)->update([
            'gateway' => $gateway,
            'gateway_reference' => $reference,
        ]);
    }

    private function codCollection(int $orderId, int $deliveryBoyId, float $amount): void
    {
        $this->table('courier_cod_collections')->insert([
            'order_id' => $orderId,
            'delivery_boy_id' => $deliveryBoyId,
            'amount' => $amount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function user(int $id, string $userType): User
    {
        $this->table('users')->insert([
            'id' => $id,
            'name' => 'User ' . $id,
            'email' => 'user' . $id . '@test.com',
            'user_type' => $userType,
            'banned' => false,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    private function invokePrivate(object $object, string $method, array $args = [])
    {
        $reflection = new \ReflectionMethod($object, $method);
        $reflection->setAccessible(true);

        return $reflection->invokeArgs($object, $args);
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }

    private function schema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->string('user_type');
            $table->boolean('banned')->default(0);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('code');
            $table->string('payment_type');
            $table->string('delivery_status');
            $table->string('payment_status');
            $table->string('delivery_viewed')->default('0');
            $table->string('payment_status_viewed')->default('0');
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->unsignedBigInteger('assign_delivery_boy')->nullable();
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('price', 14, 2);
            $table->decimal('tax', 14, 2);
            $table->decimal('shipping_cost', 14, 2);
            $table->string('shipping_type');
            $table->unsignedInteger('quantity');
            $table->string('variation')->default('');
            $table->string('item_skin');
            $table->string('delivery_status');
            $table->string('payment_status')->default('pending');
            $table->timestamps();
        });
        Schema::create('payment_intents', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('user_id');
            $table->string('method');
            $table->string('gateway')->nullable();
            $table->string('gateway_reference')->nullable();
            $table->string('status');
            $table->decimal('amount', 14, 2);
            $table->text('history')->nullable();
            $table->timestamps();
        });
        Schema::create('courier_cod_collections', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('delivery_boy_id');
            $table->decimal('amount', 14, 2);
            $table->timestamps();
        });
    }
}
