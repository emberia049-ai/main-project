<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosCashierLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_add_to_cart_and_checkout_with_cash_payment(): void
    {
        $this->activatePosAddon();
        $admin = $this->adminWithPermission('pos_manager');
        $adminUser = get_admin();
        $this->assertNotNull($adminUser);

        $stockId = $this->inhouseStockId((int) $adminUser->id, 'POS Solar Kit', 250000, 5);

        $this->actingAs($admin)->get(route('poin-of-sales.index'))
            ->assertOk()
            ->assertSee('Admin\/Pos\/Cashier', false)
            ->assertSee('POS Solar Kit', false);

        $this->actingAs($admin)->post(route('admin.pos.cashier.add'), ['stock_id' => $stockId])
            ->assertRedirect();

        $cart = Cart::query()->where('owner_id', $adminUser->id)->where('product_id', '>', 0)->first();
        $this->assertNotNull($cart);
        $this->assertSame(1, (int) $cart->quantity);

        $this->actingAs($admin)->post(route('admin.pos.cashier.checkout'), [
            'payment_option' => 'cash',
            'customer_name' => 'Walk-in Buyer',
            'customer_phone' => '03009998877',
        ])
            ->assertRedirect(route('poin-of-sales.index'))
            ->assertSessionHasNoErrors();

        $order = Order::query()->where('order_from', 'pos')->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('cash', $order->payment_type);
        $this->assertNull(Cart::find($cart->id));
    }

    public function test_pos_manager_returns_not_found_without_addon(): void
    {
        DB::table('addons')->where('unique_identifier', 'pos_system')->delete();
        Cache::forget('addons');

        $admin = $this->adminWithPermission('pos_manager');
        $this->actingAs($admin)->get(route('poin-of-sales.index'))->assertNotFound();
    }

    private function activatePosAddon(): void
    {
        DB::table('addons')->updateOrInsert(
            ['unique_identifier' => 'pos_system'],
            ['name' => 'pos_system', 'version' => '1.0', 'activated' => 1, 'image' => '', 'purchase_code' => 'test']
        );
        Cache::forget('addons');
    }

    private function inhouseStockId(int $adminId, string $name, int $pricePaisa, int $qty): int
    {
        $productId = DB::table('products')->insertGetId([
            'name' => $name,
            'slug' => 'pos-'.uniqid(),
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
            'sku' => 'POS'.substr(uniqid(), -4),
            'price' => $pricePaisa / 100,
            'qty' => $qty,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = User::firstOrNew(['email' => 'pos-cashier@bighouz.test']);
        $admin->name = 'POS Cashier Admin';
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