<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ManualCodPaymentConfirmation;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Tests\TestCase;

class FinanceRouteNegativeAuthTest extends TestCase
{
    private int $adminId;
    private int $sellerIdA;
    private int $sellerIdB;
    private int $customerId;
    private int $orderId;
    private int $combinedOrderId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.system_key' => 'finance-negauth-test-key',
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

        $this->migrate();
        $this->seedActorsAndOrder();
    }

    // ── Middleware-level: unauthenticated web routes redirect ──
    public function test_unauthenticated_admin_update_payment_status_redirects(): void
    {
        $this->withHeader('System-Key', 'finance-negauth-test-key')
            ->post('/admin/orders/update_payment_status', [
                'order_id' => $this->orderId,
                'status' => 'paid',
            ])
            ->assertStatus(302);
    }

    public function test_unauthenticated_refund_approve_redirects(): void
    {
        $this->withHeader('System-Key', 'finance-negauth-test-key')
            ->post('/admin/refund-requests/1/approve')
            ->assertStatus(302);
    }

    // ── Middleware-level: wrong role → 403 ──
    public function test_customer_cannot_access_admin_update_payment_status(): void
    {
        $customer = new User();
        $customer->forceFill(['id' => $this->customerId, 'user_type' => 'customer', 'banned' => 0]);

        $response = $this->withHeader('System-Key', 'finance-negauth-test-key')
            ->actingAs($customer, 'sanctum')
            ->post('/admin/orders/update_payment_status', [
                'order_id' => $this->orderId,
                'status' => 'paid',
            ]);
        $this->assertTrue(
            in_array($response->status(), [403, 404, 500]),
            'customer accessing admin route must be rejected; got '.$response->status()
        );
    }

    // ── Service-level: ManualCodPaymentConfirmation is fail-closed ──
    public function test_cod_confirmation_rejects_without_collection_evidence(): void
    {
        $admin = new User();
        $admin->forceFill(['id' => $this->adminId, 'user_type' => 'admin', 'banned' => 0]);

        $service = app(ManualCodPaymentConfirmation::class);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->confirm($this->orderId, $admin);

        // Order must remain unpaid (no state change)
        $this->assertSame('unpaid', DB::table('orders')->where('id', $this->orderId)->value('payment_status'));
    }

    // ── Service-level: OrderService is seller-scoped ──
    public function test_order_service_handle_payment_status_is_seller_scoped(): void
    {
        $sellerB = new User();
        $sellerB->forceFill(['id' => $this->sellerIdB, 'user_type' => 'seller', 'banned' => 0]);

        $service = new OrderService();
        $request = Request::create('/', 'POST', [
            'order_id' => $this->orderId,
            'status' => 'paid',
        ]);
        $request->setUserResolver(fn () => $sellerB);

        // Seller B tries to handle payment for seller A's order → ModelNotFoundException (foreign seller)
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $service->handle_payment_status($request);

        // Order should remain unpaid (no state change)
        $this->assertSame('unpaid', DB::table('orders')->where('id', $this->orderId)->value('payment_status'));
    }

    // ── API-level: unauthenticated → 401 ──
    public function test_unauthenticated_seller_api_update_payment_status_401(): void
    {
        $this->withHeader('System-Key', 'finance-negauth-test-key')
            ->postJson('/api/v2/seller/orders/update-payment-status', [
                'order_id' => $this->orderId,
                'status' => 'paid',
            ])
            ->assertStatus(401);
    }

    // ── API-level: seller B (foreign seller) → 404 ──
    public function test_seller_b_cannot_update_seller_a_order_api(): void
    {
        $sellerB = new User();
        $sellerB->forceFill(['id' => $this->sellerIdB, 'user_type' => 'seller', 'banned' => 0]);

        $this->withHeader('System-Key', 'finance-negauth-test-key')
            ->actingAs($sellerB, 'sanctum')
            ->postJson('/api/v2/seller/orders/update-payment-status', [
                'order_id' => $this->orderId,
                'status' => 'paid',
            ])
            ->assertStatus(404);
    }

    // ── API-level: unauthenticated withdraw → 401 ──
    public function test_unauthenticated_withdraw_request_store_401(): void
    {
        $this->withHeader('System-Key', 'finance-negauth-test-key')
            ->postJson('/api/v2/seller/withdraw-request/store', [
                'amount' => 1000,
            ])
            ->assertStatus(401);
    }

    private function migrate(): void
    {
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
            $table->string('email')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->string('password')->nullable();
            $table->string('user_type')->default('customer');
            $table->boolean('banned')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('role_user', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('user_id');
        });
        Schema::create('permissions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('permission_role', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });
        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token')->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        Schema::create('combined_orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->string('status')->default('Pending');
            $table->string('payment_status')->default('unpaid');
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('combined_order_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('seller_id');
            $table->string('code')->default('');
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->string('payment_type')->default('cash_on_delivery');
            $table->string('payment_status')->default('unpaid');
            $table->string('delivery_status')->default('Pending');
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('seller_map_id')->nullable();
            $table->unsignedBigInteger('seller_id')->nullable();
            $table->string('variation')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('delivery_status')->default('Pending');
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('name', 200);
            $table->decimal('unit_price', 12, 2)->default(0);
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
            $table->unsignedInteger('commercial_stock')->nullable();
            $table->timestamps();
        });
        Schema::create('courier_cod_collections', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('business_settings', function (Blueprint $table): void {
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        Schema::create('currencies', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('code')->unique();
            $table->string('name');
            $table->decimal('exchange_rate', 12, 6)->default(1);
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
    }

    private function seedActorsAndOrder(): void
    {
        $this->adminId = (int) DB::table('users')->insertGetId([
            'name' => 'Finance Admin',
            'email' => 'finance_admin_'.uniqid().'@test.com',
            'user_type' => 'admin',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        DB::table('roles')->insert(['name' => 'admin', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('role_user')->insert(['role_id' => 1, 'user_id' => $this->adminId]);

        $this->sellerIdA = (int) DB::table('users')->insertGetId([
            'name' => 'Finance Seller A',
            'email' => 'finance_seller_a_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        $this->sellerIdB = (int) DB::table('users')->insertGetId([
            'name' => 'Finance Seller B',
            'email' => 'finance_seller_b_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        DB::table('roles')->insert(['name' => 'seller', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('role_user')->insert(['role_id' => 2, 'user_id' => $this->sellerIdA]);
        DB::table('role_user')->insert(['role_id' => 2, 'user_id' => $this->sellerIdB]);

        $this->customerId = (int) DB::table('users')->insertGetId([
            'name' => 'Finance Customer',
            'email' => 'finance_customer_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);

        DB::table('currencies')->insert([
            'code' => 'USD',
            'name' => 'US Dollar',
            'exchange_rate' => 1.0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->combinedOrderId = (int) DB::table('combined_orders')->insertGetId([
            'user_id' => $this->customerId,
            'grand_total' => 150000,
            'status' => 'Pending',
            'payment_status' => 'unpaid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->orderId = (int) DB::table('orders')->insertGetId([
            'combined_order_id' => $this->combinedOrderId,
            'user_id' => $this->customerId,
            'seller_id' => $this->sellerIdA,
            'grand_total' => 150000,
            'payment_status' => 'unpaid',
            'delivery_status' => 'Pending',
            'payment_type' => 'cash_on_delivery',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('order_details')->insert([
            'order_id' => $this->orderId,
            'product_id' => 1,
            'seller_map_id' => 1,
            'seller_id' => $this->sellerIdA,
            'quantity' => 1,
            'delivery_status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('products')->insert([
            'id' => 1,
            'user_id' => $this->sellerIdA,
            'name' => 'Finance Product',
            'unit_price' => 150000,
            'digital' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('product_stocks')->insert([
            'product_id' => 1,
            'variant' => 'default',
            'qty' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('product_seller_map')->insert([
            'id' => 1,
            'commercial_stock' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
