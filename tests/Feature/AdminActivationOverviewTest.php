<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdminActivationSnapshot;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminActivationOverviewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_activation_overview_uses_admin_layout_chrome(): void
    {
        $admin = $this->adminWithPermission('features_activation');

        $this->actingAs($admin)->get(route('activation.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/Activation', false)
            ->assertSee('adminNav', false)
            ->assertSee('Feature activation', false);
    }

    public function test_activation_overview_blocks_users_without_permission(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('activation.index'))
            ->assertForbidden();
    }

    public function test_activation_legacy_blade_still_reachable_for_authorized_admin(): void
    {
        $admin = $this->adminWithPermission('features_activation');

        $this->actingAs($admin)->get(route('activation.legacy'))
            ->assertOk()
            ->assertSee('Maintenance Mode', false);
    }

    public function test_general_settings_legacy_logo_uploader_still_reachable(): void
    {
        $admin = $this->adminWithPermission('general_settings');

        $this->actingAs($admin)->get(route('general_setting.legacy'))
            ->assertOk()
            ->assertSee('aizuploader', false);
    }

    public function test_activation_snapshot_includes_core_business_toggles(): void
    {
        $groups = (new AdminActivationSnapshot())->forPage();
        $labels = collect($groups)->flatMap(fn (array $g) => collect($g['items'])->pluck('label'))->all();

        $this->assertContains('Wallet system', $labels);
        $this->assertContains('Vendor system', $labels);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'activation-overview-admin@bighouz.test']);
        $admin->name = 'Activation Overview Admin';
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