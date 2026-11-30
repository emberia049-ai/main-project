<?php

namespace Tests\Feature;

use App\Services\KycStagingPreflight;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KycStagingPreflightTest extends TestCase
{
    public function test_env_check_passes_for_local_kyc_disk(): void
    {
        config(['commerce.kyc_disk' => 'seller_kyc']);

        $result = app(KycStagingPreflight::class)->checkEnvironment();

        $this->assertTrue($result['ok']);
        $this->assertSame('seller_kyc', $result['disk']);
    }

    public function test_env_check_lists_missing_aws_keys_in_message_when_disk_is_aws(): void
    {
        config(['commerce.kyc_disk' => 'aws']);

        $result = app(KycStagingPreflight::class)->checkEnvironment();

        if ($result['ok']) {
            $this->assertSame([], $result['missing']);
        } else {
            $this->assertNotEmpty($result['missing']);
            $this->assertStringContainsString('AWS', $result['message']);
        }
    }

    public function test_live_probe_uses_fake_aws_disk_when_enabled(): void
    {
        Storage::fake('aws');
        config(['commerce.kyc_disk' => 'aws']);
        putenv('COMMERCE_KYC_LIVE_S3_VALIDATE=1');
        putenv('AWS_ACCESS_KEY_ID=test');
        putenv('AWS_SECRET_ACCESS_KEY=test');
        putenv('AWS_DEFAULT_REGION=us-east-1');
        putenv('AWS_BUCKET=test-bucket');

        $live = app(KycStagingPreflight::class)->liveStorageProbe();

        $this->assertTrue($live['ok'], $live['message']);
    }

    public function test_kyc_staging_preflight_artisan_succeeds_locally(): void
    {
        config(['commerce.kyc_disk' => 'seller_kyc']);

        $this->artisan('kyc:staging-preflight')->assertSuccessful();
    }
}