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

class PosCashierParityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_scan_adds_product_by_sku_barcode(): void
    {
        $this->activatePosAddon();
        $admin = $this->adminWithPermission('pos_manager');
        $adminUser = get_admin();
        $this->assertNotNull($adminUser);

        $sku = 'BAR'.substr(uniqid(), -6);
        $stockId = $this->inhouseStockId((int) $adminUser->id, 'Barcode Widget', 50000, 3, $sku, 'EAN-'.substr(uniqid(), -5));

        $this->actingAs($admin)->post(route('admin.pos.cashier.scan'), ['code' => $sku])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $cart = Cart::query()->where('owner_id', $adminUser->id)->latest('id')->first();
        $this->assertNotNull($cart);
        $stockProductId = (int) DB::table('product_stocks')->where('id', $stockId)->value('product_id');
        $this->assertSame($stockProductId, (int) $cart->product_id);
    }

    public function test_admin_checkout_applies_line_and_order_discount_and_shipping_address(): void
    {
        $this->activatePosAddon();
        $admin = $this->adminWithPermission('pos_manager');
        $adminUser = get_admin();
        $this->assertNotNull($adminUser);

        $stockId = $this->inhouseStockId((int) $adminUser->id, 'Discount Panel', 200000, 2);

        $this->actingAs($admin)->post(route('admin.pos.cashier.add'), ['stock_id' => $stockId])->assertRedirect();
        $cart = Cart::query()->where('owner_id', $adminUser->id)->first();
        $this->assertNotNull($cart);

        $this->actingAs($admin)->post(route('admin.pos.cashier.discount'), [
            'cart_id' => $cart->id,
            'discount_type' => 'percent',
            'discount_value' => 10,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $cart->refresh();
        $this->assertGreaterThan(0, (float) $cart->discount);

        $this->actingAs($admin)->post(route('admin.pos.cashier.checkout'), [
            'payment_option' => 'cash',
            'customer_name' => 'POS Parity Buyer',
            'customer_phone' => '03005554433',
            'address' => '12 Solar Street',
            'city' => 'Lahore',
            'postal_code' => '54000',
            'order_discount_type' => 'fixed',
            'order_discount_value' => 500,
        ])->assertRedirect(route('poin-of-sales.index'))->assertSessionHasNoErrors();

        $order = Order::query()->where('order_from', 'pos')->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertLessThan(2000.0, (float) $order->grand_total);

        $shipping = json_decode((string) $order->shipping_address, true);
        $this->assertIsArray($shipping);
        $this->assertSame('12 Solar Street', $shipping['address']);
        $this->assertSame('Lahore', $shipping['city']);
        $this->assertSame('54000', $shipping['postal_code']);
    }

    private function activatePosAddon(): void
    {
        DB::table('addons')->updateOrInsert(
            ['unique_identifier' => 'pos_system'],
            ['name' => 'pos_system', 'version' => '1.0', 'activated' => 1, 'image' => '', 'purchase_code' => 'test']
        );
        Cache::forget('addons');
    }

    private function inhouseStockId(int $adminId, string $name, int $pricePaisa, int $qty, string $sku = '', ?string $barcode = null): int
    {
        $sku = $sku !== '' ? $sku : 'POS'.substr(uniqid(), -4);
        $productId = DB::table('products')->insertGetId([
            'name' => $name,
            'slug' => 'pos-'.uniqid(),
            'user_id' => $adminId,
            'added_by' => 'admin',
            'unit_price' => $pricePaisa / 100,
            'barcode' => $barcode,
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
            'sku' => $sku,
            'price' => $pricePaisa / 100,
            'qty' => $qty,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = User::firstOrNew(['email' => 'pos-parity@bighouz.test']);
        $admin->name = 'POS Parity Admin';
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