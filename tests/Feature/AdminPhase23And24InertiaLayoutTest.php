<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPhase23And24InertiaLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_settings_hub_uses_admin_layout_chrome(): void
    {
        $admin = $this->adminWithPermission('general_settings');

        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/Hub', false)
            ->assertSee('adminNav', false)
            ->assertSee('General settings', false);
    }

    public function test_general_settings_uses_admin_layout_chrome(): void
    {
        $admin = $this->adminWithPermission('general_settings');

        $this->actingAs($admin)->get(route('general_setting.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/General', false)
            ->assertSee('adminNav', false)
            ->assertSee('General settings', false);
    }

    public function test_addons_index_uses_admin_layout_chrome(): void
    {
        $admin = $this->adminWithPermission('manage_addons');

        $this->actingAs($admin)->get(route('addons.index'))
            ->assertOk()
            ->assertSee('Admin\/Addons\/Index', false)
            ->assertSee('adminNav', false)
            ->assertSee('Addon manager', false);
    }

    public function test_brand_partners_use_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.brand_partners.index'))
            ->assertOk()
            ->assertSee('Admin\/BrandPartners\/Activity', false)
            ->assertSee('adminNav', false);

        $this->actingAs($admin)->get(route('admin.brand_inquiries.index'))
            ->assertOk()
            ->assertSee('Admin\/BrandPartners\/Inquiries', false)
            ->assertSee('adminNav', false);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'phase-23-24-admin@bighouz.test']);
        $admin->name = 'Phase 23 24 Admin';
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