<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KycStagingPreflight
{
    /**
     * @return array{ok: bool, disk: string, message: string, missing: list<string>}
     */
    public function checkEnvironment(): array
    {
        $disk = (string) config('commerce.kyc_disk', 'seller_kyc');

        if (! in_array($disk, ['aws', 's3'], true)) {
            return [
                'ok' => true,
                'disk' => $disk,
                'message' => "Local KYC disk '{$disk}' — AWS env not required.",
                'missing' => [],
            ];
        }

        $required = ['AWS_ACCESS_KEY_ID', 'AWS_SECRET_ACCESS_KEY', 'AWS_DEFAULT_REGION', 'AWS_BUCKET'];
        $missing = [];
        foreach ($required as $key) {
            if (! $this->envPresent($key)) {
                $missing[] = $key;
            }
        }

        if ($missing !== []) {
            return [
                'ok' => false,
                'disk' => $disk,
                'message' => 'Missing AWS env for KYC aws disk: '.implode(', ', $missing),
                'missing' => $missing,
            ];
        }

        return [
            'ok' => true,
            'disk' => $disk,
            'message' => 'AWS env present for KYC aws disk.',
            'missing' => [],
        ];
    }

    /**
     * Optional live probe (ops). Writes and deletes a tiny object under seller-kyc/preflight/.
     *
     * @return array{ok: bool, message: string}
     */
    public function liveStorageProbe(): array
    {
        if (! filter_var(env('COMMERCE_KYC_LIVE_S3_VALIDATE', false), FILTER_VALIDATE_BOOL)) {
            return ['ok' => true, 'message' => 'Live S3 probe skipped (COMMERCE_KYC_LIVE_S3_VALIDATE not set).'];
        }

        $env = $this->checkEnvironment();
        if (! $env['ok']) {
            return ['ok' => false, 'message' => $env['message']];
        }

        $path = 'seller-kyc/preflight/'.Str::uuid()->toString().'.txt';
        $payload = 'kyc-staging-preflight-'.now()->toIso8601String();

        try {
            Storage::disk('aws')->put($path, $payload);
            $read = Storage::disk('aws')->get($path);
            Storage::disk('aws')->delete($path);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Live S3 probe failed: '.$e->getMessage()];
        }

        if ($read !== $payload) {
            return ['ok' => false, 'message' => 'Live S3 probe read mismatch.'];
        }

        return ['ok' => true, 'message' => 'Live S3 write/read/delete probe succeeded.'];
    }

    private function envPresent(string $key): bool
    {
        $value = env($key);

        return is_string($value) && trim($value) !== '';
    }
}