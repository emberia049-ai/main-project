<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminLegacyCurrenciesInertiaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_currency_index_renders_inertia_overview(): void
    {
        $currency = Currency::where('code', 'TST')->first();
        if ($currency === null) {
            $currency = new Currency;
            $currency->name = 'Test Currency';
            $currency->code = 'TST';
            $currency->symbol = 'T$';
            $currency->exchange_rate = 1;
            $currency->status = 1;
            $currency->save();
        }

        $admin = $this->adminWithPermission('currency_setup');

        $this->actingAs($admin)->get(route('currency.index'))
            ->assertOk()
            ->assertSee('Admin\/Legacy\/CurrenciesIndex', false)
            ->assertSee('currency\/legacy', false);
    }

    public function test_currency_legacy_route_still_serves_blade_manager(): void
    {
        $admin = $this->adminWithPermission('currency_setup');

        $this->actingAs($admin)->get(route('currency.legacy'))
            ->assertOk()
            ->assertViewIs('backend.setup_configurations.currencies.index');
    }

    public function test_non_admin_cannot_open_currency_inertia_index(): void
    {
        $customer = User::firstOrNew(['email' => 'currency-guest@bighouz.test']);
        $customer->user_type = 'customer';
        $customer->save();

        $this->actingAs($customer)->get(route('currency.index'))->assertNotFound();
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = User::firstOrNew(['email' => 'currency-inertia@bighouz.test']);
        $admin->name = 'Currency Inertia Admin';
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