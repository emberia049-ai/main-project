<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderFulfillmentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_sees_only_orders_for_their_listings(): void
    {
        $seller = $this->seller('Fulfillment Owner');
        $other = $this->seller('Fulfillment Other');
        $own = $this->order($seller, 'pending', 'unpaid', 'FULFILL-OWN', 'Owner Fulfillment Lamp');
        $foreign = $this->order($other, 'pending', 'unpaid', 'FULFILL-OTHER', 'Foreign Fulfillment Lamp');

        $this->actingAs($seller)->get(route('seller.orders.index'))
            ->assertOk()
            ->assertSee('Owner Fulfillment Lamp')
            ->assertDontSee('Foreign Fulfillment Lamp');

        $this->actingAs($seller)->get(route('seller.orders.show', encrypt($foreign['order'])))->assertNotFound();
        $this->actingAs($seller)->get(route('seller.orders.show', encrypt($own['order'])))->assertOk()->assertSee('Owner Fulfillment Lamp');
    }

    public function test_seller_confirms_pending_and_delivers_confirmed_without_earnings(): void
    {
        $seller = $this->seller('Fulfillment Confirm');
        $ids = $this->order($seller, 'pending', 'unpaid', 'FULFILL-CONFIRM');

        $this->actingAs($seller)->post(route('seller.orders.update_delivery_status'), [
            'order_id' => $ids['order'],
            'status' => 'confirmed',
        ])->assertOk();
        $this->assertSame('confirmed', DB::table('orders')->where('id', $ids['order'])->value('delivery_status'));

        $this->actingAs($seller)->post(route('seller.orders.update_delivery_status'), [
            'order_id' => $ids['order'],
            'status' => 'delivered',
        ])->assertOk();

        $this->assertSame('delivered', DB::table('orders')->where('id', $ids['order'])->value('delivery_status'));
        $this->assertSame('delivered', DB::table('order_details')->where('order_id', $ids['order'])->value('delivery_status'));
        $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
        $this->assertSame(0, DB::table('wallet_transactions')->where('order_id', $ids['order'])->count());
    }

    public function test_seller_cannot_deliver_a_pending_order(): void
    {
        $seller = $this->seller('Fulfillment Pending');
        $ids = $this->order($seller, 'pending', 'paid', 'FULFILL-PENDING');

        $this->actingAs($seller)->post(route('seller.orders.update_delivery_status'), [
            'order_id' => $ids['order'],
            'status' => 'delivered',
        ])->assertStatus(422);

        $this->assertSame('pending', DB::table('orders')->where('id', $ids['order'])->value('delivery_status'));
        $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
    }

    public function test_admin_filters_orders_and_changes_status_without_settlement(): void
    {
        $admin = $this->user('Fulfillment Admin', 'admin');
        $seller = $this->seller('Fulfillment Seller');
        $visible = $this->order($seller, 'on_the_way', 'unpaid', 'FULFILL-ADMIN');
        $hidden = $this->order($seller, 'pending', 'unpaid', 'FULFILL-HIDDEN');
        DB::table('orders')->where('id', $visible['order'])->update(['assign_delivery_boy' => $visible['courier']]);
        $walletBefore = DB::table('wallets')->where('user_id', $seller->id)->value('amount');

        $this->actingAs($admin)->get(route('admin.fulfillment.orders', [
            'search' => 'FULFILL-ADMIN',
            'delivery_status' => 'on_the_way',
            'payment_status' => 'unpaid',
        ]))->assertOk()->assertSee('FULFILL-ADMIN')->assertDontSee('FULFILL-HIDDEN');

        $this->actingAs($admin)->get(route('admin.fulfillment.orders.show', $visible['order']))
            ->assertOk()
            ->assertSee('Fulfillment Customer')
            ->assertSee('Fulfillment Lamp')
            ->assertSee('unpaid')
            ->assertSee('on_the_way')
            ->assertSee('Fulfillment Courier');

        $this->actingAs($admin)->post(route('admin.fulfillment.orders.paid', $visible['order']))
            ->assertRedirect();
        $this->actingAs($admin)->post(route('admin.fulfillment.orders.delivered', $visible['order']))
            ->assertRedirect();
        $this->actingAs($admin)->post(route('admin.fulfillment.orders.delivered', $visible['order']))
            ->assertRedirect()
            ->assertSessionHasErrors('delivery');

        $order = DB::table('orders')->where('id', $visible['order'])->first();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('delivered', $order->delivery_status);
        $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $visible['order'])->count());
        $this->assertSame(0, DB::table('wallet_transactions')->where('order_id', $visible['order'])->count());
        $this->assertSame(0, DB::table('commission_histories')->where('order_id', $visible['order'])->count());
        $this->assertSame($walletBefore, DB::table('wallets')->where('user_id', $seller->id)->value('amount'));
    }

    public function test_admin_cancels_an_eligible_order_and_rejects_invalid_transitions(): void
    {
        $admin = $this->user('Fulfillment Cancel Admin', 'admin');
        $seller = $this->seller('Fulfillment Cancel Seller');
        $pending = $this->order($seller, 'pending', 'unpaid', 'FULFILL-CANCEL');
        $delivered = $this->order($seller, 'delivered', 'unpaid', 'FULFILL-DONE');

        $this->actingAs($admin)->post(route('admin.fulfillment.orders.cancel', $pending['order']))->assertRedirect();
        $this->assertSame('cancelled', DB::table('orders')->where('id', $pending['order'])->value('delivery_status'));

        $this->actingAs($admin)->post(route('admin.fulfillment.orders.delivered', $pending['order']))
            ->assertSessionHasErrors('delivery');
        $this->actingAs($admin)->post(route('admin.fulfillment.orders.cancel', $delivered['order']))
            ->assertSessionHasErrors('delivery');
        $this->assertSame('delivered', DB::table('orders')->where('id', $delivered['order'])->value('delivery_status'));
    }

    public function test_customers_couriers_and_other_sellers_cannot_fulfill_orders(): void
    {
        $seller = $this->seller('Fulfillment Guard');
        $other = $this->seller('Fulfillment Intruder');
        $customer = $this->user('Fulfillment Buyer', 'customer');
        $courier = $this->user('Fulfillment Rider', 'delivery_boy');
        $ids = $this->order($seller, 'pending', 'unpaid', 'FULFILL-GUARD');

        $this->actingAs($other)->post(route('seller.orders.update_delivery_status'), [
            'order_id' => $ids['order'],
            'status' => 'confirmed',
        ])->assertNotFound();
        $this->actingAs($customer)->post(route('seller.orders.update_delivery_status'), [
            'order_id' => $ids['order'],
            'status' => 'confirmed',
        ])->assertNotFound();
        $this->actingAs($courier)->post(route('seller.orders.update_delivery_status'), [
            'order_id' => $ids['order'],
            'status' => 'confirmed',
        ])->assertNotFound();
        $this->actingAs($customer)->get(route('admin.fulfillment.orders'))->assertNotFound();
        $this->actingAs($courier)->post(route('admin.fulfillment.orders.paid', $ids['order']))->assertNotFound();
        $this->actingAs($seller)->post(route('admin.fulfillment.orders.delivered', $ids['order']))->assertNotFound();
        $this->assertSame('pending', DB::table('orders')->where('id', $ids['order'])->value('delivery_status'));
    }

    private function seller(string $name): User
    {
        return $this->user($name, 'seller', 'store_partner');
    }

    private function user(string $name, string $type, ?string $sellerType = null): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).uniqid().'@test.com',
            'user_type' => $type,
            'seller_type' => $sellerType,
            'banned' => 0,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    private function order(User $seller, string $delivery, string $payment, string $code, string $productName = 'Fulfillment Lamp'): array
    {
        $customer = $this->user('Fulfillment Customer', 'customer');
        $courier = $this->user('Fulfillment Courier', 'delivery_boy');
        $productId = DB::table('products')->insertGetId([
            'name' => $productName,
            'slug' => 'fulfill-'.uniqid(),
            'user_id' => $seller->id,
            'added_by' => 'seller',
            'unit_price' => 100,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $customer->id,
            'seller_id' => $seller->id,
            'assign_delivery_boy' => $courier->id,
            'code' => $code,
            'payment_status' => $payment,
            'delivery_status' => $delivery,
            'grand_total' => 100,
            'shipping_address' => json_encode(['address' => '14 Mall Road', 'city' => 'Lahore', 'country' => 'Pakistan', 'phone' => '03001234567']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('order_details')->insert([
            'order_id' => $orderId,
            'seller_id' => $seller->id,
            'product_id' => $productId,
            'quantity' => 1,
            'price' => 100,
            'payment_status' => $payment,
            'delivery_status' => $delivery,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['order' => $orderId, 'courier' => $courier->id];
    }
}
