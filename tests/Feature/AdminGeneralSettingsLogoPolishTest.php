<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminGeneralSettingsLogoPolishTest extends TestCase
{
    use DatabaseTransactions;

    public function test_general_settings_brand_assets_expose_inertia_and_legacy_upload_paths(): void
    {
        $admin = $this->adminWithPermission('general_settings');

        $this->actingAs($admin)->get(route('general_setting.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/General', false)
            ->assertSee('legacyLogos', false)
            ->assertSee('logoUpload', false)
            ->assertSee('logoClear', false)
            ->assertSee('general-setting\/legacy', false)
            ->assertSee('general-setting\/logos', false);
    }

    public function test_general_settings_template_includes_logo_testids(): void
    {
        $generalVue = (string) file_get_contents(base_path('resources/js/Pages/Admin/Settings/General.vue'));
        $this->assertStringContainsString('admin-general-settings-logos-empty', $generalVue);
        $this->assertStringContainsString('admin-general-settings-logos', $generalVue);
        $this->assertStringContainsString('admin-general-settings-logo-uploads', $generalVue);
        $this->assertStringContainsString('admin-general-settings-logo-clear', $generalVue);
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = User::firstOrNew(['email' => 'general-logo-polish@bighouz.test']);
        $admin->name = 'General Logo Polish Admin';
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