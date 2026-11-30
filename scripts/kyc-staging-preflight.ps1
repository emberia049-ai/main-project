#Requires -Version 5.1
param(
    [string]$ProjectRoot = (Split-Path -Parent $PSScriptRoot)
)

Set-Location $ProjectRoot

$disk = $env:KYC_FILESYSTEM_DISK
if (-not $disk) {
    $disk = 'seller_kyc'
}

if ($disk -eq 'aws' -or $disk -eq 's3') {
    $required = @('AWS_ACCESS_KEY_ID', 'AWS_SECRET_ACCESS_KEY', 'AWS_DEFAULT_REGION', 'AWS_BUCKET')
    $missing = @($required | Where-Object { -not $env:$_ })
    if ($missing.Count -gt 0) {
        Write-Error "KYC disk is $disk but missing env: $($missing -join ', '). See docs/testing/KYC_STAGING_VALIDATION.md"
        exit 2
    }
    Write-Host "KYC staging preflight: aws disk env present."
    Write-Host "Optional live probe: set COMMERCE_KYC_LIVE_S3_VALIDATE=1 and run: php artisan kyc:staging-preflight --live"
    exit 0
}

Write-Host "KYC staging preflight: local disk '$disk' (no AWS env required)."
Write-Host "Also available: php artisan kyc:staging-preflight"
exit 0