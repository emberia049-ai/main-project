<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApiV2LegacyCommerceGuardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.system_key' => 'phase5-test-key']);
    }

    public function test_legacy_commerce_api_returns_410_when_disabled(): void
    {
        config(['commerce.api_legacy_enabled' => false]);
        $customer = $this->customer();

        $this->apiAs($customer)->postJson('/api/v2/order/store', [])
            ->assertStatus(410)
            ->assertJsonPath('result', false)
            ->assertJsonPath('migration.checkout', route('customer.checkout'));

        $this->apiAs($customer)->postJson('/api/v2/payments/pay/cod', [])
            ->assertStatus(410);

        $this->apiAs($customer)->postJson('/api/v2/payments/pay/wallet', [])
            ->assertStatus(410);

        $this->apiAs($customer)->postJson('/api/v2/payments/pay/manual', [])
            ->assertStatus(410);

        $this->apiAs($customer)->postJson('/api/v2/refund-request/send', [])
            ->assertStatus(410);
    }

    public function test_legacy_commerce_guard_allows_requests_when_enabled(): void
    {
        config(['commerce.api_legacy_enabled' => true]);
        $customer = $this->customer();

        $response = $this->apiAs($customer)->postJson('/api/v2/order/store', []);
        $this->assertNotSame(410, $response->getStatusCode());
    }

    private function apiAs(User $user)
    {
        return $this->actingAs($user)->withHeaders(['System-Key' => 'phase5-test-key']);
    }

    private function customer(): User
    {
        $stamp = now();
        $id = DB::table('users')->insertGetId([
            'name' => 'API Customer',
            'email' => 'api_customer_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);

        return User::findOrFail($id);
    }
}