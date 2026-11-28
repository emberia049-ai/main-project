# KYC private disk — production

**Status:** Application path validated with `Storage::fake('aws')` in `SellerKycS3DiskTest` (Phase 11). Production flip remains **ops-owned** (bucket policy, CDN block, lifecycle).

## Steps

1. Provision a private S3 bucket (or compatible object store) with no public ACL.
2. Set `KYC_FILESYSTEM_DISK=aws` (disk name in `config/filesystems.php`; env key `commerce.kyc_disk` via `config/commerce.php`).
3. Confirm upload + admin signed download on staging (`SellerKycTest` + `SellerKycS3DiskTest`).
4. Block public/CDN exposure for the KYC prefix; restrict IAM to app role only.

Infrastructure hardening beyond the env flip is not automated in-app.

**Staging gate:** complete `docs/testing/KYC_STAGING_VALIDATION.md` before production `KYC_FILESYSTEM_DISK=aws`.