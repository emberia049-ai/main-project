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
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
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
        Schema::create('product_stocks', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->string('variant')->default('');
            $table->unsignedInteger('qty');
            $table->timestamps();
        });
        DB::table('product_stocks')->insert([
            'id' => 77,
            'product_id' => 91,
            'variant' => '',
            'qty' => 4,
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
}
