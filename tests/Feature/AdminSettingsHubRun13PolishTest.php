<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSettingsHubRun13PolishTest extends TestCase
{
    use DatabaseTransactions;

    public function test_settings_hub_links_currency_and_tax_inertia_indexes(): void
    {
        $admin = $this->adminWithPermission('general_settings');

        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Currency setup', false)
            ->assertSee('VAT \\u0026 tax setup', false)
            ->assertSee('admin\/currency', false)
            ->assertSee('admin\/tax', false);
    }

    public function test_general_settings_exposes_logo_upload_and_clear_routes(): void
    {
        $admin = $this->adminWithPermission('general_settings');

        $this->actingAs($admin)->get(route('general_setting.index'))
            ->assertOk()
            ->assertSee('logoUpload', false)
            ->assertSee('logoClear', false)
            ->assertSee('general-setting\/logos\/clear', false);
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = User::firstOrNew(['email' => 'hub-run13@bighouz.test']);
        $admin->name = 'Hub Run 13 Admin';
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