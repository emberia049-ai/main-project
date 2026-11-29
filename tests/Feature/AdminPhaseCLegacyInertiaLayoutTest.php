<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPhaseCLegacyInertiaLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_legacy_products_index_uses_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('products.all'))
            ->assertOk()
            ->assertSee('Admin\/Legacy\/ProductsIndex', false)
            ->assertSee('adminNav', false)
            ->assertSee('All products', false);
    }

    public function test_legacy_orders_index_uses_admin_layout_chrome(): void
    {
        $admin = $this->adminWithOrderPermission();

        $this->actingAs($admin)->get(route('all_orders.index'))
            ->assertOk()
            ->assertSee('Admin\/Legacy\/OrdersIndex', false)
            ->assertSee('adminNav', false)
            ->assertSee('All orders', false);
    }

    public function test_reports_hub_uses_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Admin\/Legacy\/ReportsHub', false)
            ->assertSee('adminNav', false)
            ->assertSee('Stock report', false);
    }

    public function test_stock_report_uses_admin_layout_chrome(): void
    {
        $admin = $this->adminWithStockPermission();

        $this->actingAs($admin)->get(route('stock_report.index'))
            ->assertOk()
            ->assertSee('Admin\/Legacy\/StockReport', false)
            ->assertSee('adminNav', false)
            ->assertSee('Stock report', false);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'phase-c-legacy@bighouz.test']);
        $admin->name = 'Phase C Legacy Admin';
        $admin->user_type = 'admin';
        $admin->save();

        return $admin;
    }

    private function adminWithOrderPermission(): User
    {
        $admin = $this->admin();
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_all_orders', 'guard_name' => 'web']);
        $admin->assignRole($role);
        if (! $role->hasPermissionTo('view_all_orders')) {
            $role->givePermissionTo('view_all_orders');
        }

        return $admin;
    }

    private function adminWithStockPermission(): User
    {
        $admin = $this->admin();
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'products_stock_report', 'guard_name' => 'web']);
        $admin->assignRole($role);
        if (! $role->hasPermissionTo('products_stock_report')) {
            $role->givePermissionTo('products_stock_report');
        }

        return $admin;
    }
}