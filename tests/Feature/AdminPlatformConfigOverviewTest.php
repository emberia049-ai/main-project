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

    public function test_integration_updates_require_permission_and_reject_unlisted_environment_keys(): void
    {
        $this->actingAs($this->admin())
            ->post(route('google_recaptcha.update'), [
                'types' => ['CAPTCHA_KEY'],
                'CAPTCHA_KEY' => 'unauthorized-local-value',
                'google_recaptcha' => 1,
            ])
            ->assertForbidden();

        $admin = $this->adminWithPermission('analytics_tools_configuration');
        $this->actingAs($admin)
            ->post(route('google_analytics.update'), [
                'types' => ['APP_KEY'],
                'APP_KEY' => 'blocked-local-value',
                'google_analytics' => 1,
            ])
            ->assertForbidden();
    }

    public function test_payment_settings_require_permission_and_reject_unlisted_environment_keys(): void
    {
        $this->actingAs($this->adminWithEmail('payment-config-unprivileged@bighouz.test'))
            ->post(route('payment_method.update'), [
                'payment_method' => 'stripe',
                'types' => ['STRIPE_KEY'],
                'STRIPE_KEY' => 'pk_local_test',
            ])
            ->assertForbidden();

        $admin = $this->adminWithPermission('payment_methods_configurations');
        $this->actingAs($admin)
            ->post(route('payment_method.update'), [
                'payment_method' => 'stripe',
                'types' => ['APP_KEY'],
                'APP_KEY' => 'blocked-payment-test-value',
            ])
            ->assertForbidden();

        $this->actingAs($this->adminWithEmail('payment-activation-unprivileged@bighouz.test'))
            ->post(route('payment.activation'), ['id' => 1, 'value' => 1])
            ->assertForbidden();
    }

    public function test_map_coordinates_require_permission_and_valid_geographic_ranges(): void
    {
        $payload = [
            'types' => ['google_map_longtitude', 'google_map_latitude'],
            'google_map_longtitude' => 74.3,
            'google_map_latitude' => 91,
        ];

        $this->actingAs($this->admin())
            ->post(route('business_settings.update'), $payload)
            ->assertForbidden();

        $admin = $this->adminWithPermission('google_map_setting');
        $this->actingAs($admin)
            ->post(route('business_settings.update'), $payload)
            ->assertSessionHasErrors('google_map_latitude');
    }

    public function test_activation_endpoint_requires_feature_permission_and_rejects_unlisted_types(): void
    {
        $this->actingAs($this->adminWithEmail('activation-unprivileged@bighouz.test'))
            ->post(route('business_settings.update.activation'), [
                'type' => 'wallet_system',
                'value' => 1,
            ])
            ->assertForbidden();

        $admin = $this->adminWithPermission('features_activation');
        $this->actingAs($admin)
            ->post(route('business_settings.update.activation'), [
                'type' => 'APP_KEY',
                'value' => 'blocked-activation-test-value',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('business_settings.update'), [
                'types' => ['cash_payment'],
                'cash_payment' => 0,
            ])
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('business_settings.update'), [
                'types' => ['APP_KEY'],
                'APP_KEY' => 'blocked-generic-settings-test-value',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('business_settings.update.activation'), [
                'type' => 'wallet_system',
                'value' => 1,
            ])
            ->assertOk()
            ->assertSee('1');
        $this->assertDatabaseHas('business_settings', ['type' => 'wallet_system', 'value' => '1']);
    }

    private function admin(): User
    {
        return $this->adminWithEmail('platform-config-admin@bighouz.test');
    }

    private function adminWithEmail(string $email): User
    {
        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = 'Platform Config Admin';
        $admin->user_type = 'admin';
        $admin->save();

        return $admin;
    }

    private function adminWithPermission(string $permission): User
    {
        $admin = $this->admin();
        $role = Role::firstOrCreate(['name' => 'Platform Config Test ' . $permission, 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        $admin->assignRole($role);
        if (! $role->hasPermissionTo($permission)) {
            $role->givePermissionTo($permission);
        }

        return $admin;
    }
}
