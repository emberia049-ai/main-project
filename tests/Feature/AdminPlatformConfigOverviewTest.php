<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdminPlatformConfigSnapshot;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPlatformConfigOverviewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_smtp_overview_hides_password_and_keeps_legacy_form(): void
    {
        $admin = $this->adminWithPermission('smtp_settings');

        $overview = $this->actingAs($admin)->get(route('smtp_settings.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/Smtp', false)
            ->assertSee('SMTP settings', false);

        $password = (string) env('MAIL_PASSWORD');
        if ($password !== '') {
            $overview->assertDontSee($password, false);
        }

        $this->actingAs($admin)->get(route('smtp_settings.legacy'))
            ->assertOk()
            ->assertSee('SMTP Settings', false);
    }

    public function test_smtp_overview_blocks_users_without_permission(): void
    {
        $this->actingAs($this->admin())->get(route('smtp_settings.index'))
            ->assertForbidden();
    }

    public function test_filesystem_overview_hides_secret_and_keeps_legacy_form(): void
    {
        $admin = $this->adminWithPermission('file_system_&_cache_configuration');

        $overview = $this->actingAs($admin)->get(route('file_system.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/FileSystem', false)
            ->assertSee('File system', false);

        $secret = (string) env('AWS_SECRET_ACCESS_KEY');
        if ($secret !== '') {
            $overview->assertDontSee($secret, false);
        }

        $this->actingAs($admin)->get(route('file_system.legacy'))
            ->assertOk()
            ->assertSee('S3 File System Credentials', false);
    }

    public function test_social_login_overview_hides_client_secret_and_keeps_legacy_form(): void
    {
        $admin = $this->adminWithPermission('social_media_logins');

        $overview = $this->actingAs($admin)->get(route('social_login.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/SocialLogin', false)
            ->assertSee('Social login', false);

        $secret = (string) env('GOOGLE_CLIENT_SECRET');
        if ($secret !== '') {
            $overview->assertDontSee($secret, false);
        }

        $this->actingAs($admin)->get(route('social_login.legacy'))
            ->assertOk()
            ->assertSee('Google Login Credential', false);
    }

    public function test_platform_snapshot_reports_configuration_flags_without_secret_values(): void
    {
        $snapshot = new AdminPlatformConfigSnapshot();
        $smtp = $snapshot->smtp();
        $social = $snapshot->social();

        $this->assertArrayHasKey('passwordConfigured', $smtp);
        $this->assertIsBool($smtp['passwordConfigured']);
        $this->assertNotContains((string) env('MAIL_PASSWORD'), $smtp);
        $this->assertSame(['google', 'facebook', 'twitter', 'apple'], array_column($social, 'key'));
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'platform-config-admin@bighouz.test']);
        $admin->name = 'Platform Config Admin';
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
