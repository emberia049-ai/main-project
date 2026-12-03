<?php

namespace Tests\Feature;

use App\Services\OrderCancellationService;
use App\Models\User;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SellerScopedOrderCancellationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.system_key' => 'seller-line-cancel-test-key',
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

        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name')->default('');
            $table->string('email')->nullable();
            $table->string('user_type')->default('customer');
            $table->boolean('banned')->default(false);
            $table->string('device_token')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('notification_types', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('type')->unique();
            $table->boolean('status')->default(false);
            $table->timestamps();
        });
        Schema::create('combined_orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('status')->default('pending');
            $table->timestamps();
        });
        Schema::create('business_settings', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('type')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        Schema::create('translations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('lang');
            $table->string('lang_key');
            $table->text('lang_value');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('seller_id')->default(0);
            $table->unsignedBigInteger('combined_order_id')->nullable();
            $table->string('code')->default('');
            $table->text('shipping_address')->nullable();
            $table->string('payment_status')->default('unpaid');
            $table->boolean('commission_calculated')->default(false);
            $table->string('delivery_status');
            $table->string('delivery_viewed')->default('0');
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('seller_id');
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

        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.test', 'user_type' => 'admin', 'banned' => false, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 11, 'name' => 'Seller One', 'email' => 'seller1@example.test', 'user_type' => 'seller', 'banned' => false, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 22, 'name' => 'Seller Two', 'email' => 'seller2@example.test', 'user_type' => 'seller', 'banned' => false, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 33, 'name' => 'Customer', 'email' => 'customer@example.test', 'user_type' => 'customer', 'banned' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('orders')->insert(['id' => 1, 'user_id' => 33, 'seller_id' => 11, 'code' => 'TEST-1', 'delivery_status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('order_details')->insert([
            ['id' => 10, 'order_id' => 1, 'product_id' => 2, 'seller_id' => 11, 'seller_map_id' => 31, 'commercial_stock_consumed' => true, 'variation' => 'red', 'quantity' => 2, 'delivery_status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 20, 'order_id' => 1, 'product_id' => 2, 'seller_id' => 22, 'seller_map_id' => 32, 'commercial_stock_consumed' => true, 'variation' => 'blue', 'quantity' => 1, 'delivery_status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('products')->insert(['id' => 2, 'num_of_sale' => 3, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('product_stocks')->insert([
            ['id' => 40, 'product_id' => 2, 'variant' => 'red', 'qty' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 41, 'product_id' => 2, 'variant' => 'blue', 'qty' => 4, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('product_seller_map')->insert([
            ['id' => 31, 'commercial_stock' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 32, 'commercial_stock' => 3, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function test_seller_cancellation_restores_only_owned_lines_and_closes_parent_when_all_sellers_finish(): void
    {
        $service = app(OrderCancellationService::class);

        self::assertTrue($service->cancelSellerLines(1, 11));
        self::assertSame('cancelled', DB::table('order_details')->where('id', 10)->value('delivery_status'));
        self::assertSame('pending', DB::table('order_details')->where('id', 20)->value('delivery_status'));
        self::assertSame('pending', DB::table('orders')->where('id', 1)->value('delivery_status'));
        self::assertSame(2, (int) DB::table('product_stocks')->where('id', 40)->value('qty'));
        self::assertSame(4, (int) DB::table('product_stocks')->where('id', 41)->value('qty'));
        self::assertSame(2, (int) DB::table('product_seller_map')->where('id', 31)->value('commercial_stock'));
        self::assertSame(3, (int) DB::table('product_seller_map')->where('id', 32)->value('commercial_stock'));
        self::assertSame(1, (int) DB::table('products')->where('id', 2)->value('num_of_sale'));
        self::assertFalse($service->cancelSellerLines(1, 11));
        self::assertSame(2, (int) DB::table('product_stocks')->where('id', 40)->value('qty'));

        self::assertTrue($service->cancelSellerLines(1, 22));
        self::assertSame('cancelled', DB::table('orders')->where('id', 1)->value('delivery_status'));
        self::assertSame(5, (int) DB::table('product_stocks')->where('id', 41)->value('qty'));
        self::assertSame(4, (int) DB::table('product_seller_map')->where('id', 32)->value('commercial_stock'));
        self::assertSame(0, (int) DB::table('products')->where('id', 2)->value('num_of_sale'));
    }

    public function test_delivered_seller_line_blocks_the_sellers_cancellation_without_partial_restock(): void
    {
        DB::table('order_details')->insert([
            'id' => 30,
            'order_id' => 1,
            'product_id' => 2,
            'seller_id' => 11,
            'seller_map_id' => 31,
            'commercial_stock_consumed' => true,
            'variation' => 'blue',
            'quantity' => 1,
            'delivery_status' => 'delivered',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            app(OrderCancellationService::class)->cancelSellerLines(1, 11);
            self::fail('Expected cancellation to reject a delivered line.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('delivery', $exception->errors());
        }

        self::assertSame('pending', DB::table('order_details')->where('id', 10)->value('delivery_status'));
        self::assertSame(0, (int) DB::table('product_stocks')->where('id', 40)->value('qty'));
        self::assertSame(0, (int) DB::table('product_seller_map')->where('id', 31)->value('commercial_stock'));
    }

    public function test_seller_api_cancellation_routes_through_the_scoped_transaction(): void
    {
        $seller = User::findOrFail(11);

        $this->withHeader('System-Key', 'seller-line-cancel-test-key')
            ->actingAs($seller, 'sanctum')
            ->postJson('/api/v2/seller/orders/update-delivery-status', [
                'order_id' => 1,
                'status' => 'cancelled',
            ])
            ->assertOk()
            ->assertJson(['result' => true]);

        self::assertSame('cancelled', DB::table('order_details')->where('id', 10)->value('delivery_status'));
        self::assertSame('pending', DB::table('order_details')->where('id', 20)->value('delivery_status'));
        self::assertSame('pending', DB::table('orders')->where('id', 1)->value('delivery_status'));
        self::assertSame(2, (int) DB::table('product_stocks')->where('id', 40)->value('qty'));
        self::assertSame(4, (int) DB::table('product_stocks')->where('id', 41)->value('qty'));
    }

    public function test_seller_web_cancellation_routes_through_the_scoped_transaction(): void
    {
        $this->withoutMiddleware(HandleInertiaRequests::class);
        $seller = User::findOrFail(11);
        $seller->email_verified_at = now();
        $seller->save();

        $this->actingAs($seller)
            ->post('/seller/orders/update_delivery_status', [
                'order_id' => 1,
                'status' => 'cancelled',
            ])
            ->assertOk()
            ->assertContent('1');

        self::assertSame('cancelled', DB::table('order_details')->where('id', 10)->value('delivery_status'));
        self::assertSame('pending', DB::table('order_details')->where('id', 20)->value('delivery_status'));
        self::assertSame('pending', DB::table('orders')->where('id', 1)->value('delivery_status'));
        self::assertSame(2, (int) DB::table('product_stocks')->where('id', 40)->value('qty'));
        self::assertSame(4, (int) DB::table('product_stocks')->where('id', 41)->value('qty'));
    }

}
