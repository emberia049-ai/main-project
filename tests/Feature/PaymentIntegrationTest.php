<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Hardened checkout accepts only an enabled gateway method.
        config(['payments.stripe.enabled' => true]);
    }

    public function test_checkout_accepts_only_a_gateway_method_and_leaves_the_order_unpaid(): void
    {
        $catalog = $this->listing('PAY-SKIN');
        $customer = $catalog['customer'];

        $this->actingAs($customer)->get(route('customer.checkout'))
            ->assertOk()
            ->assertSee('Card (Stripe)');

        // Offline/manual methods are rejected at checkout (fail-closed).
        $this->actingAs($customer)->post(route('customer.checkout.store'), [
            'name' => 'Payment Buyer',
            'phone' => '03001234567',
            'address' => '14 Mall Road Lahore',
            'payment_method' => 'manual',
        ])->assertSessionHasErrors('payment_method');

        $order = $this->placedOrder($catalog, 'stripe');
        $this->assertSame('stripe', $order->payment_type);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('pending', $order->delivery_status);
    }

    public function test_customer_creates_and_updates_only_their_own_payment_intent(): void
    {
        $catalog = $this->listing('PAY-OWN');
        $order = $this->placedOrder($catalog, 'stripe');
        $other = $this->user('Payment Other', 'customer');

        $this->actingAs($other)->post(route('customer.payment.store', $order->id))->assertNotFound();
        $this->actingAs($other)->post(route('customer.payment.status', $order->id), ['status' => 'paid'])->assertNotFound();

        $this->actingAs($catalog['customer'])->post(route('customer.payment.store', $order->id))
            ->assertRedirect();
        $this->actingAs($catalog['customer'])->get(route('customer.payment.show', $order->id))
            ->assertOk()
            ->assertSee('Payment intent pending')
            ->assertSee('Payment history pending');

        $this->actingAs($catalog['customer'])->post(route('customer.payment.status', $order->id), ['status' => 'paid'])
            ->assertRedirect();
        $this->assertSame('paid', DB::table('payment_intents')->where('order_id', $order->id)->value('status'));
        $this->assertSame('paid', DB::table('orders')->where('id', $order->id)->value('payment_status'));

        $this->actingAs($catalog['customer'])->post(route('customer.payment.status', $order->id), ['status' => 'paid'])
            ->assertSessionHasErrors('payment');
        $this->actingAs($catalog['customer'])->post(route('customer.payment.status', $order->id), ['status' => 'failed'])
            ->assertSessionHasErrors('payment');
        $this->assertSame('paid', DB::table('payment_intents')->where('order_id', $order->id)->value('status'));
    }

    public function test_admin_sees_intent_history_and_gateway_orders_cannot_be_force_marked_paid(): void
    {
        $catalog = $this->listing('PAY-ADMIN');
        $order = $this->placedOrder($catalog, 'stripe');
        $admin = $this->user('Payment Admin', 'admin');
        $this->grantPermissions($admin, ['view_all_orders', 'update_order_payment_status', 'update_order_delivery_status']);
        $this->actingAs($catalog['customer'])->post(route('customer.payment.store', $order->id))->assertRedirect();
        $walletBefore = DB::table('wallets')->where('user_id', $catalog['seller'])->value('amount');

        $this->actingAs($admin)->get(route('admin.fulfillment.orders.show', $order->id))
            ->assertOk()
            ->assertSee('Payment intent pending')
            ->assertSee('Payment history pending');

        // Gateway orders cannot be force-marked paid: only the verified gateway
        // callback may confirm them, so no settlement may appear from this route.
        $this->actingAs($admin)->post(route('admin.fulfillment.orders.paid', $order->id))->assertStatus(403);

        $failed = $this->placedOrder($catalog, 'stripe');
        $this->actingAs($catalog['customer'])->post(route('customer.payment.store', $failed->id))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.fulfillment.orders.payment_failed', $failed->id))->assertRedirect();
        $cancelled = $this->placedOrder($catalog, 'stripe');
        $this->actingAs($catalog['customer'])->post(route('customer.payment.store', $cancelled->id))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.fulfillment.orders.payment_cancelled', $cancelled->id))->assertRedirect();

        $this->assertSame('unpaid', DB::table('orders')->where('id', $order->id)->value('payment_status'));
        $this->assertSame('failed', DB::table('payment_intents')->where('order_id', $failed->id)->value('status'));
        $this->assertSame('cancelled', DB::table('payment_intents')->where('order_id', $cancelled->id)->value('status'));
        $this->assertSame('unpaid', DB::table('orders')->where('id', $failed->id)->value('payment_status'));
        foreach ([$order->id, $failed->id, $cancelled->id] as $id) {
            $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $id)->count());
            $this->assertSame(0, DB::table('wallet_transactions')->where('order_id', $id)->count());
            $this->assertSame(0, DB::table('commission_histories')->where('order_id', $id)->count());
        }
        $this->assertSame($walletBefore, DB::table('wallets')->where('user_id', $catalog['seller'])->value('amount'));
    }

    public function test_sellers_and_couriers_cannot_create_or_update_payment_intents(): void
    {
        $catalog = $this->listing('PAY-GUARD');
        $order = $this->placedOrder($catalog, 'stripe');
        $seller = User::findOrFail($catalog['seller']);
        $courier = $this->user('Payment Courier', 'delivery_boy');

        $this->actingAs($seller)->post(route('customer.payment.store', $order->id))->assertRedirect(route('user.login'));
        $this->actingAs($courier)->post(route('customer.payment.status', $order->id), ['status' => 'paid'])->assertRedirect(route('user.login'));
        $this->actingAs($seller)->post(route('admin.fulfillment.orders.paid', $order->id))->assertNotFound();
        $this->actingAs($courier)->post(route('admin.fulfillment.orders.payment_failed', $order->id))->assertNotFound();
        $this->assertSame(0, DB::table('payment_intents')->where('order_id', $order->id)->count());
    }

    private function placedOrder(array $catalog, string $method): Order
    {
        $customer = $catalog['customer'];
        if (!Cart::where('user_id', $customer->id)->exists()) {
            $this->actingAs($customer)->postJson('/cart/add', [
                'product_id' => $catalog['product'],
                'skin_code' => $catalog['skin'],
                'quantity' => 1,
            ])->assertOk();
        }
        $this->actingAs($customer)->post(route('customer.checkout.store'), [
            'name' => 'Payment Buyer',
            'phone' => '03001234567',
            'address' => '14 Mall Road Lahore',
            'payment_method' => $method,
        ])->assertRedirect();

        return Order::where('user_id', $customer->id)->latest('id')->first();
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

    private function grantPermissions(User $user, array $permissions): void
    {
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $user->assignRole($role);
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            if (!$role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function listing(string $skin): array
    {
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Payment Seller',
            'email' => 'payment_seller_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        $customer = $this->user('Payment Customer', 'customer');
        $productId = DB::table('products')->insertGetId([
            'name' => 'Payment Lamp',
            'slug' => 'pay-'.uniqid(),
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
            'sku' => 'PAY'.substr(uniqid(), -4),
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
