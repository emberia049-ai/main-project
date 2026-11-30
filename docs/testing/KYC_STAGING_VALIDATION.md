# KYC S3 — staging validation runbook

**Goal:** Prove production-like `KYC_FILESYSTEM_DISK=aws` before flipping production env.

## Preconditions

- Staging `.env`: `KYC_FILESYSTEM_DISK=aws` and valid `AWS_*` keys for a **private** bucket.
- Migrations applied (`seller_kyc_documents.storage_disk` present).
- App can reach S3 from staging network (no blocked egress).

## Repo validation (CI / local, no live S3)

PHPUnit `KycStagingReadinessTest` asserts runbooks, `aws` disk config, preflight script presence, and script content for required `AWS_*` keys when `KYC_FILESYSTEM_DISK=aws`. Live upload and bucket policy remain **ops-only** (checklist below).

## Local preflight (env only)

```powershell
powershell -File scripts/kyc-staging-preflight.ps1
```

Or from the app root:

```bash
php artisan kyc:staging-preflight
```

Exits 0 when `KYC_FILESYSTEM_DISK=aws` (mapped to `commerce.kyc_disk`) and required `AWS_*` variables are set; otherwise documents missing keys (no upload).

## Live S3 probe (staging ops gate)

Set `COMMERCE_KYC_LIVE_S3_VALIDATE=1` on the **staging shell only** (never CI), then:

```bash
php artisan kyc:staging-preflight --live
```

Writes, reads, and deletes a tiny object under `seller-kyc/preflight/` on the `aws` disk. See `docs/testing/KYC_CDN_HARDENING.md` for CDN and public-read hardening.

## Checklist

| Step | Action | Pass criteria |
|------|--------|----------------|
| 1 | Run PHPUnit on staging CI or shell: `SellerKycTest`, `SellerKycS3DiskTest` (fake `aws` disk), `KycStagingReadinessTest` | 0 failures |
| 2 | Seller uploads PDF on staging UI | Row `storage_disk=aws`; object in bucket |
| 3 | Admin opens KYC list + signed download URL | 200 stream; no public URL leak |
| 4 | Verify bucket policy | Deny `s3:GetObject` for `Principal:*`; app role allowed |
| 5 | CDN / public read | No KYC prefix on public CDN origin |

## Staging sign-off (ops — live S3)

Complete after checklist steps 2–4 on **staging** (not CI). Record date and operator in your deployment ticket.

| Gate | Owner | Pass (Y/N) |
|------|-------|------------|
| Preflight script exit 0 on staging shell (`scripts/kyc-staging-preflight.ps1`; exit 2 = missing `AWS_*`) | Ops | |
| Seller upload + admin download on `aws` disk | Ops | |
| Bucket policy denies public `GetObject` | Security | |

Repository tests (`KycStagingReadinessTest`, `SellerKycS3DiskTest`) do **not** replace this sign-off.

## Production flip

After checklist green, set production `KYC_FILESYSTEM_DISK=aws`. Monitor upload errors and download 404s for 24h.

**Local/CI:** `Storage::fake('aws')` in `SellerKycS3DiskTest` — does not replace this staging pass.

See also `docs/testing/KYC_PRODUCTION_DISK.md`.

**Phase 19:** Live S3 staging validation remains an **ops gate** (system-map row 16). No new automated upload test in this slice.

**Phase 20:** Unchanged — ops sign-off table still authoritative; PHPUnit covers disk config and preflight only.

**Phase 21:** Still **ops-only** — no CI live upload; commission Inertia gained minimum withdraw field only.

**Phase 25 (Run 3):** `KycStagingPreflight` service + `kyc:staging-preflight` artisan command; optional `--live` probe behind `COMMERCE_KYC_LIVE_S3_VALIDATE`; PHPUnit `KycStagingPreflightTest`; CDN checklist in `KYC_CDN_HARDENING.md`. Live staging sign-off remains ops — not automated in CI.