# Phase 2 Historical Upload Inventory Remediation Plan

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Method:** Source and route reference review only. No storage directory, bucket, receipt, KYC document, customer row or credential was opened or enumerated.

## Data classes and current state

| Data class | Current writer / path | Current reader | Finding |
|------------|----------------------|----------------|---------|
| Customer wallet deposit receipt | `WalletController::submitDepositRequest` → `support_private`; API V2 → `wallet_deposit_receipts/{actor}/{uuid}` on private disk | `WalletController::depositReceipt` — owner or finance queue permission, checks `support_private` then legacy `public`/`local` | New flow is private and owner-gated. Legacy `public`/`local` paths still resolvable. Object confidentiality **NOT migrated**. |
| Legacy wallet receipt | Migration `2026_12_02_100000_add_offline_wallet_request_fields.php` copies `wallets.reciept` into new request row's `payment_receipt`; does NOT copy object between disks or rewrite stored path | Same owner/finance-gated endpoint resolves legacy `public`/`local` paths | Metadata migration is idempotent by source wallet ID, but object confidentiality is not migrated. |
| Seller KYC | `SellerKycWorkflow::upload` → seller ID on `seller_kyc` private disk; rows record `storage_disk` | Signed 30-minute admin download requires view permission + signature + document lookup | New upload path is private. Old `shops.verification_info` fields and legacy `local` objects may still exist. Locations and direct-origin exposure **UNVERIFIED**. |
| Legacy checkout payment receipt | `CheckoutController::uploadReceipts` → `payment_receipts` on `public` disk, attached to any client-supplied combined order ID, no ownership check | Legacy Blade output linked stored receipts via public `storage` URLs | Writer blocked by `BlockUnapprovedPaymentRoutes` (returns 503). Thank-you upload UIs removed. Previously stored objects and references **UNVERIFIED** and potentially publicly accessible. |
| General AIZ uploads | Legacy controllers use `uploads/all` with public/local writers | General upload and file APIs | Mixed-purpose path. Not a proof that every file is private or sensitive. |

## Safe closure steps (owner actions)

### Step 1: Metadata-only inventory query (storage/data owner approval required)

**Owner action:** Approve a metadata-only inventory query for the named fields/prefixes. Record:
- Counts per disk prefix
- Earliest/latest timestamps
- Disk mapping (public vs local vs support_private vs seller_kyc)

**Constraint:** Exclude file contents and customer identifiers from this report. No object enumeration, no file content access.

**Output:** Inventory manifest with counts and timestamps only.

### Step 2: Staged copy plan (owner approval required)

**Owner action:** Approve a staged copy plan with:
- Immutable source-to-target mapping
- Checksum comparison
- Access logs
- Retention policy
- Rollback window

**Constraint:** Copy only approved wallet/KYC objects to private disks. Do not bulk-copy or revoke without owner-approved inventory and rollback.

### Step 3: Private copy and verification

**Owner action:** Copy approved wallet/KYC objects to private disks. Validate sampled synthetic and authorized records through owner-gated routes. Verify unauthorized users receive denial and signed links expire.

### Step 4: Metadata cutover

**Owner action:** Switch metadata only after verified copies. Preserve original keys and an auditable rollback map.

### Step 5: Public origin/CDN revocation (owner decision)

**Owner action:** Disable public origin/CDN access for approved sensitive prefixes. Verify direct old URLs deny access while unaffected public product assets still work.

**Constraint:** Production execution requires a separately approved owner runbook.

### Step 6: Reconciliation

**Owner action:** Reconcile missing, duplicate and unreadable object counts. Record cutover and recovery evidence.

## Local remediation already completed

- `CheckoutController::uploadReceipts` added to `BlockUnapprovedPaymentRoutes` — returns 503 while no approved manual payment method
- Upload controls removed from modern and legacy thank-you interfaces
- Dead upload JavaScript removed
- `BlockUnapprovedPaymentRoutesTest`: 3 tests / 15 assertions passing
- This stops NEW writes through the legacy route. It does NOT remove or privatize already stored files.

## What remains blocked (owner decision required)

| Item | Blocker | Owner |
|------|---------|-------|
| Metadata-only inventory query | Storage/data owner must approve and execute | Storage/data owner |
| Staged copy plan approval | Storage/data owner must approve | Storage/data owner |
| Private object copy and verification | Storage/data owner must execute | Storage/data owner |
| Public origin/CDN revocation | Storage/data owner must decide and execute | Storage/data owner |
| Historical public receipt path remediation | Owner-approved inventory and rollback needed first | Storage/data owner |

## Constraints honored

- No storage directory, bucket, receipt, KYC document, customer row or credential opened or enumerated
- No bulk copy or revocation of public access without owner-approved inventory and rollback
- No production storage mutation
- No customer data accessed