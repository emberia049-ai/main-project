<?php

namespace App\Console\Commands;

use App\Services\CommerceE2eFixtureService;
use Illuminate\Console\Command;

class CommerceE2ePrepare extends Command
{
    protected $signature = 'commerce:e2e-prepare';

    protected $description = 'Prepare deterministic seller/customer rows for local Playwright signed-in flows';

    public function handle(CommerceE2eFixtureService $fixtures): int
    {
        $result = $fixtures->prepare();

        if (! ($result['enabled'] ?? false)) {
            $this->warn('E2E fixtures disabled. Set COMMERCE_E2E_FIXTURES=true and use local/testing APP_ENV.');

            return self::SUCCESS;
        }

        $this->info('E2E seller: '.$result['seller_email'].' (password in docs/testing/PLAYWRIGHT.md)');
        $this->info('Payout eligible amount: '.$result['payout_eligible']);

        return self::SUCCESS;
    }
}