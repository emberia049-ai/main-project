<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminFulfillmentInertiaLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_fulfillment_index_uses_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.fulfillment.orders'))
            ->assertOk()
            ->assertSee('Admin\/Orders\/FulfillmentIndex', false)
            ->assertSee('adminNav', false)
            ->assertSee('adminContext', false)
            ->assertSee('Order fulfillment', false);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'fulfillment-layout-admin@bighouz.test']);
        $admin->name = 'Fulfillment Layout Admin';
        $admin->user_type = 'admin';
        $admin->save();

        return $admin;
    }
}