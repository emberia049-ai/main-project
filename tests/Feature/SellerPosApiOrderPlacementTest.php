<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class SellerPosApiOrderPlacementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.system_key' => 'seller-pos-test-key',
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        Cache::swap(new CacheRepository(new ArrayStore()));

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
            $table->decimal('tax', 12, 2)->default(0);
            $table->boolean('digital')->default(false);
            $table->timestamps();
        });
        Schema::create('product_taxes', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->string('tax_type')->default('percent');
            $table->decimal('tax', 12, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('combined_order_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('seller_id')->nullable();
            $table->longText('shipping_address')->nullable();
            $table->string('payment_type', 20)->nullable();
            $table->string('payment_status', 126)->default('unpaid');
            $table->string('delivery_status', 20)->default('pending');
            $table->string('order_from', 20)->default('web');
            $table->string('code', 255)->nullable();
            $table->integer('date')->nullable();
            $table->string('delivery_viewed')->default('0');
            $table->string('payment_status_viewed')->default('1');
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->decimal('coupon_discount', 12, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('carts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('owner_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('temp_user_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->string('variation')->default('');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('combined_orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->longText('shipping_address')->nullable();
            $table->string('payment_method', 20)->nullable();
            $table->string('order_type', 20)->nullable();
            $table->string('status', 20)->nullable();
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('seller_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->text('variation')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->string('shipping_type', 255)->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->timestamps();
        });
        Schema::create('product_stocks', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->string('variant')->default('');
            $table->unsignedInteger('qty');
            $table->timestamps();
        });
        DB::table('users')->insert([
            'id' => 23,
            'name' => 'Test Seller',
            'email' => 'seller@example.test',
            'user_type' => 'seller',
            'banned' => false,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('products')->insert([
            'id' => 91,
            'user_id' => 23,
            'name' => 'Test Product',
            'unit_price' => 100.00,
            'tax' => 0.00,
            'digital' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('product_stocks')->insert([
            'id' => 77,
            'product_id' => 91,
            'variant' => '',
            'qty' => 4,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('carts')->insert([
            'id' => 1,
            'owner_id' => 23,
            'user_id' => null,
            'temp_user_id' => 'pos-session-token',
            'product_id' => 91,
            'variation' => '',
            'quantity' => 1,
            'price' => 100.00,
            'tax' => 0.00,
            'shipping_cost' => 0.00,
            'discount' => 0.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_authenticated_customer_cannot_reach_seller_pos_order_placement(): void
    {
        $customer = new User();
        $customer->forceFill(['id' => 22, 'user_type' => 'customer', 'banned' => 0]);

        $this->withHeader('System-Key', 'seller-pos-test-key')
            ->actingAs($customer, 'sanctum')
            ->postJson('/api/v2/seller/pos/order-place', [])
            ->assertNotFound();

        $this->assertSame(0, DB::table('orders')->count());
        $this->assertSame(4, (int) DB::table('product_stocks')->where('id', 77)->value('qty'));
    }

    public function test_seller_service_failure_is_not_reported_as_success_and_does_not_mutate_order_or_stock(): void
    {
        $seller = new User();
        $seller->forceFill(['id' => 23, 'user_type' => 'seller', 'banned' => 0]);

        $this->withHeader('System-Key', 'seller-pos-test-key')
            ->actingAs($seller, 'sanctum')
            ->postJson('/api/v2/seller/pos/order-place', [])
            ->assertStatus(422)
            ->assertJson(['result' => false]);

        $this->assertSame(0, DB::table('orders')->count());
        $this->assertSame(4, (int) DB::table('product_stocks')->where('id', 77)->value('qty'));
    }

    public function test_seller_cannot_place_another_sellers_pos_cart_using_its_temporary_token(): void
    {
        $seller = new User();
        $seller->forceFill(['id' => 23, 'user_type' => 'seller', 'banned' => 0]);
        DB::table('carts')->insert([
            'owner_id' => 999,
            'user_id' => null,
            'temp_user_id' => 'foreign-pos-token',
            'product_id' => 91,
            'variation' => '',
            'quantity' => 1,
            'price' => 100,
            'tax' => 0,
            'shipping_cost' => 0,
            'discount' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withHeader('System-Key', 'seller-pos-test-key')
            ->actingAs($seller, 'sanctum')
            ->postJson('/api/v2/seller/pos/order-place', ['temp_user_id' => 'foreign-pos-token'])
            ->assertStatus(422)
            ->assertJson(['result' => false]);

        $this->assertSame(0, DB::table('orders')->count());
        $this->assertSame(4, (int) DB::table('product_stocks')->where('id', 77)->value('qty'));
        $this->assertSame(1, DB::table('carts')->where('owner_id', 999)->count());
    }

    public function test_seller_can_place_pos_order_successfully(): void
    {
        $seller = new User();
        $seller->forceFill(['id' => 23, 'user_type' => 'seller', 'banned' => 0]);

        $this->withHeader('System-Key', 'seller-pos-test-key')
            ->actingAs($seller, 'sanctum')
            ->postJson('/api/v2/seller/pos/order-place', [
                'temp_user_id' => 'pos-session-token',
                'customer_phone' => '01700000000',
                'customer_name' => 'Walk-in Customer',
            ])
            ->assertOk()
            ->assertJson(['result' => true]);

        $this->assertSame(1, DB::table('orders')->count());
        $this->assertSame(1, DB::table('combined_orders')->count());
        $this->assertSame(1, DB::table('order_details')->count());
        $this->assertSame(0, DB::table('carts')->where('id', 1)->count());
        $this->assertSame(3, (int) DB::table('product_stocks')->where('id', 77)->value('qty'));
    }
}
