<?php

namespace Tests\Feature;

use App\Models\Tax;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminLegacyTaxInertiaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tax_index_renders_inertia_overview(): void
    {
        $tax = Tax::query()->first();
        if ($tax === null) {
            $tax = new Tax;
            $tax->name = 'E2E VAT';
            $tax->tax_status = 1;
            $tax->save();
        }

        $admin = $this->adminWithPermission('vat_&_tax_setup');

        $this->actingAs($admin)->get(route('tax.index'))
            ->assertOk()
            ->assertSee('Admin\/Legacy\/TaxesIndex', false)
            ->assertSee('tax-configuration', false);
    }

    public function test_tax_legacy_route_still_serves_blade_manager(): void
    {
        $admin = $this->adminWithPermission('vat_&_tax_setup');

        $this->actingAs($admin)->get(route('tax.legacy'))
            ->assertOk()
            ->assertSee('All Taxes', false);
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = User::firstOrNew(['email' => 'tax-inertia@bighouz.test']);
        $admin->name = 'Tax Inertia Admin';
        $admin->user_type = 'admin';
        $admin->save();

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        $admin->assignRole($role);
        if (! $role->hasPermissionTo($permission)) {
            $role->givePermissionTo($permission);
        }

        return $admin;
    }
}