<?php

namespace Tests\Feature;

use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminGeneralSettingsLogoUploadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_upload_white_logo_on_inertia_general_settings(): void
    {
        $admin = $this->adminWithPermission('general_settings');

        $response = $this->actingAs($admin)->post(route('general_setting.logos.store'), [
            'target' => 'white',
            'logo' => UploadedFile::fake()->image('white-logo.png', 120, 40),
        ]);

        $response->assertRedirect(route('general_setting.index'));

        $setting = BusinessSetting::where('type', 'system_logo_white')->first();
        $this->assertNotNull($setting);
        $this->assertNotSame('', (string) $setting->value);
    }

    public function test_guest_cannot_upload_general_setting_logo(): void
    {
        $this->post(route('general_setting.logos.store'), [
            'target' => 'white',
            'logo' => UploadedFile::fake()->image('white.png'),
        ])->assertRedirect();
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = User::firstOrNew(['email' => 'general-logo-upload@bighouz.test']);
        $admin->name = 'General Logo Upload Admin';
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