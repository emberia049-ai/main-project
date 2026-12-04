<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LegacyCheckoutContainmentTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['commerce.contain_legacy_checkout' => true]);
        // Canonical checkout accepts only an enabled gateway method.
        config(['payments.stripe.enabled' => true]);
    }

    public function test_legacy_finalize_checkout_does_not_create_orders(): void
    {
        $customer = $this->customer();
        $before = Order::count();

        $this->actingAs($customer)
            ->post(route('finalize_order_checkout'), [
                'payment_method' => 'cash_on_delivery',
                'phone' => '03009998877',
                'first_name' => 'Legacy',
                'last_name' => 'Buyer',
            ])
            ->assertRedirect(route('customer.checkout'))
            ->assertSessionHasErrors('checkout');

        $this->assertSame($before, Order::count());
    }

    public function test_legacy_payment_checkout_post_is_blocked(): void
    {
        $customer = $this->customer();
        $before = Order::count();

        $this->actingAs($customer)
            ->post(route('payment.checkout'), [
                'payment_method' => 'cash_on_delivery',
                'phone' => '03001112222',
            ])
            ->assertRedirect(route('customer.checkout'));

        $this->assertSame($before, Order::count());
    }

    public function test_canonical_customer_checkout_still_places_orders(): void
    {
        $catalog = $this->listing();
        $customer = $catalog['customer'];

        $this->actingAs($customer)->postJson('/cart/add', [
            'product_id' => $catalog['product'],
            'skin_code' => $catalog['skin'],
            'quantity' => 1,
        ])->assertOk();

        $before = Order::where('user_id', $customer->id)->count();

        $this->actingAs($customer)->post(route('customer.checkout.store'), [
            'name' => 'Canonical Buyer',
            'phone' => '03001234567',
            'address' => '9 Canal Road Lahore',
            'payment_method' => 'stripe',
        ])->assertRedirect();

        $this->assertSame($before + 1, Order::where('user_id', $customer->id)->count());
        $order = Order::where('user_id', $customer->id)->latest('id')->first();
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('stripe', $order->payment_type);
    }

    private function customer(): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Legacy Customer',
            'email' => 'legacy_customer_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    private function listing(): array
    {
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Contain Seller',
            'email' => 'contain_seller_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        $customer = $this->customer();
        $productId = DB::table('products')->insertGetId([
            'name' => 'Contain Lamp',
            'slug' => 'contain-'.uniqid(),
            'user_id' => $sellerId,
            'added_by' => 'seller',
            'unit_price' => 500,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
        ]);
        DB::table('product_stocks')->insert([
            'product_id' => $productId,
            'sku' => 'CN'.substr(uniqid(), -4),
            'price' => 500,
            'qty' => 3,
        ]);
        $skin = 'CONTAIN-SKIN';
        DB::table('product_seller_map')->insert([
            'product_id' => $productId,
            'seller_id' => $sellerId,
            'source_seller_id' => $sellerId,
            'original_skin' => $skin,
            'store_merchandise_paisa' => 50000,
            'commercial_stock' => 3,
            'imported' => 1,
            'is_live' => 1,
            'lineage_depth' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['customer' => $customer, 'product' => $productId, 'skin' => $skin];
    }
}