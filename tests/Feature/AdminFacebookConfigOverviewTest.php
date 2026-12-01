<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdminFacebookConfigSnapshot;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminFacebookConfigOverviewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_facebook_chat_overview_hides_page_id_and_keeps_legacy_form(): void
    {
        $admin = $this->adminWithPermission('facebook_chat');

        $overview = $this->actingAs($admin)->get(route('facebook_chat.index'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/FacebookChat', false)
            ->assertSee('Facebook chat', false);

        $pageId = (string) env('FACEBOOK_PAGE_ID');
        if ($pageId !== '') {
            $overview->assertDontSee($pageId, false);
        }

        $this->actingAs($admin)->get(route('facebook_chat.legacy'))
            ->assertOk()
            ->assertSee('Facebook Chat Setting', false);
    }

    public function test_facebook_chat_overview_blocks_users_without_permission(): void
    {
        $this->actingAs($this->admin())->get(route('facebook_chat.index'))
            ->assertForbidden();
    }

    public function test_facebook_comment_overview_hides_app_id_and_keeps_legacy_form(): void
    {
        $admin = $this->adminWithPermission('facebook_comment');

        $overview = $this->actingAs($admin)->get(route('facebook-comment'))
            ->assertOk()
            ->assertSee('Admin\/Settings\/FacebookComment', false)
            ->assertSee('Facebook comment', false);

        $appId = (string) env('FACEBOOK_APP_ID');
        if ($appId !== '') {
            $overview->assertDontSee($appId, false);
        }

        $this->actingAs($admin)->get(route('facebook-comment.legacy'))
            ->assertOk()
            ->assertSee('Facebook Comment Setting', false);
    }

    public function test_facebook_comment_overview_blocks_users_without_permission(): void
    {
        $this->actingAs($this->admin())->get(route('facebook-comment'))
            ->assertForbidden();
    }

    public function test_facebook_snapshot_reports_flags_without_secret_values(): void
    {
        $snapshot = new AdminFacebookConfigSnapshot();
        $chat = $snapshot->chat();
        $comment = $snapshot->comment();

        $this->assertIsBool($chat['pageIdConfigured']);
        $this->assertIsBool($comment['appIdConfigured']);
        $this->assertNotContains((string) env('FACEBOOK_PAGE_ID'), $chat);
        $this->assertNotContains((string) env('FACEBOOK_APP_ID'), $comment);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'facebook-config-admin@bighouz.test']);
        $admin->name = 'Facebook Config Admin';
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