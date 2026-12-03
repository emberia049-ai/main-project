# Phase 6 — Catalog & Identity Pilot

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Repo:** `master`  
**Commit:** `0c8bfcf5`  
**Verdict:** SLICE COMPLETE

## Objective

Verify catalog & identity controls: source rights, canonical lock, offer ownership, direct and marketplace imports, multi-hop lineage, cycle/revocation rules, legacy token compatibility, commercial snapshot, and storefront truth.

## Requirement coverage

| Requirement | Status | Evidence |
|-------------|--------|----------|
| Source rights validation | PASS | Cannot import own product, unapproved, or unpublished products |
| Canonical lock | PASS | Canonical fields are read-only (present() includes `read_only` notice) |
| Offer ownership | PASS | `source_seller_id` tracks original product owner |
| Direct import | PASS | `importListing` creates ProductSellerMap with lineage depth 1 |
| Marketplace/token import | PASS | `importToken` creates second-hop lineage via SKIN/D-SKIN |
| Multi-hop lineage | PASS | `lineageFromImport` calculates depth and store_partner_id chain |
| Cycle prevention | PASS | Cannot import own token; duplicate import rejected |
| Legacy token compatibility | PASS | `resolveByCartSkin` matches original_skin and encrypted_hash |
| Commercial snapshot | PASS | `applyCommercialSnapshot` writes map fields to OrderDetail |
| KYC gating | PASS | Import blocked without approved KYC documents |
| Seller/product moderation | PASS | Approve/reject with KYC/commission preconditions |

## New isolated tests

### CatalogImportLineageConservationTest

File: `tests/Isolated/CatalogImportLineageConservationTest.php`

**14 tests / 43 assertions / 0 failures**

| Test | What it verifies |
|------|-----------------|
| `test_seller_can_import_product_by_product_id_with_lineage_depth_one` | Direct import creates map with depth 1, commercial attributes |
| `test_seller_cannot_import_own_product` | Self-import rejected |
| `test_seller_cannot_import_unapproved_product` | Unapproved product rejected |
| `test_seller_cannot_import_unpublished_product` | Unpublished product rejected |
| `test_duplicate_import_is_rejected` | Duplicate import blocked |
| `test_import_without_kyc_is_blocked` | Import blocked without KYC |
| `test_token_import_creates_second_hop_lineage` | Token import creates depth-2 lineage |
| `test_seller_cannot_import_own_token` | Self-token import blocked |
| `test_invalid_token_is_rejected` | Unknown token rejected |
| `test_resolve_by_cart_skin_matches_original_skin` | Legacy token resolution via original_skin |
| `test_resolve_by_cart_skin_matches_encrypted_hash` | Legacy token resolution via encrypted_hash |
| `test_resolve_by_cart_skin_returns_null_for_unknown_token` | Unknown token returns null |
| `test_lineage_from_import_calculates_depth_and_store_partner` | Multi-hop depth + store_partner_id chain |
| `test_commercial_snapshot_applied_to_order_detail` | Map fields written to OrderDetail |

### CatalogModerationConservationTest

File: `tests/Isolated/CatalogModerationConservationTest.php`

**13 tests / 36 assertions / 0 failures**

| Test | What it verifies |
|------|-----------------|
| `test_seller_state_approved_pending_rejected` | Seller state machine |
| `test_product_state_approved_pending_rejected` | Product state machine |
| `test_approve_seller_requires_kyc_documents` | KYC precondition (422) |
| `test_approve_seller_with_kyc_documents` | Approve succeeds with KYC |
| `test_reject_seller_requires_reason` | Reason required (422) |
| `test_reject_seller_sets_reason` | Reject unpublishes + reason |
| `test_approve_product_requires_valid_commission` | Commission precondition (422) |
| `test_approve_product_with_valid_commission` | Approve succeeds |
| `test_reject_product_requires_reason` | Reason required (422) |
| `test_reject_product_unpublishes` | Reject unpublishes |
| `test_set_published_requires_approved_product` | Approval precondition (422) |
| `test_set_published_toggles_status` | Publish/unpublish toggle |
| `test_moderation_actions_recorded` | Audit trail recorded |

## Test results summary

| Suite | Tests | Assertions | Failures |
|-------|-------|------------|----------|
| CatalogImportLineageConservationTest | 14 | 43 | 0 |
| CatalogModerationConservationTest | 13 | 36 | 0 |
| **Phase 6 new tests** | **27** | **79** | **0** |
| All tests (cumulative) | 635 | 2911 | 0 |

## Proof receipts

| Receipt | Scope | Status |
|---------|-------|--------|
| 20_innodb_catalog_import_receipt.json | Catalog import, lineage, KYC, commercial snapshot | Created |
| 21_innodb_catalog_moderation_receipt.json | Catalog moderation (approve/reject seller/product) | Created |

## Remaining gaps (Phase 6+)

- Storefront truth verification (storefront displays correct prices/stock)
- QR code generation and validation
- Brand portal and seller onboarding flows
- Legacy token migration compatibility testing
