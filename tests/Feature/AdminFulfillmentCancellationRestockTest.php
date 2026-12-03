<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use App\Http\Middleware\HandleInertiaRequests;
use Spatie\Permission\Middlewares\PermissionMiddleware;
use Tests\TestCase;

class AdminFulfillmentCancellationRestockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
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

        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('delivery_status');
            $table->string('delivery_viewed')->default('0');
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('seller_id')->default(0);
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

        $this->withoutMiddleware(PermissionMiddleware::class);

        DB::table('orders')->insert(['id' => 101, 'delivery_status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('order_details')->insert([
            'id' => 201,
            'order_id' => 101,
            'product_id' => 301,
            'seller_id' => 0,
            'seller_map_id' => 501,
            'commercial_stock_consumed' => true,
            'variation' => '',
            'quantity' => 2,
            'delivery_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('products')->insert(['id' => 301, 'num_of_sale' => 2, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('product_stocks')->insert([
            'id' => 401,
            'product_id' => 301,
            'variant' => '',
            'qty' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('product_stocks')->insert([
            'id' => 402,
            'product_id' => 301,
            'variant' => 'blue',
            'qty' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('product_seller_map')->insert([
            'id' => 501,
            'commercial_stock' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_cancel_restores_the_exact_variant_once_even_when_the_request_is_replayed(): void
    {
        $this->withoutMiddleware(HandleInertiaRequests::class);
        $admin = new User();
        $admin->forceFill(['id' => 11, 'user_type' => 'admin', 'banned' => 0]);

        $this->actingAs($admin)->from('/admin/fulfillment/orders/101')
            ->post('/admin/fulfillment/orders/101/cancel')
            ->assertRedirect('/admin/fulfillment/orders/101');

        $this->assertSame('cancelled', DB::table('orders')->where('id', 101)->value('delivery_status'));
        $this->assertSame('cancelled', DB::table('order_details')->where('id', 201)->value('delivery_status'));
        $this->assertSame(5, (int) DB::table('product_stocks')->where('id', 401)->value('qty'));
        $this->assertSame(7, (int) DB::table('product_stocks')->where('id', 402)->value('qty'));
        $this->assertSame(5, (int) DB::table('product_seller_map')->where('id', 501)->value('commercial_stock'));
        $this->assertSame(0, (int) DB::table('products')->where('id', 301)->value('num_of_sale'));

        $this->actingAs($admin)->from('/admin/fulfillment/orders/101')
            ->post('/admin/fulfillment/orders/101/cancel')
            ->assertRedirect('/admin/fulfillment/orders/101');

        $this->assertSame(5, (int) DB::table('product_stocks')->where('id', 401)->value('qty'));
        $this->assertSame(7, (int) DB::table('product_stocks')->where('id', 402)->value('qty'));
        $this->assertSame(5, (int) DB::table('product_seller_map')->where('id', 501)->value('commercial_stock'));
        $this->assertSame(0, (int) DB::table('products')->where('id', 301)->value('num_of_sale'));
    }

    public function test_missing_recorded_seller_pool_rolls_back_all_inventory_and_status_changes(): void
    {
        $this->withoutMiddleware(HandleInertiaRequests::class);
        $admin = new User();
        $admin->forceFill(['id' => 11, 'user_type' => 'admin', 'banned' => 0]);
        DB::table('orders')->insert(['id' => 102, 'delivery_status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('order_details')->insert([
            'id' => 202,
            'order_id' => 102,
            'product_id' => 301,
            'seller_id' => 0,
            'seller_map_id' => 999,
            'commercial_stock_consumed' => true,
            'variation' => '',
            'quantity' => 1,
            'delivery_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->from('/admin/fulfillment/orders/102')
            ->post('/admin/fulfillment/orders/102/cancel')
            ->assertRedirect('/admin/fulfillment/orders/102')
            ->assertSessionHasErrors('delivery');

        $this->assertSame('pending', DB::table('orders')->where('id', 102)->value('delivery_status'));
        $this->assertSame('pending', DB::table('order_details')->where('id', 202)->value('delivery_status'));
        $this->assertSame(3, (int) DB::table('product_stocks')->where('id', 401)->value('qty'));
        $this->assertSame(2, (int) DB::table('products')->where('id', 301)->value('num_of_sale'));
    }

    public function test_delivered_order_is_not_cancelled_or_restocked(): void
    {
        $this->withoutMiddleware(HandleInertiaRequests::class);
        $admin = new User();
        $admin->forceFill(['id' => 11, 'user_type' => 'admin', 'banned' => 0]);
        DB::table('orders')->where('id', 101)->update(['delivery_status' => 'delivered']);
        DB::table('order_details')->where('id', 201)->update(['delivery_status' => 'delivered']);

        $this->actingAs($admin)->from('/admin/fulfillment/orders/101')
            ->post('/admin/fulfillment/orders/101/cancel')
            ->assertRedirect('/admin/fulfillment/orders/101')
            ->assertSessionHasErrors('delivery');

        $this->assertSame('delivered', DB::table('orders')->where('id', 101)->value('delivery_status'));
        $this->assertSame(3, (int) DB::table('product_stocks')->where('id', 401)->value('qty'));
        $this->assertSame(7, (int) DB::table('product_stocks')->where('id', 402)->value('qty'));
        $this->assertSame(3, (int) DB::table('product_seller_map')->where('id', 501)->value('commercial_stock'));
    }

    public function test_legacy_seller_map_snapshot_without_consumption_marker_does_not_change_commercial_pool(): void
    {
        $this->withoutMiddleware(HandleInertiaRequests::class);
        $admin = new User();
        $admin->forceFill(['id' => 11, 'user_type' => 'admin', 'banned' => 0]);
        DB::table('orders')->insert(['id' => 103, 'delivery_status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('order_details')->insert([
            'id' => 203,
            'order_id' => 103,
            'product_id' => 301,
            'seller_id' => 0,
            'seller_map_id' => 501,
            'commercial_stock_consumed' => false,
            'variation' => '',
            'quantity' => 1,
            'delivery_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->from('/admin/fulfillment/orders/103')
            ->post('/admin/fulfillment/orders/103/cancel')
            ->assertRedirect('/admin/fulfillment/orders/103');

        $this->assertSame(4, (int) DB::table('product_stocks')->where('id', 401)->value('qty'));
        $this->assertSame(3, (int) DB::table('product_seller_map')->where('id', 501)->value('commercial_stock'));
    }
}
