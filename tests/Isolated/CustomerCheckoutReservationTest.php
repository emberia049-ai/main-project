<?php

namespace Tests\Isolated;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\User;
use App\Services\CustomerCheckout;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

class CustomerCheckoutReservationTest extends TestCase
{
    private Application $app;
    private Capsule $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['payments' => [
            'stripe' => ['type' => 'gateway', 'enabled' => true],
        ]]));
        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        Schema::setFacadeApplication($this->app);
        Model::setConnectionResolver($this->db->getDatabaseManager());

        $this->schema();
        $this->seed();
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels();
        Model::unsetConnectionResolver();
        Model::unsetEventDispatcher();
        $this->db->getDatabaseManager()->purge();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        parent::tearDown();
    }

    public function test_mixed_seller_checkout_fails_closed_before_creating_orders_or_consuming_stock(): void
    {
        $customer = new User();
        $customer->id = 44;
        try {
            app(CustomerCheckout::class)->place($customer, ['payment_method' => 'stripe', 'country' => 'PK']);
            self::fail('Mixed-seller cart must not charge only one seller order.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('cart', $exception->errors());
        }

        self::assertSame(0, $this->table('combined_orders')->count());
        self::assertSame(0, $this->table('orders')->count());
        self::assertSame(2, (int) $this->table('product_stocks')->where('id', 101)->value('qty'));
        self::assertSame(3, (int) $this->table('product_stocks')->where('id', 102)->value('qty'));
        self::assertSame(1, (int) $this->table('product_stocks')->where('id', 103)->value('qty'));
        self::assertSame(2, (int) $this->table('product_seller_map')->where('id', 201)->value('commercial_stock'));
        self::assertSame(3, (int) $this->table('product_seller_map')->where('id', 202)->value('commercial_stock'));
        self::assertSame(0, $this->table('order_details')->count());
        self::assertSame(2, $this->table('carts')->count());
    }

    public function test_single_seller_checkout_reserves_exact_variant_and_offer_pool(): void
    {
        $this->table('carts')->where('product_id', 2)->delete();
        $customer = new User();
        $customer->id = 44;
        $combined = app(CustomerCheckout::class)->place($customer, ['payment_method' => 'stripe', 'country' => 'PK']);

        self::assertCount(1, $combined->orders);
        self::assertSame(11, (int) $combined->orders->first()->seller_id);
        self::assertSame(250.0, (float) $combined->grand_total);
        self::assertSame(2, (int) $this->table('product_stocks')->where('id', 101)->value('qty'));
        self::assertSame(2, (int) $this->table('product_stocks')->where('id', 102)->value('qty'));
        self::assertSame(1, (int) $this->table('product_seller_map')->where('id', 201)->value('commercial_stock'));
        self::assertSame('blue', $this->table('order_details')->value('variation'));
        self::assertSame(1, $this->table('orders')->count());
        self::assertSame(0, $this->table('carts')->count());
    }

    public function test_replaying_checkout_key_returns_the_committed_order_without_mutating_stock_again(): void
    {
        $this->table('carts')->where('product_id', 2)->delete();
        $customer = new User();
        $customer->id = 44;
        $key = 'e56c6c08-6c19-49de-b35e-478823910590';

        $first = app(CustomerCheckout::class)->place($customer, ['payment_method' => 'stripe'], $key);
        $replay = app(CustomerCheckout::class)->place($customer, ['payment_method' => 'stripe'], $key);

        self::assertSame($first->id, $replay->id);
        self::assertSame(1, $this->table('combined_orders')->count());
        self::assertSame(1, $this->table('orders')->count());
        self::assertSame(2, (int) $this->table('product_stocks')->where('id', 102)->value('qty'));
        self::assertSame(1, (int) $this->table('product_seller_map')->where('id', 201)->value('commercial_stock'));
        self::assertSame(0, $this->table('carts')->count());
    }

    public function test_aggregate_shortage_fails_without_orders_stock_decrement_or_cart_deletion(): void
    {
        $this->table('carts')->insert([
            ['user_id' => 44, 'product_id' => 1, 'skin_code' => 'skin-one', 'variation' => 'red', 'quantity' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => 44, 'product_id' => 1, 'skin_code' => 'skin-one', 'variation' => 'red', 'quantity' => 2, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $customer = new User();
        $customer->id = 44;

        try {
            app(CustomerCheckout::class)->place($customer, ['payment_method' => 'stripe']);
            self::fail('The combined requested quantity must exceed the exact variant stock.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('quantity', $exception->errors());
        }

        self::assertSame(0, $this->table('combined_orders')->count());
        self::assertSame(0, $this->table('orders')->count());
        self::assertSame(2, (int) $this->table('product_stocks')->where('id', 101)->value('qty'));
        self::assertSame(4, $this->table('carts')->where('user_id', 44)->count());
    }

    public function test_duplicate_offer_demand_is_aggregated_before_any_pool_or_catalog_decrement(): void
    {
        $this->table('carts')->where('product_id', 2)->delete();
        $this->table('carts')->insert([
            ['user_id' => 44, 'product_id' => 1, 'skin_code' => 'skin-one', 'variation' => 'red', 'quantity' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => 44, 'product_id' => 1, 'skin_code' => 'skin-one', 'variation' => 'blue', 'quantity' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->table('product_seller_map')->where('id', 201)->update(['commercial_stock' => 1]);
        $customer = new User();
        $customer->id = 44;

        try {
            app(CustomerCheckout::class)->place($customer, ['payment_method' => 'stripe']);
            self::fail('The offer pool shortage must reject the whole checkout.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('quantity', $exception->errors());
        }

        self::assertSame(0, $this->table('combined_orders')->count());
        self::assertSame(2, (int) $this->table('product_stocks')->where('id', 101)->value('qty'));
        self::assertSame(3, (int) $this->table('product_stocks')->where('id', 102)->value('qty'));
        self::assertSame(1, (int) $this->table('product_seller_map')->where('id', 201)->value('commercial_stock'));
        self::assertSame(3, $this->table('carts')->where('user_id', 44)->count());
    }

    public function test_available_stock_uses_the_requested_variant_instead_of_the_first_stock_row(): void
    {
        $this->table('product_seller_map')->where('id', 201)->update(['commercial_stock' => 10]);
        $product = Product::findOrFail(1);
        $map = ProductSellerMap::findOrFail(201);

        self::assertSame(2, app(CustomerCheckout::class)->availableStock($product, $map, 'red'));
        self::assertSame(3, app(CustomerCheckout::class)->availableStock($product, $map, 'blue'));
        self::assertSame(0, app(CustomerCheckout::class)->availableStock($product, $map, 'missing'));
    }

    private function schema(): void
    {
        Schema::create('users', function (Blueprint $table): void { $table->bigIncrements('id'); });
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('id'); $table->string('name'); $table->boolean('approved'); $table->boolean('published'); $table->boolean('digital')->default(false); $table->integer('num_of_sale')->default(0); $table->timestamps();
        });
        Schema::create('product_stocks', function (Blueprint $table): void {
            $table->bigIncrements('id'); $table->unsignedBigInteger('product_id'); $table->string('variant'); $table->unsignedInteger('qty'); $table->timestamps();
        });
        Schema::create('product_seller_map', function (Blueprint $table): void {
            $table->bigIncrements('id'); $table->unsignedBigInteger('product_id'); $table->unsignedBigInteger('seller_id'); $table->string('original_skin'); $table->string('encrypted_hash')->nullable(); $table->boolean('imported'); $table->boolean('is_live'); $table->unsignedBigInteger('parent_map_id')->nullable(); $table->unsignedInteger('lineage_depth')->default(1); $table->unsignedInteger('commercial_stock')->nullable(); $table->unsignedBigInteger('store_merchandise_paisa')->nullable(); $table->unsignedBigInteger('upstream_merchandise_paisa')->nullable(); $table->timestamps();
        });
        Schema::create('carts', function (Blueprint $table): void {
            $table->bigIncrements('id'); $table->unsignedBigInteger('user_id'); $table->unsignedBigInteger('product_id'); $table->string('skin_code'); $table->string('variation')->default(''); $table->unsignedInteger('quantity'); $table->timestamps();
        });
        Schema::create('combined_orders', function (Blueprint $table): void {
            $table->bigIncrements('id'); $table->unsignedBigInteger('user_id'); $table->text('shipping_address'); $table->string('order_type'); $table->string('status'); $table->string('payment_method'); $table->uuid('checkout_key')->nullable()->unique(); $table->decimal('grand_total', 14, 2); $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id'); $table->unsignedBigInteger('combined_order_id'); $table->unsignedBigInteger('user_id'); $table->unsignedBigInteger('seller_id'); $table->text('shipping_address'); $table->string('payment_type'); $table->string('payment_status'); $table->string('delivery_status'); $table->string('delivery_viewed'); $table->string('payment_status_viewed'); $table->string('code'); $table->unsignedBigInteger('date'); $table->decimal('grand_total', 14, 2); $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table): void {
            $table->bigIncrements('id'); $table->unsignedBigInteger('order_id'); $table->unsignedBigInteger('seller_id'); $table->unsignedBigInteger('product_id'); $table->decimal('price', 14, 2); $table->decimal('tax', 14, 2); $table->decimal('shipping_cost', 14, 2); $table->string('shipping_type'); $table->unsignedInteger('quantity'); $table->string('variation')->default(''); $table->string('item_skin'); $table->string('item_enc_skin')->nullable(); $table->unsignedBigInteger('seller_map_id')->nullable(); $table->unsignedBigInteger('parent_map_id')->nullable(); $table->unsignedBigInteger('upstream_merchandise_paisa')->nullable(); $table->unsignedBigInteger('store_merchandise_paisa')->nullable(); $table->unsignedInteger('lineage_depth')->nullable(); $table->unsignedBigInteger('store_partner_id')->nullable(); $table->boolean('commercial_stock_consumed')->default(false); $table->timestamps();
        });
    }

    private function seed(): void
    {
        $now = now();
        $this->table('products')->insert([
            ['id' => 1, 'name' => 'Product One', 'approved' => true, 'published' => true, 'digital' => false, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'Product Two', 'approved' => true, 'published' => true, 'digital' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $this->table('product_stocks')->insert([
            ['id' => 101, 'product_id' => 1, 'variant' => 'red', 'qty' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 102, 'product_id' => 1, 'variant' => 'blue', 'qty' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 103, 'product_id' => 2, 'variant' => 'green', 'qty' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $this->table('product_seller_map')->insert([
            ['id' => 201, 'product_id' => 1, 'seller_id' => 11, 'original_skin' => 'skin-one', 'imported' => true, 'is_live' => true, 'lineage_depth' => 1, 'commercial_stock' => 2, 'store_merchandise_paisa' => 25000, 'upstream_merchandise_paisa' => 20000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 202, 'product_id' => 2, 'seller_id' => 22, 'original_skin' => 'skin-two', 'imported' => true, 'is_live' => true, 'lineage_depth' => 1, 'commercial_stock' => 3, 'store_merchandise_paisa' => 50000, 'upstream_merchandise_paisa' => 40000, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $this->table('carts')->insert([
            ['user_id' => 44, 'product_id' => 1, 'skin_code' => 'skin-one', 'variation' => 'blue', 'quantity' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['user_id' => 44, 'product_id' => 2, 'skin_code' => 'skin-two', 'variation' => 'green', 'quantity' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }
}
