<?php

namespace App\Console\Commands;

use App\Services\KycStagingPreflight as KycStagingPreflightService;
use Illuminate\Console\Command;

class KycStagingPreflight extends Command
{
    protected $signature = 'kyc:staging-preflight {--live : Run live S3 write/read/delete when COMMERCE_KYC_LIVE_S3_VALIDATE=1}';

    protected $description = 'Validate KYC S3 staging env (ops gate; see docs/testing/KYC_STAGING_VALIDATION.md)';

    public function handle(KycStagingPreflightService $preflight): int
    {
        $env = $preflight->checkEnvironment();
        if ($env['ok']) {
            $this->info($env['message']);
        } else {
            $this->error($env['message']);

            return self::FAILURE;
        }

        if ($this->option('live')) {
            $live = $preflight->liveStorageProbe();
            if ($live['ok']) {
                $this->info($live['message']);
            } else {
                $this->error($live['message']);

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}