<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApiCartIdentityScopingTest extends TestCase
{
    use DatabaseTransactions;

    private int $sellerA;
    private int $sellerB;
    private int $customerA;
    private int $customerB;
    private int $productA;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.system_key' => 'api-cart-test-key']);
        $this->withHeader('System-Key', 'api-cart-test-key');
        // Skip Nagad activation curl inside CartController::add
        Cache::put('app-activation', 'yes');
        $this->seedUsersAndProduct();
    }

    public function test_guest_cart_is_scoped_by_temp_user_id(): void
    {
        $this->postJson('/api/v2/carts/add', [
            'id' => $this->productA,
            'quantity' => 1,
            'variant' => 'default',
            'temp_user_id' => 'temp-a',
            'cost_matrix' => 'test',
        ])->assertOk()->assertJson(['result' => true]);

        $cartA = Cart::where('temp_user_id', 'temp-a')->whereNull('user_id')->first();
        $this->assertNotNull($cartA, 'guest cart A must be created');

        // guest B's list is empty
        $this->postJson('/api/v2/carts', ['temp_user_id' => 'temp-b'])
            ->assertOk()->assertJsonPath('data', []);

        // guest A's list contains the item
        $this->postJson('/api/v2/carts', ['temp_user_id' => 'temp-a'])
            ->assertOk()->assertJsonCount(1, 'data');

        // guest B cannot change guest A's cart quantity
        $this->postJson('/api/v2/carts/change-quantity', [
            'id' => $cartA->id,
            'quantity' => 5,
            'temp_user_id' => 'temp-b',
        ])->assertOk()->assertJson(['result' => false]);
        $this->assertSame(1, (int) $cartA->fresh()->quantity);
    }

    public function test_authenticated_cart_is_bound_to_sanctum_actor(): void
    {
        $this->actingAs(User::find($this->customerA), 'sanctum')
            ->postJson('/api/v2/carts/add', [
                'id' => $this->productA,
                'quantity' => 1,
                'variant' => 'default',
                'cost_matrix' => 'test',
            ])->assertOk()->assertJson(['result' => true]);

        $cartA = Cart::where('user_id', $this->customerA)->whereNull('temp_user_id')->first();
        $this->assertNotNull($cartA, 'authenticated cart A must be bound to user A');

        // customer B cannot change customer A's cart quantity
        $this->actingAs(User::find($this->customerB), 'sanctum')
            ->postJson('/api/v2/carts/change-quantity', [
                'id' => $cartA->id,
                'quantity' => 5,
            ])->assertOk()->assertJson(['result' => false]);
        $this->assertSame(1, (int) $cartA->fresh()->quantity);

        // customer B's cart list is empty
        $this->actingAs(User::find($this->customerB), 'sanctum')
            ->postJson('/api/v2/carts', [])
            ->assertOk()->assertJsonPath('data', []);
    }

    public function test_authenticated_user_matching_user_id_is_accepted(): void
    {
        $this->actingAs(User::find($this->customerA), 'sanctum')
            ->postJson('/api/v2/carts/add', [
                'id' => $this->productA,
                'quantity' => 1,
                'variant' => 'default',
                'user_id' => $this->customerA,
                'cost_matrix' => 'test',
            ])->assertOk()->assertJson(['result' => true]);

        $cart = Cart::where('user_id', $this->customerA)->first();
        $this->assertNotNull($cart);
        $this->assertNull($cart->temp_user_id, 'middleware must strip guest temp_user_id for actors');
    }

    public function test_authenticated_user_cannot_select_another_identity(): void
    {
        $this->actingAs(User::find($this->customerA), 'sanctum')
            ->postJson('/api/v2/carts/add', [
                'id' => $this->productA,
                'quantity' => 1,
                'variant' => 'default',
                'user_id' => $this->customerB,
                'cost_matrix' => 'test',
            ])->assertStatus(403);
    }

    public function test_guest_cannot_select_user_identity(): void
    {
        $this->postJson('/api/v2/carts/add', [
            'id' => $this->productA,
            'quantity' => 1,
            'variant' => 'default',
            'user_id' => $this->customerA,
            'cost_matrix' => 'test',
        ])->assertStatus(401);
    }

    public function test_authenticated_user_cannot_destroy_another_users_cart(): void
    {
        $this->actingAs(User::find($this->customerA), 'sanctum')
            ->postJson('/api/v2/carts/add', [
                'id' => $this->productA,
                'quantity' => 1,
                'variant' => 'default',
                'cost_matrix' => 'test',
            ])->assertOk();

        $cartA = Cart::where('user_id', $this->customerA)->first();
        $this->assertNotNull($cartA);

        // customer B's destroy of A's cart must not remove it
        $this->actingAs(User::find($this->customerB), 'sanctum')
            ->delete('/api/v2/carts/'.$cartA->id)
            ->assertOk();

        $this->assertNotNull(Cart::find($cartA->id), 'cross-identity destroy must not delete the cart');
    }

    public function test_authenticated_user_can_destroy_own_cart(): void
    {
        $this->actingAs(User::find($this->customerA), 'sanctum')
            ->postJson('/api/v2/carts/add', [
                'id' => $this->productA,
                'quantity' => 1,
                'variant' => 'default',
                'cost_matrix' => 'test',
            ])->assertOk();

        $cartA = Cart::where('user_id', $this->customerA)->first();
        $this->assertNotNull($cartA);

        $this->actingAs(User::find($this->customerA), 'sanctum')
            ->delete('/api/v2/carts/'.$cartA->id)
            ->assertOk();

        $this->assertNull(Cart::find($cartA->id), 'own destroy must delete the cart');
    }

    public function test_process_is_identity_scoped(): void
    {
        $this->actingAs(User::find($this->customerA), 'sanctum')
            ->postJson('/api/v2/carts/add', [
                'id' => $this->productA,
                'quantity' => 1,
                'variant' => 'default',
                'cost_matrix' => 'test',
            ])->assertOk();

        $cartA = Cart::where('user_id', $this->customerA)->first();
        $this->assertNotNull($cartA);

        $this->actingAs(User::find($this->customerB), 'sanctum')
            ->postJson('/api/v2/carts/process', [
                'cart_ids' => $cartA->id,
                'cart_quantities' => 2,
            ])->assertOk()->assertJson(['result' => false]);

        $this->assertSame(1, (int) $cartA->fresh()->quantity);
    }

    public function test_guest_customer_info_check_does_not_require_identity(): void
    {
        $this->postJson('/api/v2/guest-customer-info-check', [
            'email' => 'nobody@example.com',
            'phone' => '03001234567',
        ])->assertOk()->assertJson(['result' => false]);
    }

    private function seedUsersAndProduct(): void
    {
        $this->sellerA = (int) DB::table('users')->insertGetId([
            'name' => 'Api Seller A',
            'email' => 'api_seller_a_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => 0,
        ]);
        $this->sellerB = (int) DB::table('users')->insertGetId([
            'name' => 'Api Seller B',
            'email' => 'api_seller_b_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => 0,
        ]);
        $this->customerA = (int) DB::table('users')->insertGetId([
            'name' => 'Api Customer A',
            'email' => 'api_customer_a_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        $this->customerB = (int) DB::table('users')->insertGetId([
            'name' => 'Api Customer B',
            'email' => 'api_customer_b_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);

        $this->productA = (int) DB::table('products')->insertGetId([
            'name' => 'Api Product A',
            'slug' => 'api-product-'.uniqid(),
            'user_id' => $this->sellerA,
            'added_by' => 'seller',
            'unit_price' => 1000,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
            'min_qty' => 1,
        ]);
        DB::table('product_stocks')->insert([
            'product_id' => $this->productA,
            'sku' => 'API'.substr(uniqid(), -4),
            'price' => 1000,
            'qty' => 10,
            'variant' => 'default',
        ]);
    }
}
