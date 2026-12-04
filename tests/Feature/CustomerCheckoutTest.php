<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\ProductSellerMap;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerCheckoutTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // The hardened checkout accepts only an enabled gateway method.
        config(['payments.stripe.enabled' => true]);
    }

    public function test_mixed_seller_cart_is_split_into_one_order_per_seller_when_enabled(): void
    {
        config(['commerce.combined_payment_enabled' => true]);
        $sellerA = $this->listing('Seller A Offer', 'MIX-A', 150000, 5, 1, 1, 1);
        $customer = $sellerA['customer'];
        $sellerB = $this->listing('Seller B Offer', 'MIX-B', 200000, 5, 1, 1, 1, $customer);

        $this->actingAs($customer)->postJson('/cart/add', ['product_id' => $sellerA['product'], 'skin_code' => 'MIX-A', 'quantity' => 1])->assertOk();
        $this->actingAs($customer)->postJson('/cart/add', ['product_id' => $sellerB['product'], 'skin_code' => 'MIX-B', 'quantity' => 1])->assertOk();

        $this->actingAs($customer)->post(route('customer.checkout.store'), [
            'name' => 'Mixed Buyer', 'phone' => '03001234567', 'address' => '14 Mall Road Lahore', 'payment_method' => 'stripe',
        ])->assertRedirect();

        $combined = CombinedOrder::where('user_id', $customer->id)->latest('id')->first();
        $this->assertNotNull($combined);
        $orders = Order::where('combined_order_id', $combined->id)->get();
        $this->assertSame(2, $orders->count(), 'One child order per seller');
        $this->assertSame(2, $orders->pluck('seller_id')->unique()->count());
        $this->assertEqualsWithDelta(3500.00, (float) $combined->grand_total, 0.001);
        $this->assertEqualsWithDelta(3500.00, (float) $orders->sum('grand_total'), 0.001, 'Child totals must conserve the combined total');
        $this->assertSame(2, OrderDetail::whereIn('order_id', $orders->pluck('id'))->count());
    }

    public function test_mixed_seller_cart_fails_closed_by_default(): void
    {
        config(['commerce.combined_payment_enabled' => false]);
        $sellerA = $this->listing('Seller A Offer', 'MIX-C', 150000, 5, 1, 1, 1);
        $customer = $sellerA['customer'];
        $sellerB = $this->listing('Seller B Offer', 'MIX-D', 200000, 5, 1, 1, 1, $customer);

        $this->actingAs($customer)->postJson('/cart/add', ['product_id' => $sellerA['product'], 'skin_code' => 'MIX-C', 'quantity' => 1])->assertOk();
        $this->actingAs($customer)->postJson('/cart/add', ['product_id' => $sellerB['product'], 'skin_code' => 'MIX-D', 'quantity' => 1])->assertOk();

        $this->actingAs($customer)->post(route('customer.checkout.store'), [
            'name' => 'Mixed Buyer', 'phone' => '03001234567', 'address' => '14 Mall Road Lahore', 'payment_method' => 'stripe',
        ])->assertSessionHasErrors('cart');

        $this->assertSame(0, CombinedOrder::where('user_id', $customer->id)->count());
    }

    public function test_customer_can_add_update_and_remove_an_imported_listing(): void
    {
        $catalog = $this->listing('Checkout Catalog Lamp', 'CHECKOUT-SKIN', 150050, 5, 1, 1, 1);
        $customer = $catalog['customer'];

        $this->actingAs($customer)->postJson('/cart/add', [
            'product_id' => $catalog['product'],
            'skin_code' => 'CHECKOUT-SKIN',
            'quantity' => 1,
        ])->assertOk()->assertJson(['success' => true]);

        $this->actingAs($customer)->get(route('customer.checkout'))
            ->assertOk()
            ->assertSee('Checkout Catalog Lamp')
            ->assertSee('1500.50')
            ->assertSee('Cart total 1500.50');

        $cartId = Cart::where('user_id', $customer->id)->value('id');
        $this->actingAs($customer)->post('/cart/update', [
            'id' => $cartId,
            'quantity' => 2,
        ])->assertRedirect();

        $this->actingAs($customer)->get(route('customer.checkout'))
            ->assertSee('3001.00');
        $this->assertSame(2, (int) Cart::find($cartId)->quantity);

        $this->actingAs($customer)->post('/cart/remove', ['id' => $cartId])->assertRedirect();
        $this->assertNull(Cart::find($cartId));
    }

    public function test_checkout_snapshots_lineage_and_leaves_the_order_unpaid(): void
    {
        $catalog = $this->listing('Checkout Catalog Pump', 'CHECKOUT-PUMP', 200000, 4, 1, 1, 2);
        $customer = $catalog['customer'];
        $this->actingAs($customer)->postJson('/cart/add', [
            'product_id' => $catalog['product'],
            'skin_code' => 'CHECKOUT-PUMP',
            'quantity' => 2,
        ])->assertOk();

        $response = $this->actingAs($customer)->post(route('customer.checkout.store'), [
            'name' => 'Naveed Buyer',
            'phone' => '03001234567',
            'address' => '14 Mall Road Lahore',
            'payment_method' => 'stripe',
        ]);

        $order = Order::where('user_id', $customer->id)->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('customer.payment.gateway.start', $order->id));
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('pending', $order->delivery_status);
        $this->assertSame('stripe', $order->payment_type);
        $detail = OrderDetail::where('order_id', $order->id)->first();
        $this->assertSame($catalog['product'], (int) $detail->product_id);
        $this->assertSame($catalog['map'], (int) $detail->seller_map_id);
        $this->assertTrue((bool) $detail->commercial_stock_consumed);
        $this->assertSame(2, (int) ProductSellerMap::findOrFail($catalog['map'])->commercial_stock);
        $this->assertSame('CHECKOUT-PUMP', $detail->item_skin);
        $this->assertSame(2, (int) $detail->lineage_depth);
        $this->assertSame(2, (int) $detail->quantity);
        $this->assertEquals(4000.0, (float) $detail->price);
        $this->assertSame(0, Cart::where('user_id', $customer->id)->count());

        $this->actingAs($customer)->get(route('customerorders.index'))
            ->assertOk()
            ->assertSee('unpaid');

        $this->actingAs($customer)->get(route('purchase_history.details', encrypt($order->id)))
            ->assertOk()
            ->assertSee('Checkout Catalog Pump')
            ->assertSee('Pending');
    }

    public function test_invalid_skin_listing_and_quantity_are_rejected(): void
    {
        $catalog = $this->listing('Checkout Catalog Fan', 'CHECKOUT-FAN', 100000, 2, 1, 1, 1);
        $draft = $this->listing('Checkout Draft Fan', 'CHECKOUT-DRAFT', 100000, 2, 1, 0, 1, $catalog['customer']);
        $broken = $this->listing('Checkout Broken Fan', 'CHECKOUT-BROKEN', 100000, 2, 1, 1, 4, $catalog['customer']);
        $customer = $catalog['customer'];

        $this->actingAs($customer)->postJson('/cart/add', [
            'product_id' => $catalog['product'],
            'skin_code' => 'missing-skin',
            'quantity' => 1,
        ])->assertStatus(422)->assertJsonPath('message', 'That SKIN was not found.');

        $this->actingAs($customer)->postJson('/cart/add', [
            'product_id' => $draft['product'],
            'skin_code' => 'CHECKOUT-DRAFT',
            'quantity' => 1,
        ])->assertStatus(422)->assertJsonPath('message', 'That product is not published.');

        $this->actingAs($customer)->postJson('/cart/add', [
            'product_id' => $broken['product'],
            'skin_code' => 'CHECKOUT-BROKEN',
            'quantity' => 1,
        ])->assertStatus(422)->assertJsonPath('message', 'That SKIN lineage chain is not valid.');

        $this->actingAs($customer)->postJson('/cart/add', [
            'product_id' => $catalog['product'],
            'skin_code' => 'CHECKOUT-FAN',
            'quantity' => 0,
        ])->assertStatus(422)->assertJsonPath('message', 'Enter a quantity of at least 1.');

        $this->actingAs($customer)->postJson('/cart/add', [
            'product_id' => $catalog['product'],
            'skin_code' => 'CHECKOUT-FAN',
            'quantity' => 9,
        ])->assertStatus(422)->assertJsonPath('message', 'The requested quantity is greater than the available quantity.');

        $this->assertSame(0, Cart::where('user_id', $customer->id)->count());
    }

    public function test_customers_cannot_change_each_others_cart_or_orders(): void
    {
        $catalog = $this->listing('Checkout Catalog Cord', 'CHECKOUT-CORD', 50000, 3, 1, 1, 1);
        $owner = $catalog['customer'];
        $other = User::find(DB::table('users')->insertGetId([
            'name' => 'Other Checkout Customer',
            'email' => 'checkout_other_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => now(),
        ]));

        $this->actingAs($owner)->postJson('/cart/add', [
            'product_id' => $catalog['product'],
            'skin_code' => 'CHECKOUT-CORD',
            'quantity' => 1,
        ])->assertOk();
        $cartId = Cart::where('user_id', $owner->id)->value('id');

        $this->actingAs($other)->postJson('/cart/update', [
            'id' => $cartId,
            'quantity' => 3,
        ])->assertNotFound();
        $this->assertSame(1, (int) Cart::find($cartId)->quantity);

        $this->actingAs($owner)->post(route('customer.checkout.store'), [
            'name' => 'Owner Buyer',
            'phone' => '03001112222',
            'address' => '22 Link Road Lahore',
            'payment_method' => 'stripe',
        ])->assertRedirect();
        $order = Order::where('user_id', $owner->id)->first();

        $this->actingAs($other)->get(route('purchase_history.details', encrypt($order->id)))->assertNotFound();
        $this->actingAs($other)->postJson('/cart/remove', ['id' => $cartId])->assertNotFound();
    }

    private function listing(string $name, string $skin, int $storePaisa, int $stock, int $approved, int $published, int $depth, ?User $customer = null): array
    {
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Checkout Seller',
            'email' => 'checkout_seller_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => 0,
        ]);
        $customerId = $customer?->id ?: DB::table('users')->insertGetId([
            'name' => 'Checkout Customer',
            'email' => 'checkout_customer_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        $productId = DB::table('products')->insertGetId([
            'name' => $name,
            'slug' => 'checkout-'.uniqid(),
            'user_id' => $sellerId,
            'added_by' => 'seller',
            'unit_price' => 1000,
            'approved' => $approved,
            'published' => $published,
            'auction_product' => 0,
            'digital' => 0,
        ]);
        DB::table('product_stocks')->insert([
            'product_id' => $productId,
            'sku' => 'CHK'.substr(uniqid(), -4),
            'price' => 1000,
            'qty' => $stock,
        ]);
        $parentId = null;
        if ($depth > 1) {
            $parentId = DB::table('product_seller_map')->insertGetId([
                'product_id' => $productId,
                'seller_id' => $sellerId,
                'source_seller_id' => $sellerId,
                'original_skin' => $skin.'-PARENT',
                'imported' => 1,
                'is_live' => 1,
                'lineage_depth' => $depth - 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $mapId = DB::table('product_seller_map')->insertGetId([
            'product_id' => $productId,
            'seller_id' => $sellerId,
            'source_seller_id' => $sellerId,
            'parent_map_id' => $parentId,
            'original_skin' => $skin,
            'store_merchandise_paisa' => $storePaisa,
            'commercial_stock' => $stock,
            'imported' => 1,
            'is_live' => 1,
            'lineage_depth' => $depth,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'seller' => $sellerId,
            'customer' => $customer ?: User::find($customerId),
            'product' => $productId,
            'map' => $mapId,
        ];
    }
}
