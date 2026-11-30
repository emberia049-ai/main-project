<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdminFulfillmentConfigSnapshot;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCommerceConfigOverviewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_payment_methods_overview_uses_admin_layout_chrome(): void
    {
        $admin = $this->adminWithPermission('payment_methods_configurations');

        $this->actingAs($admin)->get(route('payment_method.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/PaymentMethods', false)
            ->assertSee('adminNav', false)
            ->assertSee('Payment methods', false);
    }

    public function test_payment_methods_overview_blocks_users_without_permission(): void
    {
        $this->actingAs($this->admin())->get(route('payment_method.index'))
            ->assertForbidden();
    }

    public function test_payment_methods_legacy_blade_still_reachable(): void
    {
        $admin = $this->adminWithPermission('payment_methods_configurations');

        $this->actingAs($admin)->get(route('payment_method.legacy'))
            ->assertOk()
            ->assertSee('Cash Payment', false);
    }

    public function test_shipping_overview_uses_admin_layout_and_legacy_form_remains(): void
    {
        $admin = $this->adminWithPermission('shipping_configuration');

        $this->actingAs($admin)->get(route('shipping_configuration.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/Shipping', false)
            ->assertSee('Shipping configuration', false);

        $this->actingAs($admin)->get(route('shipping_configuration.legacy'))
            ->assertOk()
            ->assertSee('Select Shipping Method', false);
    }

    public function test_order_overview_uses_admin_layout_and_legacy_form_remains(): void
    {
        $admin = $this->adminWithPermission('order_configuration');

        $this->actingAs($admin)->get(route('order_configuration.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/Order', false)
            ->assertSee('Order configuration', false);

        $this->actingAs($admin)->get(route('order_configuration.legacy'))
            ->assertOk()
            ->assertSee('Minimum Order Amount', false);
    }

    public function test_fulfillment_snapshot_labels_known_shipping_types(): void
    {
        $snapshot = new AdminFulfillmentConfigSnapshot();
        $shipping = $snapshot->shipping();
        $orders = $snapshot->orders();

        $this->assertArrayHasKey('shippingTypeLabel', $shipping);
        $this->assertArrayHasKey('minimumCheck', $orders);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'commerce-config-admin@bighouz.test']);
        $admin->name = 'Commerce Config Admin';
        $admin->user_type = 'admin';
        $admin->save();

        return $admin;
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = $this->admin();
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        $admin->assignRole($role);
        if (! $role->hasPermissionTo($permission)) {
            $role->givePermissionTo($permission);
        }

        return $admin;
    }
}
