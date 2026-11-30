<?php

namespace App\Console\Commands;

use App\Services\CommerceE2eFixtureService;
use Illuminate\Console\Command;

class CommerceE2ePrepare extends Command
{
    protected $signature = 'commerce:e2e-prepare {--workers= : Prepare N worker-scoped fixture users (defaults to commerce.e2e_fixture_workers)}';

    protected $description = 'Prepare deterministic seller/customer rows for local Playwright signed-in flows';

    public function handle(CommerceE2eFixtureService $fixtures): int
    {
        $workers = $this->option('workers');
        $workerCount = $workers !== null && $workers !== ''
            ? max(1, (int) $workers)
            : (int) config('commerce.e2e_fixture_workers', 1);

        $results = $workerCount > 1
            ? $fixtures->prepareAllWorkers($workerCount)
            : [$fixtures->prepare()];

        if (! ($results[0]['enabled'] ?? false)) {
            $this->warn('E2E fixtures disabled. Set COMMERCE_E2E_FIXTURES=true and use local/testing APP_ENV.');

            return self::SUCCESS;
        }

        foreach ($results as $result) {
            $this->info(sprintf(
                'E2E worker %d seller: %s (password in docs/testing/PLAYWRIGHT.md)',
                $result['worker'] ?? 0,
                $result['seller_email']
            ));
        }
        $this->info('Payout eligible amount: '.$results[0]['payout_eligible']);

        return self::SUCCESS;
    }
}