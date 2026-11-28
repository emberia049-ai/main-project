# KYC private disk — production (deferred)

**Status:** Documented future work (Phase 7 backlog item #2). Local/dev uses the `seller_kyc` private disk; production should flip env only after bucket policy review.

## Steps

1. Provision a private S3 bucket (or compatible object store) with no public ACL.
2. Set `KYC_FILESYSTEM_DISK=aws` (or the disk name mapped in `config/filesystems.php`).
3. Confirm `SellerKycDocumentStorage` writes to the configured disk and admin download uses signed URLs (`admin.seller_kyc.download`).
4. Run `SellerKycTest` against a staging database with a test upload.

No application code change is required for the env flip alone; hardening (CDN block, lifecycle rules) is infrastructure-owned.