<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PosSellerCashierLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_can_add_to_cart_and_checkout_with_cash_payment(): void
    {
        $this->activatePosAddon();
        $seller = $this->sellerUser();
        $stockId = $this->sellerStockId((int) $seller->id, 'Seller POS Panel', 180000, 4);

        $this->actingAs($seller)->get(route('poin-of-sales.seller_index'))
            ->assertOk()
            ->assertSee('Seller\/Pos\/Cashier', false)
            ->assertSee('Seller POS Panel', false);

        $this->actingAs($seller)->post(route('seller.pos.cashier.add'), ['stock_id' => $stockId])
            ->assertRedirect();

        $cart = Cart::query()->where('owner_id', $seller->id)->where('product_id', '>', 0)->first();
        $this->assertNotNull($cart);
        $this->assertSame(1, (int) $cart->quantity);

        $this->actingAs($seller)->post(route('seller.pos.cashier.checkout'), [
            'payment_option' => 'cash',
            'customer_name' => 'Store Walk-in',
            'customer_phone' => '03001234567',
        ])
            ->assertRedirect(route('poin-of-sales.seller_index'))
            ->assertSessionHasNoErrors();

        $order = Order::query()->where('order_from', 'pos')->where('seller_id', $seller->id)->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame((int) $seller->id, (int) $order->seller_id);
        $this->assertNull(Cart::find($cart->id));
    }

    public function test_seller_pos_returns_not_found_without_addon(): void
    {
        DB::table('addons')->where('unique_identifier', 'pos_system')->delete();
        Cache::forget('addons');

        $seller = $this->sellerUser();
        $this->actingAs($seller)->get(route('poin-of-sales.seller_index'))->assertNotFound();
    }

    public function test_seller_cannot_add_admin_inhouse_stock_to_pos_cart(): void
    {
        $this->activatePosAddon();
        $seller = $this->sellerUser();
        $adminUser = get_admin();
        $this->assertNotNull($adminUser);
        $adminStock = $this->adminStockId((int) $adminUser->id, 'Admin Only SKU', 99900, 3);

        $this->actingAs($seller)->post(route('seller.pos.cashier.add'), ['stock_id' => $adminStock])
            ->assertRedirect();

        $this->assertNull(Cart::query()->where('owner_id', $seller->id)->first());
    }

    private function activatePosAddon(): void
    {
        DB::table('addons')->updateOrInsert(
            ['unique_identifier' => 'pos_system'],
            ['name' => 'pos_system', 'version' => '1.0', 'activated' => 1, 'image' => '', 'purchase_code' => 'test']
        );
        Cache::forget('addons');
    }

    private function sellerUser(): User
    {
        $stamp = now();
        $id = DB::table('users')->insertGetId([
            'name' => 'POS Seller '.uniqid(),
            'email' => 'pos-seller-'.uniqid().'@bighouz.test',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'serial_no' => random_int(1000, 9999),
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);

        return User::findOrFail($id);
    }

    private function sellerStockId(int $sellerId, string $name, int $pricePaisa, int $qty): int
    {
        $productId = DB::table('products')->insertGetId([
            'name' => $name,
            'slug' => 'seller-pos-'.uniqid(),
            'user_id' => $sellerId,
            'added_by' => 'seller',
            'unit_price' => $pricePaisa / 100,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) DB::table('product_stocks')->insertGetId([
            'product_id' => $productId,
            'variant' => '',
            'sku' => 'SPOS'.substr(uniqid(), -4),
            'price' => $pricePaisa / 100,
            'qty' => $qty,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function adminStockId(int $adminId, string $name, int $pricePaisa, int $qty): int
    {
        $productId = DB::table('products')->insertGetId([
            'name' => $name,
            'slug' => 'admin-pos-'.uniqid(),
            'user_id' => $adminId,
            'added_by' => 'admin',
            'unit_price' => $pricePaisa / 100,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) DB::table('product_stocks')->insertGetId([
            'product_id' => $productId,
            'variant' => '',
            'sku' => 'APOS'.substr(uniqid(), -4),
            'price' => $pricePaisa / 100,
            'qty' => $qty,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}