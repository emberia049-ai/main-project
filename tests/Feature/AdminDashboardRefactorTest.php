<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminDashboardRefactorTest extends TestCase
{
    use DatabaseTransactions;

    protected function getAdminUser(): User
    {
        $admin = User::firstOrNew(['email' => 'admin@bighouz.com']);
        $admin->name = 'Mian M Navid';
        $admin->username = 'admin';
        $admin->user_type = 'admin';
        $admin->save();

        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'admin_dashboard', 'guard_name' => 'web']);
        
        if (!$role->hasPermissionTo('admin_dashboard')) {
            $role->givePermissionTo($permission);
        }
        if (!$admin->hasRole('Super Admin')) {
            $admin->assignRole($role);
        }

        return $admin;
    }

    public function test_admin_dashboard_renders_hallmark_components_successfully(): void
    {
        $admin = $this->getAdminUser();
        $this->assertNotNull($admin, 'Admin user must exist');

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $this->assertStringContainsString('Admin\/Dashboard\/Index', (string) $response->getContent());
        $response->assertSee('Platform GMV', false);
        $response->assertSee('Wallet Balance', false);
        $response->assertSee('Total Orders', false);
        $response->assertSee('Marketplace Catalog', false);
        $response->assertSee('Revenue Telemetry', false);
        $response->assertSee('Order Fulfillment Pipeline', false);
        $response->assertSee('Merchant Ecosystem', false);
        $response->assertSee('In-House Retail Pulse', false);
        $response->assertSee('In-house Top Categories', false);
        $response->assertSee('In-house Top Brands', false);
        $response->assertSee('Operational dashboard', false);
        $response->assertSee('admin-revenue-yearly-chart', false);
        $response->assertSee('Yearly Sales', false);
        $response->assertSee('adminNav', false);
    }

    public function test_inhouse_top_categories_ajax_endpoint_returns_graceful_empty_state_or_items(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->post('/admin/dashboard/inhouse-top-categories', [
            'interval_type' => 'all'
        ]);

        $response->assertStatus(200);
        // Either leader item or graceful empty state must be rendered, never blank HTML
        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'bh-leader-item') || str_contains($content, 'bh-empty-state'),
            'Categories endpoint must render structured leaderboard or graceful empty state'
        );
    }

    public function test_inhouse_top_brands_ajax_endpoint_returns_graceful_empty_state_or_items(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->post('/admin/dashboard/inhouse-top-brands', [
            'interval_type' => 'all'
        ]);

        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'bh-leader-item') || str_contains($content, 'bh-empty-state'),
            'Brands endpoint must render structured leaderboard or graceful empty state'
        );
    }

    public function test_top_sellers_products_section_ajax_returns_graceful_empty_state_or_carousel(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->post('/admin/dashboard/top-sellers-products-section', [
            'interval_type' => 'all'
        ]);

        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'carousel-box') || str_contains($content, 'bh-empty-state'),
            'Top sellers endpoint must render seller carousel or graceful empty state'
        );
    }
}
