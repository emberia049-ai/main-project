<?php

namespace Tests\Feature;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\Models\User;
use App\Services\PaymentGateway\GatewayResult;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GatewayPaymentIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Enable stripe for gateway payment tests
        config(['payments.stripe.enabled' => true]);
    }

    public function test_it_starts_a_gateway_session_and_stores_the_reference(): void
    {
        $catalog = $this->listing('GW-START');
        $order = $this->placedOrder($catalog, 'stripe');
        $session = 'cs_start_'.uniqid();

        $this->mockGateway(new GatewayResult('pending', $session, 'https://checkout.stripe.test/'.$session));

        $this->actingAs($catalog['customer'])
            ->post(route('customer.payment.gateway.start', $order->id))
            ->assertRedirect('https://checkout.stripe.test/'.$session);

        $intent = DB::table('payment_intents')->where('order_id', $order->id)->first();
        $this->assertNotNull($intent);
        $this->assertSame('stripe', $intent->gateway);
        $this->assertSame($session, $intent->gateway_reference);
        $this->assertSame('pending', $intent->status);
        $this->assertSame('unpaid', DB::table('orders')->where('id', $order->id)->value('payment_status'));
    }

    public function test_the_return_callback_confirms_payment_and_credits_the_seller_once(): void
    {
        $catalog = $this->listing('GW-RETURN');
        $order = $this->placedOrder($catalog, 'stripe');
        $session = 'cs_return_'.uniqid();

        $this->mockGateway(new GatewayResult('pending', $session, 'https://checkout.stripe.test/'.$session));
        $this->actingAs($catalog['customer'])->post(route('customer.payment.gateway.start', $order->id));

        // The line is delivered while still unpaid, then the gateway confirms.
        $this->markDelivered($order, $catalog['seller']);

        // The gateway now reports the same session as paid.
        $this->mockGateway($this->paidResult($order, $session));

        $this->actingAs($catalog['customer'])
            ->get(route('customer.payment.gateway.return', $order->id).'?session_id='.$session)
            ->assertRedirect(route('customer.payment.show', $order->id));

        $this->assertSame('paid', DB::table('orders')->where('id', $order->id)->value('payment_status'));
        $this->assertSame('paid', DB::table('payment_intents')->where('order_id', $order->id)->value('status'));
        $this->assertTrue(bccomp((string) DB::table('wallets')->where('user_id', $catalog['seller'])->value('amount'), '0', 2) === 1);
        $credits = DB::table('delivery_earning_operations')
            ->where('order_id', $order->id)
            ->where('beneficiary_user_id', $catalog['seller'])
            ->count();
        $this->assertSame(1, $credits);

        // A refreshed return URL must not credit a second time.
        $this->actingAs($catalog['customer'])
            ->get(route('customer.payment.gateway.return', $order->id).'?session_id='.$session)
            ->assertRedirect();
        $this->assertSame(1, DB::table('delivery_earning_operations')
            ->where('order_id', $order->id)
            ->where('beneficiary_user_id', $catalog['seller'])
            ->count());
        $this->assertSame(1, DB::table('wallet_transactions')->where('order_id', $order->id)->where('type', 'credit')->count());
    }

    public function test_the_webhook_confirms_payment_and_is_idempotent_on_replay(): void
    {
        $catalog = $this->listing('GW-HOOK');
        $order = $this->placedOrder($catalog, 'stripe');
        $session = 'cs_hook_'.uniqid();
        $eventId = 'evt_hook_'.uniqid();

        $this->mockGateway(new GatewayResult('pending', $session, 'https://checkout.stripe.test/'.$session));
        $this->actingAs($catalog['customer'])->post(route('customer.payment.gateway.start', $order->id));

        // The line is delivered while still unpaid, then the webhook confirms.
        $this->markDelivered($order, $catalog['seller']);

        $body = json_encode([
            'id' => $eventId,
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => $session, 'metadata' => ['order_id' => (string) $order->id]]],
        ]);
        $verified = $this->paidResult($order, $session, $eventId);

        $this->mockGateway(new GatewayResult('pending', $session, null), $verified);

        $this->withHeaders(['Stripe-Signature' => 'test-signature'])
            ->postJson(route('webhooks.payment.gateway'), json_decode($body, true))
            ->assertOk()
            ->assertJson(['received' => true, 'status' => 'paid']);

        $this->assertSame('paid', DB::table('payment_intents')->where('order_id', $order->id)->value('status'));
        $this->assertSame(1, DB::table('delivery_earning_operations')->where('order_id', $order->id)->where('beneficiary_user_id', $catalog['seller'])->count());

        // Replaying the exact same event credits nothing twice.
        $this->withHeaders(['Stripe-Signature' => 'test-signature'])
            ->postJson(route('webhooks.payment.gateway'), json_decode($body, true))
            ->assertOk();
        $this->assertSame(1, DB::table('delivery_earning_operations')->where('order_id', $order->id)->where('beneficiary_user_id', $catalog['seller'])->count());
        $this->assertSame(1, DB::table('wallet_transactions')->where('order_id', $order->id)->where('type', 'credit')->count());
    }

    public function test_a_paid_gateway_result_with_the_wrong_amount_cannot_confirm_the_order(): void
    {
        $catalog = $this->listing('GW-WRONG-AMOUNT');
        $order = $this->placedOrder($catalog, 'stripe');
        $session = 'cs_wrong_amount_'.uniqid();
        $this->mockGateway(new GatewayResult('pending', $session, 'https://checkout.stripe.test/'.$session));
        $this->actingAs($catalog['customer'])->post(route('customer.payment.gateway.start', $order->id));

        $this->mockGateway(new GatewayResult('paid', $session, null, [
            'order_id' => (string) $order->id,
            'amount_minor' => (int) round((float) $order->grand_total * 100) - 1,
            'currency' => 'PKR',
        ]));

        $this->actingAs($catalog['customer'])
            ->get(route('customer.payment.gateway.return', $order->id).'?session_id='.$session)
            ->assertRedirect(route('customer.payment.show', $order->id))
            ->assertSessionHasErrors('payment');

        $this->assertSame('unpaid', DB::table('orders')->where('id', $order->id)->value('payment_status'));
        $this->assertSame('pending', DB::table('payment_intents')->where('order_id', $order->id)->value('status'));
        $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $order->id)->count());
    }

    public function test_a_rejected_signature_never_confirms_a_payment(): void
    {
        $catalog = $this->listing('GW-BAD');
        $order = $this->placedOrder($catalog, 'stripe');
        $session = 'cs_bad_'.uniqid();

        $this->mockGateway(new GatewayResult('pending', $session, 'https://checkout.stripe.test/'.$session));
        $this->actingAs($catalog['customer'])->post(route('customer.payment.gateway.start', $order->id));

        $this->mockGatewayRejection();

        $this->withHeaders(['Stripe-Signature' => 'not-valid'])
            ->postJson(route('webhooks.payment.gateway'), ['id' => 'evt_bad', 'type' => 'checkout.session.completed'])
            ->assertStatus(400)
            ->assertJson(['received' => false]);

        $this->assertSame('pending', DB::table('payment_intents')->where('order_id', $order->id)->value('status'));
        $this->assertSame('unpaid', DB::table('orders')->where('id', $order->id)->value('payment_status'));
        $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $order->id)->count());
    }

    public function test_a_disabled_gateway_fails_closed_on_checkout(): void
    {
        $catalog = $this->listing('GW-OFF');
        $order = $this->placedOrder($catalog, 'stripe');

        config(['payments.stripe.enabled' => false]);
        DB::table('orders')->where('id', $order->id)->update(['payment_type' => 'stripe']);

        $response = $this->actingAs($catalog['customer'])
            ->post(route('customer.payment.gateway.start', $order->id));

        $this->assertContains($response->status(), [302, 503]);
        $this->assertSame('unpaid', DB::table('orders')->where('id', $order->id)->value('payment_status'));
        $this->assertSame(0, DB::table('payment_intents')->where('order_id', $order->id)->count());
    }

    public function test_disabled_gateways_are_not_offered_at_checkout(): void
    {
        config([
            'payments.stripe.enabled' => false,
            'payments.razorpay.enabled' => false,
        ]);

        $catalog = $this->listing('GW-OFF-UI');
        $response = $this->actingAs($catalog['customer'])->get(route('customer.checkout'));
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringNotContainsString('Card (Stripe)', $content);
        $this->assertStringNotContainsString('Card (Razorpay)', $content);
    }

    public function test_stripe_place_order_redirects_to_gateway_start(): void
    {
        $catalog = $this->listing('GW-REDIRECT');
        $session = 'cs_redirect_'.uniqid();
        $this->mockGateway(new GatewayResult('pending', $session, 'https://checkout.stripe.test/'.$session));

        $response = $this->actingAs($catalog['customer'])
            ->post(route('customer.checkout.store'), [
                'name' => 'Gateway Buyer',
                'phone' => '03001234567',
                'address' => '14 Mall Road Lahore',
                'payment_method' => 'stripe',
            ]);

        $order = Order::where('user_id', $catalog['customer']->id)->latest('id')->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('customer.payment.gateway.start', $order->id));
        $this->assertSame('stripe', $order->payment_type);
        $this->assertSame(0, DB::table('payment_intents')->where('order_id', $order->id)->count());

        $this->actingAs($catalog['customer'])
            ->post(route('customer.payment.gateway.start', $order->id))
            ->assertRedirect('https://checkout.stripe.test/'.$session);
        $this->assertSame(1, DB::table('payment_intents')->where('order_id', $order->id)->count());
    }

    public function test_online_method_is_accepted_at_checkout_and_manual_is_rejected(): void
    {
        $catalog = $this->listing('GW-CHK');

        $response = $this->actingAs($catalog['customer'])->get(route('customer.checkout'));
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('Card (Stripe)', $content);

        $order = $this->placedOrder($catalog, 'stripe');
        $this->assertSame('stripe', $order->payment_type);

        $this->actingAs($catalog['customer'])->post(route('customer.payment.store', $order->id))->assertRedirect();
        $this->assertSame('stripe', DB::table('payment_intents')->where('order_id', $order->id)->value('method'));
        $this->assertSame('stripe', DB::table('payment_intents')->where('order_id', $order->id)->value('gateway'));

        // Offline/manual methods are rejected at checkout (fail-closed): only an
        // enabled gateway method may place an order.
        $this->actingAs($catalog['customer'])->postJson('/cart/add', [
            'product_id' => $catalog['product'],
            'skin_code' => $catalog['skin'],
            'quantity' => 1,
        ])->assertOk();
        $this->actingAs($catalog['customer'])->post(route('customer.checkout.store'), [
            'name' => 'Gateway Buyer',
            'phone' => '03001234567',
            'address' => '14 Mall Road Lahore',
            'payment_method' => 'manual',
        ])->assertSessionHasErrors('payment_method');
    }

    private function mockGateway(GatewayResult $create, ?GatewayResult $webhook = null): void
    {
        $gateway = new class($create, $webhook) implements PaymentGateway {
            public function __construct(private GatewayResult $create, private ?GatewayResult $webhook)
            {
            }

            public function name(): string
            {
                return 'stripe';
            }

            public function createReference(Order $order, object $intent): GatewayResult
            {
                return $this->create;
            }

            public function fetch(string $reference): GatewayResult
            {
                return $this->create;
            }

            public function verifyWebhook(string $rawBody, array $headers): GatewayResult
            {
                return $this->webhook ?? $this->create;
            }
        };

        $this->app->instance(PaymentGateway::class, $gateway);
    }

    private function mockGatewayRejection(): void
    {
        $gateway = new class implements PaymentGateway {
            public function name(): string
            {
                return 'stripe';
            }

            public function createReference(Order $order, object $intent): GatewayResult
            {
                return new GatewayResult('pending', 'cs_bad_session', null);
            }

            public function fetch(string $reference): GatewayResult
            {
                return new GatewayResult('pending', $reference, null);
            }

            public function verifyWebhook(string $rawBody, array $headers): GatewayResult
            {
                throw new \Symfony\Component\HttpKernel\Exception\HttpException(400, 'The payment gateway signature is invalid.');
            }
        };

        $this->app->instance(PaymentGateway::class, $gateway);
    }

    private function markDelivered(Order $order, int $sellerId): void
    {
        DB::table('order_details')->where('order_id', $order->id)->where('seller_id', $sellerId)->update([
            'delivery_status' => 'delivered',
            'seller_profit_amount' => 250.00,
        ]);
        app(\App\Services\DeliveryEarning::class)->releaseDelivered(
            Order::findOrFail($order->id),
            User::findOrFail($sellerId)
        );
    }

    private function placedOrder(array $catalog, string $method): Order
    {
        $customer = $catalog['customer'];
        if (!\App\Models\Cart::where('user_id', $customer->id)->exists()) {
            $this->actingAs($customer)->postJson('/cart/add', [
                'product_id' => $catalog['product'],
                'skin_code' => $catalog['skin'],
                'quantity' => 1,
            ])->assertOk();
        }
        $this->actingAs($customer)->post(route('customer.checkout.store'), [
            'name' => 'Gateway Buyer',
            'phone' => '03001234567',
            'address' => '14 Mall Road Lahore',
            'payment_method' => $method,
            'checkout_key' => (string) \Illuminate\Support\Str::uuid(),
        ])->assertRedirect();

        return Order::where('user_id', $customer->id)->latest('id')->first();
    }

    private function paidResult(Order $order, string $reference, ?string $webhookId = null): GatewayResult
    {
        $meta = [
            'order_id' => (string) $order->id,
            'amount_minor' => (int) round((float) $order->grand_total * (int) config('payments.stripe.minor_unit', 100)),
            'currency' => config('payments.stripe.currency'),
        ];
        if ($webhookId !== null) {
            $meta['webhook_id'] = $webhookId;
        }

        return new GatewayResult('paid', $reference, null, $meta);
    }

    private function user(string $name, string $type): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).uniqid().'@test.com',
            'user_type' => $type,
            'banned' => 0,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    private function listing(string $skin): array
    {
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Gateway Seller',
            'email' => 'gateway_seller_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        $customer = $this->user('Gateway Customer', 'customer');
        $productId = DB::table('products')->insertGetId([
            'name' => 'Gateway Lamp',
            'slug' => 'gw-'.uniqid(),
            'user_id' => $sellerId,
            'added_by' => 'seller',
            'unit_price' => 1000,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
        ]);
        DB::table('product_stocks')->insert([
            'product_id' => $productId,
            'sku' => 'GW'.substr(uniqid(), -4),
            'price' => 1000,
            'qty' => 5,
        ]);
        DB::table('product_seller_map')->insert([
            'product_id' => $productId,
            'seller_id' => $sellerId,
            'source_seller_id' => $sellerId,
            'original_skin' => $skin,
            'store_merchandise_paisa' => 150000,
            'commercial_stock' => 5,
            'imported' => 1,
            'is_live' => 1,
            'lineage_depth' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($customer)->postJson('/cart/add', [
            'product_id' => $productId,
            'skin_code' => $skin,
            'quantity' => 1,
        ])->assertOk();

        return ['customer' => $customer, 'seller' => $sellerId, 'product' => $productId, 'skin' => $skin];
    }
}
