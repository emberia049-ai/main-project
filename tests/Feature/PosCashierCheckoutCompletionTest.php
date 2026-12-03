<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosCashierCheckoutCompletionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_order_discount_is_persisted_and_tax_is_recalculated_on_discounted_net(): void
    {
        $this->activatePosAddon();
        $admin = $this->adminWithPermission('pos_manager');
        $adminUser = get_admin();
        $this->assertNotNull($adminUser);

        $stockId = $this->taxedStock((int) $adminUser->id, 1000, 10, 50);
        $this->actingAs($admin)->post(route('admin.pos.cashier.add'), ['stock_id' => $stockId])->assertRedirect();

        $cart = Cart::query()->where('owner_id', $adminUser->id)->first();
        $this->assertNotNull($cart);

        $this->actingAs($admin)->post(route('admin.pos.cashier.discount'), [
            'cart_id' => $cart->id,
            'discount_type' => 'fixed',
            'discount_value' => 100,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.pos.cashier.checkout'), [
            'payment_option' => 'cash',
            'customer_name' => 'Tax Buyer',
            'customer_phone' => '03001112233',
            'address' => '1 Tax Road',
            'city' => 'Karachi',
            'postal_code' => '74000',
            'order_discount_type' => 'fixed',
            'order_discount_value' => 40,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $order = Order::query()->where('order_from', 'pos')->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertEquals(40.0, (float) $order->coupon_discount);

        $detail = OrderDetail::query()->where('order_id', $order->id)->first();
        $this->assertNotNull($detail);
        // Net 900; 10% = 90; fixed tax 50 stays unscaled → 140 (not 135 from proportional scaling).
        $this->assertEquals(140.0, (float) $detail->tax);
        $this->assertEquals(900.0, (float) $detail->price);
        $this->assertEquals(1000.0, (float) $order->grand_total);
    }

    public function test_checkout_rechecks_stock_after_cart_add_and_preserves_cart_when_stock_became_unavailable(): void
    {
        $this->activatePosAddon();
        $admin = $this->adminWithPermission('pos_manager');
        $adminUser = get_admin();
        $stockId = $this->taxedStock((int) $adminUser->id, 1000, 10, 1);

        $this->actingAs($admin)->post(route('admin.pos.cashier.add'), ['stock_id' => $stockId])->assertRedirect();
        $cart = Cart::query()->where('owner_id', $adminUser->id)->where('product_id', '>', 0)->firstOrFail();
        DB::table('product_stocks')->where('id', $stockId)->update(['qty' => 0]);

        $this->actingAs($admin)->post(route('admin.pos.cashier.checkout'), [
            'payment_option' => 'cash',
            'customer_name' => 'Stale Stock Buyer',
            'customer_phone' => '03009998877',
            'address' => '1 Stock Road',
        ])->assertRedirect()->assertSessionHasErrors('checkout');

        $this->assertSame(0, Order::query()->where('order_from', 'pos')->count());
        $this->assertSame(0, (int) DB::table('product_stocks')->where('id', $stockId)->value('qty'));
        $this->assertSame(1, Cart::query()->whereKey($cart->id)->count());
    }

    public function test_selecting_a_customer_autofills_saved_shipping_address(): void
    {
        $this->activatePosAddon();
        $admin = $this->adminWithPermission('pos_manager');
        $customer = $this->customer();

        DB::table('addresses')->insert([
            'user_id' => $customer->id,
            'address' => '88 Autofill Avenue',
            'postal_code' => '54000',
            'set_default' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.pos.cashier.customer'), [
            'customer_id' => $customer->id,
        ])->assertRedirect();

        $this->actingAs($admin)->get(route('poin-of-sales.index'))
            ->assertOk()
            ->assertSee('88 Autofill Avenue', false)
            ->assertSee('54000', false);
    }

    private function activatePosAddon(): void
    {
        DB::table('addons')->updateOrInsert(
            ['unique_identifier' => 'pos_system'],
            ['name' => 'pos_system', 'version' => '1.0', 'activated' => 1, 'image' => '', 'purchase_code' => 'test']
        );
        Cache::forget('addons');
    }

    private function taxedStock(int $adminId, float $price, float $percentTax, float $fixedTax): int
    {
        $productId = DB::table('products')->insertGetId([
            'name' => 'Taxed POS Item',
            'slug' => 'pos-tax-'.uniqid(),
            'user_id' => $adminId,
            'added_by' => 'admin',
            'unit_price' => $price,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('product_taxes')->insert([
            ['product_id' => $productId, 'tax_id' => $this->taxId(), 'tax' => $percentTax, 'tax_type' => 'percent', 'created_at' => now(), 'updated_at' => now()],
            ['product_id' => $productId, 'tax_id' => $this->taxId(), 'tax' => $fixedTax, 'tax_type' => 'amount', 'created_at' => now(), 'updated_at' => now()],
        ]);

        return (int) DB::table('product_stocks')->insertGetId([
            'product_id' => $productId,
            'variant' => '',
            'sku' => 'TAX'.substr(uniqid(), -4),
            'price' => $price,
            'qty' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function taxId(): int
    {
        $existing = DB::table('taxes')->value('id');
        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::table('taxes')->insertGetId([
            'name' => 'POS Tax',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function customer(): User
    {
        $stamp = now();
        $id = DB::table('users')->insertGetId([
            'name' => 'Saved Address Customer',
            'email' => 'pos-addr-'.uniqid().'@bighouz.test',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);

        return User::findOrFail($id);
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = User::firstOrNew(['email' => 'pos-checkout@bighouz.test']);
        $admin->name = 'POS Checkout Admin';
        $admin->user_type = 'admin';
        $admin->save();

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        $admin->assignRole($role);
        if (!$role->hasPermissionTo($permission)) {
            $role->givePermissionTo($permission);
        }

        return $admin;
    }
}
