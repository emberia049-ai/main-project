<?php

namespace Tests\Feature;

use App\Models\Language;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminLegacyLanguagesInertiaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_languages_index_renders_inertia_overview(): void
    {
        $language = Language::query()->where('code', 'tst')->first();
        if ($language === null) {
            $language = new Language;
            $language->name = 'Test Lang';
            $language->code = 'tst';
            $language->app_lang_code = 'en';
            $language->rtl = 0;
            $language->status = 1;
            $language->save();
        }

        $admin = $this->adminWithPermission('language_setup');

        $this->actingAs($admin)->get(route('languages.index'))
            ->assertOk()
            ->assertSee('Admin\/Legacy\/LanguagesIndex', false)
            ->assertSee('language-configuration', false);
    }

    public function test_languages_legacy_route_still_serves_blade_manager(): void
    {
        $admin = $this->adminWithPermission('language_setup');

        $this->actingAs($admin)->get(route('languages.legacy'))
            ->assertOk()
            ->assertViewIs('backend.setup_configurations.languages.index');
    }

    public function test_non_admin_cannot_open_languages_inertia_index(): void
    {
        $customer = User::firstOrNew(['email' => 'languages-guest@bighouz.test']);
        $customer->user_type = 'customer';
        $customer->save();

        $this->actingAs($customer)->get(route('languages.index'))->assertNotFound();
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = User::firstOrNew(['email' => 'languages-inertia@bighouz.test']);
        $admin->name = 'Languages Inertia Admin';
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