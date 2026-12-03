<?php

namespace Tests\Feature;

use App\Models\User;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class CustomerApiOrderCancellationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.system_key' => 'customer-cancel-test-key',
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

        Schema::create('translations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('lang');
            $table->string('lang_key');
            $table->text('lang_value');
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('seller_id')->default(0);
            $table->string('code')->default('');
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->string('delivery_status');
            $table->string('payment_status');
            $table->string('delivery_viewed')->default('0');
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('seller_map_id')->nullable();
            $table->boolean('commercial_stock_consumed')->default(false);
            $table->string('variation')->nullable();
            $table->unsignedInteger('quantity');
            $table->string('delivery_status');
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->boolean('digital')->default(false);
            $table->integer('num_of_sale')->default(0);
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
            $table->unsignedInteger('commercial_stock')->nullable();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name')->default('');
            $table->string('email')->nullable();
            $table->string('user_type')->default('customer');
            $table->boolean('banned')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('email_templates', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('identifier')->unique();
            $table->string('status')->default('0');
            $table->text('subject')->nullable();
            $table->text('default_text')->nullable();
            $table->timestamps();
        });

        DB::table('users')->insert([
            ['id' => 22, 'name' => 'Test Customer', 'email' => 'customer@example.test', 'user_type' => 'customer', 'banned' => false, 'email_verified_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['id' => 1, 'name' => 'Test Admin', 'email' => 'admin@example.test', 'user_type' => 'admin', 'banned' => false, 'email_verified_at' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('orders')->insert([
            ['id' => 101, 'user_id' => 22, 'seller_id' => 1, 'code' => 'ORDER-101', 'grand_total' => 20, 'delivery_status' => 'pending', 'payment_status' => 'unpaid', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 102, 'user_id' => 99, 'seller_id' => 1, 'code' => 'ORDER-102', 'grand_total' => 20, 'delivery_status' => 'pending', 'payment_status' => 'unpaid', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 103, 'user_id' => 22, 'seller_id' => 1, 'code' => 'ORDER-103', 'grand_total' => 20, 'delivery_status' => 'pending', 'payment_status' => 'paid', 'created_at' => now(), 'updated_at' => now()],
        ]);
        foreach ([101, 102, 103] as $orderId) {
            DB::table('order_details')->insert([
                'order_id' => $orderId,
                'product_id' => 301,
                'seller_map_id' => 501,
                'commercial_stock_consumed' => true,
                'variation' => 'blue',
                'quantity' => 2,
                'delivery_status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        DB::table('products')->insert(['id' => 301, 'num_of_sale' => 6, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('product_stocks')->insert([
            ['id' => 401, 'product_id' => 301, 'variant' => '', 'qty' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 402, 'product_id' => 301, 'variant' => 'blue', 'qty' => 4, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('product_seller_map')->insert(['id' => 501, 'commercial_stock' => 4, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_customer_can_cancel_only_their_pending_unpaid_order_and_replay_does_not_restock_twice(): void
    {
        $customer = new User();
        $customer->forceFill(['id' => 22, 'user_type' => 'customer', 'banned' => 0]);

        $this->withHeader('System-Key', 'customer-cancel-test-key')
            ->actingAs($customer, 'sanctum')
            ->getJson('/api/v2/order/cancel/101')
            ->assertStatus(404);

        $this->withHeader('System-Key', 'customer-cancel-test-key')
            ->actingAs($customer, 'sanctum')
            ->postJson('/api/v2/order/cancel/101')
            ->assertOk()
            ->assertJson(['result' => true]);

        $this->assertSame('cancelled', DB::table('orders')->where('id', 101)->value('delivery_status'));
        $this->assertSame('cancelled', DB::table('order_details')->where('order_id', 101)->value('delivery_status'));
        $this->assertSame(6, (int) DB::table('product_stocks')->where('id', 402)->value('qty'));
        $this->assertSame(10, (int) DB::table('product_stocks')->where('id', 401)->value('qty'));
        $this->assertSame(6, (int) DB::table('product_seller_map')->where('id', 501)->value('commercial_stock'));
        $this->assertSame(4, (int) DB::table('products')->where('id', 301)->value('num_of_sale'));

        $this->withHeader('System-Key', 'customer-cancel-test-key')
            ->actingAs($customer, 'sanctum')
            ->postJson('/api/v2/order/cancel/101')
            ->assertOk()
            ->assertJson(['result' => false]);

        $this->assertSame(6, (int) DB::table('product_stocks')->where('id', 402)->value('qty'));
        $this->assertSame(6, (int) DB::table('product_seller_map')->where('id', 501)->value('commercial_stock'));
    }

    public function test_customer_cannot_cancel_foreign_or_paid_order(): void
    {
        $customer = new User();
        $customer->forceFill(['id' => 22, 'user_type' => 'customer', 'banned' => 0]);

        foreach ([102, 103] as $orderId) {
            $this->withHeader('System-Key', 'customer-cancel-test-key')
                ->actingAs($customer, 'sanctum')
                ->postJson("/api/v2/order/cancel/{$orderId}")
                ->assertOk()
                ->assertJson(['result' => false]);
        }

        $this->assertSame(4, (int) DB::table('product_stocks')->where('id', 402)->value('qty'));
        $this->assertSame(4, (int) DB::table('product_seller_map')->where('id', 501)->value('commercial_stock'));
        $this->assertSame('pending', DB::table('orders')->where('id', 102)->value('delivery_status'));
        $this->assertSame('pending', DB::table('orders')->where('id', 103)->value('delivery_status'));
    }

    public function test_customer_web_cancellation_restores_stock_and_rejects_a_replay(): void
    {
        $this->withoutMiddleware(HandleInertiaRequests::class);
        $customer = User::findOrFail(22);

        $this->actingAs($customer)->get('/purchase_history/destroy/101')->assertStatus(405);
        $this->assertSame('pending', DB::table('orders')->where('id', 101)->value('delivery_status'));

        $this->actingAs($customer)->post('/purchase_history/destroy/101')->assertRedirect();
        $this->assertSame('cancelled', DB::table('orders')->where('id', 101)->value('delivery_status'));
        $this->assertSame(6, (int) DB::table('product_stocks')->where('id', 402)->value('qty'));
        $this->assertSame(6, (int) DB::table('product_seller_map')->where('id', 501)->value('commercial_stock'));

        $this->actingAs($customer)->post('/purchase_history/destroy/101')->assertRedirect();
        $this->assertSame(6, (int) DB::table('product_stocks')->where('id', 402)->value('qty'));
        $this->assertSame(6, (int) DB::table('product_seller_map')->where('id', 501)->value('commercial_stock'));
    }
}

