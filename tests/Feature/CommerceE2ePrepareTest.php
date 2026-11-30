<?php

namespace Tests\Feature;

use App\Services\CommerceE2eFixtureService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class CommerceE2ePrepareTest extends TestCase
{
    use DatabaseTransactions;

    public function test_e2e_fixture_command_is_noop_when_disabled(): void
    {
        Config::set('commerce.e2e_fixtures', false);
        $this->artisan('commerce:e2e-prepare')->assertExitCode(0);
    }

    public function test_e2e_fixture_service_seeds_seller_and_delivered_order(): void
    {
        Config::set('commerce.e2e_fixtures', true);

        $result = app(CommerceE2eFixtureService::class)->prepare();
        $this->assertTrue($result['enabled']);
        $this->assertSame(CommerceE2eFixtureService::SELLER_EMAIL, $result['seller_email']);
        $this->assertSame(CommerceE2eFixtureService::CUSTOMER_EMAIL, $result['customer_email']);
        $this->assertSame(CommerceE2eFixtureService::CHECKOUT_SKIN, $result['checkout_skin']);
        $this->assertGreaterThan(0, $result['checkout_cart_id']);
        $this->assertSame('40.00', $result['payout_eligible']);
    }

    public function test_e2e_fixture_service_prepares_distinct_worker_users(): void
    {
        Config::set('commerce.e2e_fixtures', true);

        $rows = app(CommerceE2eFixtureService::class)->prepareAllWorkers(2);

        $this->assertCount(2, $rows);
        $this->assertSame(CommerceE2eFixtureService::SELLER_EMAIL, $rows[0]['seller_email']);
        $this->assertSame('e2e-seller-w1@bighouz.test', $rows[1]['seller_email']);
        $this->assertNotSame($rows[0]['seller_id'], $rows[1]['seller_id']);
    }

    public function test_e2e_prepare_command_accepts_workers_option(): void
    {
        Config::set('commerce.e2e_fixtures', true);

        $this->artisan('commerce:e2e-prepare', ['--workers' => 2])->assertExitCode(0);
    }
}