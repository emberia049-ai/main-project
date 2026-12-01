<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSettingsHubRun14PolishTest extends TestCase
{
    use DatabaseTransactions;

    public function test_settings_hub_links_language_inertia_index(): void
    {
        $admin = $this->adminWithPermission('general_settings');

        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Language setup', false)
            ->assertSee('admin\/languages', false);
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = User::firstOrNew(['email' => 'hub-run14@bighouz.test']);
        $admin->name = 'Hub Run 14 Admin';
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