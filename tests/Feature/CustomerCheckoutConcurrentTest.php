<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\ProductStock;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class CustomerCheckoutConcurrentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.system_key' => 'checkout-concurrent-test-key',
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'payments' => [
                'stripe' => ['type' => 'gateway', 'enabled' => true],
            ],
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        Cache::swap(new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()));

        Schema::create('translations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('lang');
            $table->string('lang_key');
            $table->text('lang_value');
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name')->default('');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('password')->nullable();
            $table->string('user_type')->default('customer');
            $table->boolean('banned')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('name', 200);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->boolean('approved')->default(false);
            $table->boolean('published')->default(false);
            $table->boolean('digital')->default(false);
            $table->timestamps();
        });
        Schema::create('product_stocks', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->string('variant')->default('');
            $table->unsignedInteger('qty');
            $table->timestamps();
        });
        Schema::create('product_seller_map', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('seller_id');
            $table->string('original_skin');
            $table->string('encrypted_hash')->nullable();
            $table->boolean('imported')->default(false);
            $table->boolean('is_live')->default(false);
            $table->unsignedBigInteger('parent_map_id')->nullable();
            $table->unsignedInteger('lineage_depth')->default(1);
            $table->unsignedInteger('commercial_stock')->nullable();
            $table->unsignedBigInteger('store_merchandise_paisa')->nullable();
            $table->unsignedBigInteger('upstream_merchandise_paisa')->nullable();
            $table->timestamps();
        });
        Schema::create('carts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('product_id');
            $table->string('skin_code');
            $table->string('variation')->default('');
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });
        Schema::create('combined_orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->text('shipping_address');
            $table->string('order_type');
            $table->string('status');
            $table->string('payment_method');
            $table->uuid('checkout_key')->nullable()->unique();
            $table->decimal('grand_total', 14, 2);
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('combined_order_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('seller_id');
            $table->text('shipping_address');
            $table->string('payment_type');
            $table->string('payment_status');
            $table->string('delivery_status');
            $table->string('delivery_viewed');
            $table->string('payment_status_viewed');
            $table->string('code');
            $table->unsignedBigInteger('date');
            $table->decimal('grand_total', 14, 2);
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
            $table->string('item_enc_skin')->nullable();
            $table->unsignedBigInteger('seller_map_id')->nullable();
            $table->unsignedBigInteger('parent_map_id')->nullable();
            $table->unsignedBigInteger('upstream_merchandise_paisa')->nullable();
            $table->unsignedBigInteger('store_merchandise_paisa')->nullable();
            $table->unsignedInteger('lineage_depth')->nullable();
            $table->unsignedBigInteger('store_partner_id')->nullable();
            $table->boolean('commercial_stock_consumed')->default(false);
            $table->timestamps();
        });

        $this->withoutMiddleware(\App\Http\Middleware\HandleInertiaRequests::class);

        $now = now();
        DB::table('users')->insert([
            ['id' => 44, 'name' => 'Checkout Customer', 'email' => 'checkout@example.test', 'phone' => '03001234567', 'user_type' => 'customer', 'banned' => false, 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 11, 'name' => 'Seller', 'email' => 'seller@example.test', 'phone' => '03001234566', 'user_type' => 'seller', 'banned' => false, 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('products')->insert([
            ['id' => 1, 'user_id' => 11, 'name' => 'Last Unit Product', 'unit_price' => 25.00, 'approved' => 1, 'published' => 1, 'digital' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('product_stocks')->insert([
            ['id' => 101, 'product_id' => 1, 'variant' => 'blue', 'qty' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('product_seller_map')->insert([
            ['id' => 201, 'product_id' => 1, 'seller_id' => 11, 'original_skin' => 'skin-one', 'encrypted_hash' => 'skin-one', 'imported' => true, 'is_live' => true, 'lineage_depth' => 1, 'commercial_stock' => 1, 'store_merchandise_paisa' => 2500, 'upstream_merchandise_paisa' => 2000, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('carts')->insert([
            ['user_id' => 44, 'product_id' => 1, 'skin_code' => 'skin-one', 'variation' => 'blue', 'quantity' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function test_customer_checkout_reserves_last_unit_and_decrements_stock(): void
    {
        $customer = User::findOrFail(44);

        $response = $this->actingAs($customer)
            ->from('/customer/checkout')
            ->post('/customer/checkout', [
                'name' => 'Test Buyer',
                'phone' => '03001234567',
                'address' => '1 Test Road, Karachi',
                'payment_method' => 'stripe',
            ]);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('pending', DB::table('orders')->where('id', 1)->value('delivery_status') ?? 'pending');
        $order = Order::query()->where('user_id', 44)->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame('pending', $order->delivery_status);
        $this->assertSame(25.00, (float) $order->grand_total);

        $this->assertSame(0, (int) DB::table('product_stocks')->where('id', 101)->value('qty'));
        $this->assertSame(0, (int) DB::table('product_seller_map')->where('id', 201)->value('commercial_stock'));
        $this->assertSame(0, Cart::query()->where('user_id', 44)->count());

        $detail = OrderDetail::query()->where('order_id', $order->id)->first();
        $this->assertNotNull($detail);
        $this->assertSame(1, (int) $detail->quantity);
        $this->assertSame('blue', $detail->variation);
    }

    public function test_second_checkout_for_same_last_unit_fails_insufficient_stock(): void
    {
        $customer = User::findOrFail(44);

        $this->actingAs($customer)
            ->from('/customer/checkout')
            ->post('/customer/checkout', [
                'name' => 'Test Buyer',
                'phone' => '03001234567',
                'address' => '1 Test Road, Karachi',
                'payment_method' => 'stripe',
            ])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(0, (int) DB::table('product_stocks')->where('id', 101)->value('qty'));

        // Re-add cart for second attempt
        DB::table('carts')->insert([
            'user_id' => 44, 'product_id' => 1, 'skin_code' => 'skin-one', 'variation' => 'blue', 'quantity' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->actingAs($customer)
            ->from('/customer/checkout')
            ->post('/customer/checkout', [
                'name' => 'Test Buyer',
                'phone' => '03001234567',
                'address' => '1 Test Road, Karachi',
                'payment_method' => 'stripe',
            ]);

        $response->assertRedirect()->assertSessionHasErrors('quantity');

        $this->assertSame(0, (int) DB::table('product_stocks')->where('id', 101)->value('qty'));
        $this->assertSame(1, Cart::query()->where('user_id', 44)->count(), 'Cart preserved on failure');
    }

    public function test_checkout_key_replay_returns_same_order_without_double_decrement(): void
    {
        $customer = User::findOrFail(44);
        $checkoutKey = 'e56c6c08-6c19-49de-b35e-478823910590';

        $response1 = $this->actingAs($customer)
            ->from('/customer/checkout')
            ->post('/customer/checkout', [
                'name' => 'Test Buyer',
                'phone' => '03001234567',
                'address' => '1 Test Road, Karachi',
                'payment_method' => 'stripe',
                'checkout_key' => $checkoutKey,
            ]);
        $response1->assertRedirect()->assertSessionHasNoErrors();

        $order1 = Order::query()->where('user_id', 44)->latest('id')->first();
        $this->assertSame(0, (int) DB::table('product_stocks')->where('id', 101)->value('qty'));

        // Re-add cart for replay attempt
        DB::table('carts')->insert([
            'user_id' => 44, 'product_id' => 1, 'skin_code' => 'skin-one', 'variation' => 'blue', 'quantity' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response2 = $this->actingAs($customer)
            ->from('/customer/checkout')
            ->post('/customer/checkout', [
                'name' => 'Test Buyer',
                'phone' => '03001234567',
                'address' => '1 Test Road, Karachi',
                'payment_method' => 'stripe',
                'checkout_key' => $checkoutKey,
            ]);
        $response2->assertRedirect()->assertSessionHasNoErrors();

        $order2 = Order::query()->where('user_id', 44)->latest('id')->first();
        $this->assertSame($order1->id, $order2->id, 'Replay returns same order');
        $this->assertSame(1, CombinedOrder::query()->where('checkout_key', $checkoutKey)->count(), 'Only one combined order');
        $this->assertSame(0, (int) DB::table('product_stocks')->where('id', 101)->value('qty'), 'Stock not decremented again');
    }
}
