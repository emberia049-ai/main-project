# Sensitive upload path inventory

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Method:** source and route reference review only. No storage directory, bucket, receipt, KYC document, customer row or credential was opened or enumerated.

## Observed paths

| Data class | Current writer / path | Current reader | Finding / state |
|---|---|---|---|
| Customer wallet deposit receipt | `WalletController::submitDepositRequest` writes to `support_private`; API V2 writer stores under `wallet_deposit_receipts/{actor}/{uuid}` on its configured private disk | `WalletController::depositReceipt` enforces owner or the finance queue permission before download | Current new-request flow is private and owner-gated. The reader intentionally checks `support_private`, then legacy `public` and `local` disks for compatibility. Old records can therefore still resolve from public/local storage; historical objects and counts are **UNVERIFIED**. |
| Legacy wallet receipt | Migration `2026_12_02_100000_add_offline_wallet_request_fields.php` copies `wallets.reciept` into the new request row's `payment_receipt`; it does not copy the object between disks or rewrite the stored path | Same owner/finance-gated endpoint can resolve legacy `public`/`local` paths | Metadata migration is idempotent by source wallet ID, but object confidentiality is not migrated. Requires an authorized storage owner to inventory path prefixes/counts, approve private-copy and cutover, then verify old-origin denial and rollback. |
| Seller KYC | `SellerKycWorkflow::upload` stores under seller ID on `seller_kyc` private disk; rows record `storage_disk` | Signed 30-minute admin download requires view permission, signature, and document lookup. Legacy `seller_kyc/` paths map to `local` for compatibility | New upload path is private. Old `shops.verification_info` fields and legacy `local` objects may still exist; their object locations and direct-origin exposure are **UNVERIFIED**. Do not bulk-copy or revoke without an owner-approved inventory and rollback. |
| Legacy checkout payment receipt | `CheckoutController::uploadReceipts` stored arbitrary posted receipts to `payment_receipts` on `public` disk and attached them to any client-supplied combined order ID, with no ownership check | Legacy Blade output linked stored receipts via public `storage` URLs | Writer is now blocked by `BlockUnapprovedPaymentRoutes` while manual payment is disabled. Both thank-you UIs no longer offer upload. Previously stored objects and references remain **UNVERIFIED** and potentially publicly accessible; no rows/files were inspected. |
| General AIZ uploads | Legacy controllers use `uploads/all` with public/local writers. New KYC/wallet routes no longer depend on AIZ for sensitive documents | General upload and file APIs retain other product/profile/review uses | This is a mixed-purpose path, not a proof that every file there is private or sensitive. Do not change bulk storage policy as part of the KYC/wallet fix. Classify each writer and persisted reference before migration. |

## Safe closure steps that remain

1. Storage/data owner approves a metadata-only inventory query for the named fields/prefixes and records counts, earliest/latest timestamps and disk mapping. Exclude file contents and customer identifiers from this report.
2. Owner approves a staged copy plan with immutable source-to-target mapping, checksum comparison, access logs, retention policy and rollback window.
3. Copy only the approved wallet/KYC objects to private disks. Validate sampled synthetic and authorized records through owner-gated routes; verify unauthorized users receive denial and signed links expire.
4. Switch metadata only after verified copies; preserve original keys and an auditable rollback map.
5. Owner disables public origin/CDN access for the approved sensitive prefixes and verifies direct old URLs deny access, while unaffected public product assets still work.
6. Reconcile missing, duplicate and unreadable object counts; record cutover and recovery evidence. Production execution requires a separately approved owner runbook.

## Local remediation completed in this pass

- Added the legacy `CheckoutController@uploadReceipts` handler to the existing fail-closed payment middleware. The handler returns 503 while no approved manual payment method is enabled.
- Removed the upload controls from the modern and legacy thank-you interfaces and removed their now-dead upload JavaScript.
- Added the legacy handler to `BlockUnapprovedPaymentRoutesTest`; current result is 3 tests / 15 assertions passing.
- This stops new writes through that legacy route. It does not remove or privatize already stored files.
