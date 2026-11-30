<?php

namespace Tests\Feature;

use Tests\TestCase;

class KycStagingReadinessTest extends TestCase
{
    public function test_kyc_staging_runbook_and_s3_disk_are_configured(): void
    {
        $root = base_path();

        $this->assertFileExists($root.'/docs/testing/KYC_STAGING_VALIDATION.md');
        $this->assertFileExists($root.'/docs/testing/KYC_PRODUCTION_DISK.md');
        $this->assertFileExists($root.'/docs/testing/KYC_CDN_HARDENING.md');
        $this->assertFileExists($root.'/scripts/kyc-staging-preflight.ps1');

        $this->assertSame(
            env('KYC_FILESYSTEM_DISK', 'seller_kyc'),
            config('commerce.kyc_disk')
        );

        $aws = config('filesystems.disks.aws');
        $this->assertIsArray($aws);
        $this->assertSame('s3', $aws['driver'] ?? null);
    }

    public function test_kyc_staging_preflight_script_checks_aws_env_when_disk_is_aws(): void
    {
        $script = file_get_contents(base_path('scripts/kyc-staging-preflight.ps1'));

        $this->assertIsString($script);
        $this->assertStringContainsString('AWS_BUCKET', $script);
        $this->assertStringContainsString('KYC_FILESYSTEM_DISK', $script);
    }
}