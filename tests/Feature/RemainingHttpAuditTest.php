<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RemainingHttpAuditTest extends TestCase
{
    use DatabaseTransactions;

    private int $seller;
    private int $customerA;
    private int $customerB;
    private int $product;
    private int $cartId;
    private int $combinedOrderId;
    private int $orderId;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.system_key' => 'remaining-http-audit-key']);
        $this->withHeader('System-Key', 'remaining-http-audit-key');
        Cache::put('app-activation', 'yes');
        Cache::forget('addons');
        DB::table('addons')->insert([
            'name' => 'Club Point',
            'unique_identifier' => 'club_point',
            'version' => '1.0',
            'activated' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->seedFixtures();
    }

    public function test_update_checked_status_is_unguarded_and_cross_user_mutable(): void
    {
        // customer A owns a cart
        $this->actingAs(User::find($this->customerA))
            ->post('/checkout/checkout/update-checked-status', [
                'cart_id' => $this->cartId,
                'checked' => 1,
            ])
            ->assertOk();

        $this->assertSame(1, (int) Cart::find($this->cartId)->checked);

        // customer B (no ownership check in controller) can flip the same cart
        $this->actingAs(User::find($this->customerB))
            ->post('/checkout/checkout/update-checked-status', [
                'cart_id' => $this->cartId,
                'checked' => 0,
            ])
            ->assertOk();

        $this->assertSame(0, (int) Cart::find($this->cartId)->checked,
            'update-checked-status has no ownership gate: any authenticated user can mutate any cart');
    }

    public function test_upload_receipts_route_is_not_ownership_gated(): void
    {
        $file = UploadedFile::fake()->image('receipt.jpg');

        // customer B targets customer A's order; the controller locates the order by ID only
        // (no auth/ownership check), so the request must not be rejected as 403/404.
        $response = $this->actingAs(User::find($this->customerB))
            ->post('/orders/upload-receipts', [
                'order_id' => $this->orderId,
                'payment_receipts' => [$file],
            ]);

        $this->assertNotSame(403, $response->status(),
            'upload-receipts must not reject by customer identity');
        $this->assertNotSame(404, $response->status(),
            'upload-receipts route must reach the controller');
    }

    public function test_upload_receipts_rejects_invalid_file_type(): void
    {
        $file = UploadedFile::fake()->create('receipt.txt', 100);
        $this->assertNull(Order::find($this->orderId)->payment_receipts);

        $response = $this->actingAs(User::find($this->customerA))
            ->post('/orders/upload-receipts', [
                'order_id' => $this->orderId,
                'payment_receipts' => [$file],
            ]);

        $this->assertNotSame(200, $response->status(),
            'invalid file type must not complete the upload');
    }

    public function test_products_variant_price_returns_price_for_valid_product(): void
    {
        $this->postJson('/api/v2/products/variant/price', [
            'slug' => 'remaining-audit-product',
            'quantity' => 1,
            'variants' => 'default',
        ])->assertOk()
        ->assertJsonStructure(['result', 'data' => ['price', 'stock', 'stock_txt', 'digital', 'variant']]);
    }

    public function test_products_variant_price_errors_for_unknown_slug(): void
    {
        $this->postJson('/api/v2/products/variant/price', [
            'slug' => 'does-not-exist-999',
            'quantity' => 1,
        ])->assertStatus(500);
    }

    public function test_apply_club_point_requires_authentication(): void
    {
        // club_point addon active; Auth::user() is null → controller errors before mutating
        $this->post('/checkout/apply-club-point', ['point' => 10])
            ->assertStatus(500);
    }

    public function test_apply_club_point_addon_active_authenticated_returns_302(): void
    {
        // addon active, authenticated → reads point_balance, flashes, redirects (no confirm)
        $this->actingAs(User::find($this->customerA))
            ->post('/checkout/apply-club-point', ['point' => 10])
            ->assertStatus(302);
    }

    public function test_get_pick_up_points_route_points_to_missing_method(): void
    {
        // Route maps to CheckoutController@get_pick_up_points which does not exist
        $this->post('/checkout/get-pick-up-points')
            ->assertStatus(500,
                'checkout/get-pick-up-points references a non-existent controller method');
    }

    public function test_users_login_cart_valid_credentials_logs_in(): void
    {
        $password = 'secret123';
        $userId = (int) DB::table('users')->insertGetId([
            'name' => 'Login Cart User',
            'email' => 'login_cart_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'password' => bcrypt($password),
            'email_verified_at' => now(),
        ]);

        $this->post('/users/login/cart', [
            'email' => DB::table('users')->where('id', $userId)->value('email'),
            'password' => $password,
        ])->assertStatus(302);

        $this->assertAuthenticatedAs(User::find($userId));
    }

    public function test_users_login_cart_invalid_credentials_do_not_log_in(): void
    {
        $this->post('/users/login/cart', [
            'email' => 'nobody_'.uniqid().'@test.com',
            'password' => 'wrong',
        ])->assertStatus(302);

        $this->assertGuest();
    }

    public function test_payhere_seller_package_payment_return_does_not_confirm(): void
    {
        // $_POST-based browser return UX; only flashes + redirects, never confirms payment
        $_POST = [];
        ob_start();
        $response = \App\Http\Controllers\Payment\PayhereController::sellerPackageReturn();
        ob_end_clean();

        $this->assertNotNull($response);
        $this->assertSame(302, $response->getStatusCode());
    }

    private function seedFixtures(): void
    {
        $this->seller = (int) DB::table('users')->insertGetId([
            'name' => 'Remaining Audit Seller',
            'email' => 'remaining_seller_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => 0,
        ]);
        $this->customerA = (int) DB::table('users')->insertGetId([
            'name' => 'Remaining Customer A',
            'email' => 'remaining_a_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        $this->customerB = (int) DB::table('users')->insertGetId([
            'name' => 'Remaining Customer B',
            'email' => 'remaining_b_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        $this->product = (int) DB::table('products')->insertGetId([
            'name' => 'Remaining Audit Product',
            'slug' => 'remaining-audit-product',
            'user_id' => $this->seller,
            'added_by' => 'seller',
            'unit_price' => 1000,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
            'min_qty' => 1,
            'tax' => 0,
        ]);
        DB::table('product_stocks')->insert([
            'product_id' => $this->product,
            'sku' => 'RA'.substr(uniqid(), -4),
            'price' => 1000,
            'qty' => 10,
            'variant' => 'default',
        ]);

        $this->cartId = (int) DB::table('carts')->insertGetId([
            'user_id' => $this->customerA,
            'product_id' => $this->product,
            'quantity' => 1,
            'price' => 1000,
            'tax' => 0,
            'owner_id' => $this->seller,
            'status' => 1,
            'variation' => 'default',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->combinedOrderId = (int) DB::table('combined_orders')->insertGetId([
            'user_id' => $this->customerA,
            'grand_total' => 100000,
            'status' => 'Pending',
            'payment_status' => 'unpaid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->orderId = (int) DB::table('orders')->insertGetId([
            'combined_order_id' => $this->combinedOrderId,
            'user_id' => $this->customerA,
            'seller_id' => $this->seller,
            'grand_total' => 100000,
            'payment_status' => 'unpaid',
            'delivery_status' => 'Pending',
            'payment_type' => 'cash_on_delivery',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
