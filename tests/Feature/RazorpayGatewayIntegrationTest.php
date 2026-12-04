<?php

namespace Tests\Feature;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\Models\User;
use App\Services\PaymentGateway\GatewayResult;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RazorpayGatewayIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.razorpay.enabled' => true]);
    }

    public function test_it_starts_a_gateway_session_and_stores_the_reference(): void
    {
        $catalog = $this->listing('RZP-START');
        $order = $this->placedOrder($catalog, 'razorpay');
        $reference = 'order_rzp_'.uniqid();

        $this->mockGateway(new GatewayResult('pending', $reference, route('customer.payment.gateway.return', $order->id)));

        $this->actingAs($catalog['customer'])
            ->post(route('customer.payment.gateway.start', $order->id))
            ->assertRedirect();

        $intent = DB::table('payment_intents')->where('order_id', $order->id)->first();
        $this->assertNotNull($intent);
        $this->assertSame('razorpay', $intent->gateway);
        $this->assertSame($reference, $intent->gateway_reference);
        $this->assertSame('pending', $intent->status);
    }

    public function test_the_return_callback_confirms_payment_once(): void
    {
        $catalog = $this->listing('RZP-RETURN');
        $order = $this->placedOrder($catalog, 'razorpay');
        $reference = 'order_rzp_return_'.uniqid();

        $this->mockGateway(
            new GatewayResult('pending', $reference, route('customer.payment.gateway.return', $order->id)),
            $this->paidResult($order, $reference)
        );
        $this->actingAs($catalog['customer'])->post(route('customer.payment.gateway.start', $order->id));

        $this->markDelivered($order, $catalog['seller']);

        $paid = $this->paidResult($order, $reference);
        $this->mockGateway($paid, $paid);

        $this->actingAs($catalog['customer'])
            ->get(route('customer.payment.gateway.return', $order->id).'?reference='.$reference)
            ->assertRedirect(route('customer.payment.show', $order->id));

        $this->assertSame('paid', DB::table('orders')->where('id', $order->id)->value('payment_status'));
        $this->assertSame(1, DB::table('delivery_earning_operations')
            ->where('order_id', $order->id)
            ->where('beneficiary_user_id', $catalog['seller'])
            ->count());
    }

    public function test_the_webhook_confirms_payment_and_is_idempotent_on_replay(): void
    {
        $catalog = $this->listing('RZP-HOOK');
        $order = $this->placedOrder($catalog, 'razorpay');
        $reference = 'order_rzp_hook_'.uniqid();

        $this->mockGateway(new GatewayResult('pending', $reference, route('customer.payment.gateway.return', $order->id)));
        $this->actingAs($catalog['customer'])->post(route('customer.payment.gateway.start', $order->id));
        $this->markDelivered($order, $catalog['seller']);

        $body = [
            'event' => 'payment.captured',
            'payload' => [
                'order' => [
                    'id' => $reference,
                    'notes' => ['order_id' => (string) $order->id],
                ],
                'payment' => ['status' => 'captured'],
            ],
        ];
        $verified = $this->paidResult($order, $reference, 'evt_rzp_'.uniqid());
        $this->mockGateway(new GatewayResult('pending', $reference, null), $verified);

        $this->withHeaders(['X-Razorpay-Signature' => 'test-signature'])
            ->postJson(route('webhooks.payment.gateway'), $body)
            ->assertOk()
            ->assertJson(['received' => true, 'status' => 'paid']);

        $this->assertSame('paid', DB::table('payment_intents')->where('order_id', $order->id)->value('status'));

        $this->withHeaders(['X-Razorpay-Signature' => 'test-signature'])
            ->postJson(route('webhooks.payment.gateway'), $body)
            ->assertOk();
        $this->assertSame(1, DB::table('delivery_earning_operations')
            ->where('order_id', $order->id)
            ->where('beneficiary_user_id', $catalog['seller'])
            ->count());
    }

    public function test_a_disabled_gateway_fails_closed_on_checkout(): void
    {
        $catalog = $this->listing('RZP-OFF');
        $order = $this->placedOrder($catalog, 'razorpay');
        DB::table('orders')->where('id', $order->id)->update(['payment_type' => 'razorpay']);
        $this->app->forgetInstance(PaymentGateway::class);
        config(['payments.razorpay.enabled' => false]);

        $response = $this->actingAs($catalog['customer'])
            ->post(route('customer.payment.gateway.start', $order->id));

        $this->assertContains($response->status(), [302, 502, 503]);
        $this->assertSame(0, DB::table('payment_intents')->where('order_id', $order->id)->count());
        $this->assertSame('unpaid', DB::table('orders')->where('id', $order->id)->value('payment_status'));
    }

    private function mockGateway(GatewayResult $create, ?GatewayResult $webhook = null): void
    {
        $gateway = new class($create, $webhook) implements PaymentGateway {
            public function __construct(private GatewayResult $create, private ?GatewayResult $webhook)
            {
            }

            public function name(): string
            {
                return 'razorpay';
            }

            public function createReference(Order $order, object $intent): GatewayResult
            {
                return $this->create;
            }

            public function fetch(string $reference): GatewayResult
            {
                return $this->webhook ?? $this->create;
            }

            public function verifyWebhook(string $rawBody, array $headers): GatewayResult
            {
                return $this->webhook ?? $this->create;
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

        $payload = [
            'name' => 'Razorpay Buyer',
            'phone' => '03001234567',
            'address' => '14 Mall Road Lahore',
            'payment_method' => $method,
            'checkout_key' => (string) \Illuminate\Support\Str::uuid(),
        ];

        if ($method === 'manual') {
            $this->actingAs($customer)->post(route('customer.checkout.store'), $payload)->assertRedirect();

            return Order::where('user_id', $customer->id)->latest('id')->first();
        }

        if ($method === 'razorpay') {
            $reference = 'order_rzp_place_'.uniqid();
            $this->mockGateway(new GatewayResult('pending', $reference, 'https://razorpay.test/checkout/'.$reference));
            $this->actingAs($customer)->post(route('customer.checkout.store'), $payload)->assertRedirect();
        } else {
            $this->actingAs($customer)->post(route('customer.checkout.store'), $payload)->assertRedirect();
        }

        return Order::where('user_id', $customer->id)->latest('id')->first();
    }

    private function paidResult(Order $order, string $reference, ?string $webhookId = null): GatewayResult
    {
        $meta = [
            'order_id' => (string) $order->id,
            'amount_minor' => (int) round((float) $order->grand_total * 100),
            'currency' => config('payments.razorpay.currency'),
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
            'name' => 'Razorpay Seller',
            'email' => 'razorpay_seller_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        $customer = $this->user('Razorpay Customer', 'customer');
        $productId = DB::table('products')->insertGetId([
            'name' => 'Razorpay Lamp',
            'slug' => 'rzp-'.uniqid(),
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
            'sku' => 'RZ'.substr(uniqid(), -4),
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
