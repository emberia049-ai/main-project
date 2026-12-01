<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdminGoogleConfigSnapshot;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminGoogleConfigOverviewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_analytics_overview_hides_tracking_id_and_keeps_legacy_form(): void
    {
        $admin = $this->adminWithPermission('analytics_tools_configuration');

        $overview = $this->actingAs($admin)->get(route('google_analytics.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/Analytics', false)
            ->assertSee('Analytics tools', false);

        $trackingId = (string) env('TRACKING_ID');
        if ($trackingId !== '') {
            $overview->assertDontSee($trackingId, false);
        }

        $this->actingAs($admin)->get(route('google_analytics.legacy'))
            ->assertOk()
            ->assertSee('Facebook Pixel Setting', false);
    }

    public function test_analytics_overview_blocks_users_without_permission(): void
    {
        $this->actingAs($this->admin())->get(route('google_analytics.index'))
            ->assertForbidden();
    }

    public function test_recaptcha_overview_hides_secret_and_keeps_legacy_form(): void
    {
        $admin = $this->adminWithPermission('google_recaptcha_configuration');

        $overview = $this->actingAs($admin)->get(route('google_recaptcha.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/Recaptcha', false)
            ->assertSee('Google reCAPTCHA', false);

        $secret = (string) env('RECAPTCHA_SECRET_KEY');
        if ($secret !== '') {
            $overview->assertDontSee($secret, false);
        }

        $this->actingAs($admin)->get(route('google_recaptcha.legacy'))
            ->assertOk()
            ->assertSee('Google reCAPTCHA Setting', false);
    }

    public function test_maps_overview_hides_api_key_and_keeps_legacy_form(): void
    {
        $admin = $this->adminWithPermission('google_map_setting');

        $overview = $this->actingAs($admin)->get(route('google-map.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/Maps', false)
            ->assertSee('Google Maps', false);

        $apiKey = (string) env('MAP_API_KEY');
        if ($apiKey !== '') {
            $overview->assertDontSee($apiKey, false);
        }

        $this->actingAs($admin)->get(route('google-map.legacy'))
            ->assertOk()
            ->assertSee('Google Map Setting', false);
    }

    public function test_firebase_overview_hides_fcm_key_and_keeps_legacy_form(): void
    {
        $admin = $this->adminWithPermission('google_firebase_setting');

        $overview = $this->actingAs($admin)->get(route('google-firebase.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/Firebase', false)
            ->assertSee('Google Firebase', false);

        $fcmKey = (string) env('FCM_SERVER_KEY');
        if ($fcmKey !== '') {
            $overview->assertDontSee($fcmKey, false);
        }

        $this->actingAs($admin)->get(route('google-firebase.legacy'))
            ->assertOk()
            ->assertSee('Google Firebase Setting', false);
    }

    public function test_firebase_overview_blocks_users_without_permission(): void
    {
        $this->actingAs($this->admin())->get(route('google-firebase.index'))
            ->assertForbidden();
    }

    public function test_google_snapshot_reports_flags_without_secret_values(): void
    {
        $snapshot = new AdminGoogleConfigSnapshot();
        $analytics = $snapshot->analytics();
        $recaptcha = $snapshot->recaptcha();
        $firebase = $snapshot->firebase();

        $this->assertIsBool($analytics['trackingIdConfigured']);
        $this->assertIsBool($recaptcha['secretConfigured']);
        $this->assertIsBool($firebase['fcmKeyConfigured']);
        $this->assertNotContains((string) env('TRACKING_ID'), $analytics);
        $this->assertNotContains((string) env('RECAPTCHA_SECRET_KEY'), $recaptcha);
        $this->assertNotContains((string) env('FCM_SERVER_KEY'), $firebase);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'google-config-admin@bighouz.test']);
        $admin->name = 'Google Config Admin';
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
