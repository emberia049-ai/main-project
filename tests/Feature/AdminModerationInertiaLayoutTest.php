<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminModerationInertiaLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_product_moderation_uses_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.moderation.products'))
            ->assertOk()
            ->assertSee('Admin\/Products\/Moderation', false)
            ->assertSee('adminNav', false)
            ->assertSee('adminContext', false)
            ->assertSee('Product moderation', false);
    }

    public function test_seller_moderation_uses_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.moderation.sellers'))
            ->assertOk()
            ->assertSee('Admin\/Sellers\/Moderation', false)
            ->assertSee('adminNav', false)
            ->assertSee('adminContext', false)
            ->assertSee('Seller approvals', false);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'moderation-layout-admin@bighouz.test']);
        $admin->name = 'Moderation Layout Admin';
        $admin->user_type = 'admin';
        $admin->save();

        return $admin;
    }
}