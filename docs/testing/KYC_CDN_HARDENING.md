# KYC CDN and public exposure hardening

**Goal:** KYC objects stay private when production uses `KYC_FILESYSTEM_DISK=aws`.

## Origin rules

1. **Bucket:** Block public ACLs and public bucket policies; app IAM role only for `s3:GetObject` / `PutObject` on the KYC prefix.
2. **CloudFront / CDN:** Do not map the KYC bucket prefix (e.g. `seller-kyc/`) to a public distribution behavior.
3. **Signed URLs only:** Admin download uses Laravel temporary URLs / stream — no permanent public object URLs in UI or API.
4. **Cache headers:** KYC responses must not be cached at shared CDN edges (`Cache-Control: private` on download responses).

## Verification (staging / prod ops)

| Check | Pass |
|-------|------|
| Anonymous `GET` to a known KYC object URL returns 403/404 | |
| CDN access log shows no hits on `seller-kyc/` from storefront origin | |
| Seller upload still succeeds with `storage_disk=aws` | |
| Admin signed download works once per document | |

## App path

- Disk selection: `config/commerce.php` → `commerce.kyc_disk`.
- PHPUnit: `SellerKycS3DiskTest` (fake `aws` disk).
- Env preflight: `php artisan kyc:staging-preflight` (optional `--live` with `COMMERCE_KYC_LIVE_S3_VALIDATE=1`).

See `docs/testing/KYC_STAGING_VALIDATION.md` and `docs/testing/KYC_PRODUCTION_DISK.md`.