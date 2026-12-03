<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdminInertiaNav;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminInertiaNavParityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_inertia_nav_covers_mvp_commerce_ops_links(): void
    {
        $nav = app(AdminInertiaNav::class);
        $hrefs = $nav->hrefs();

        $this->assertGreaterThanOrEqual(14, count($hrefs));
        $this->assertContains(route('admin.deposit_requests'), $hrefs);
        $this->assertContains(route('admin.brand_partners.index'), $hrefs);
        $this->assertContains(route('admin.brand_inquiries.index'), $hrefs);
        $this->assertNotContains(route('admin.seller_kyc.index'), $hrefs);
        $this->assertNotContains(route('admin.refund_requests.index'), $hrefs);
    }

    public function test_inertia_nav_hrefs_load_for_admin_without_server_error(): void
    {
        $admin = $this->admin();
        $hrefs = app(AdminInertiaNav::class)->hrefs();

        foreach ($hrefs as $href) {
            $response = $this->actingAs($admin)->get($href);
            $this->assertLessThan(
                500,
                $response->getStatusCode(),
                "GET {$href} returned {$response->getStatusCode()}"
            );
        }
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'nav-parity-admin@bighouz.test']);
        $admin->name = 'Nav Parity Admin';
        $admin->user_type = 'admin';
        $admin->save();

        return $admin;
    }
}
