<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApiV2CommerceRemovalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.system_key' => 'phase6-test-key']);
    }

    public function test_legacy_commerce_api_routes_are_removed(): void
    {
        $customer = $this->customer();

        $paths = [
            '/api/v2/order/store',
            '/api/v2/payments/pay/cod',
            '/api/v2/payments/pay/wallet',
            '/api/v2/payments/pay/manual',
            '/api/v2/refund-request/send',
        ];

        foreach ($paths as $path) {
            $response = $this->apiAs($customer)->postJson($path, []);
            $this->assertContains($response->getStatusCode(), [404, 405], $path);
        }
    }

    private function apiAs(User $user)
    {
        return $this->actingAs($user)->withHeaders(['System-Key' => 'phase6-test-key']);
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