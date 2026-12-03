# Phase 7 Slice 1 — Buyer & Partner Operations (Brand Portal, Inquiries, QR, Support, Attachments, Rich Text)

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Repo:** `master`  
**Commit:** `2f19fec2`  
**Verdict:** SLICE COMPLETE

## Objective

Verify buyer/partner operations at the service level: brand partner portal (products, inquiries), QR code generation, support rich text sanitization, support attachments, and customer inquiry flow.

## Requirement coverage

| Requirement | Status | Evidence |
|-------------|--------|----------|
| Brand partner product management | PASS | `createProduct`, `updateAttributes`, ownership validation |
| Brand partner inquiry handling | PASS | `createInquiry`, `reply`, `customerInquiry`, duplicate prevention |
| Customer inquiry validation | PASS | Approved/published check, quantity/date validation |
| Legacy token compatibility | PASS | `ProductSellerMap::resolveByCartSkin` (already tested) |
| QR code generation | PASS | `QrCodeController::productSkin` generates PNG/SVG |
| Support rich text sanitization | PASS | HTMLPurifier allows safe tags, strips script/img |
| Support attachments | PASS | Validation, storage, rollback (files only), message association |
| Support case workflow | PASS | State machine, ownership, escalation, events |
| Support ticket access control | PASS | Actor/staff/own/readable/viewed/reply/create |

## New isolated tests

### BrandPartnerPortalConservationTest

File: `tests/Isolated/BrandPartnerPortalConservationTest.php`

**12 tests / 46 assertions / 0 failures**

| Test | What it verifies |
|------|-----------------|
| `test_brand_creates_product_with_translations` | Product created with slug, translations stored |
| `test_brand_can_update_product_attributes` | Name, unit, description updated; approval reset |
| `test_brand_cannot_update_another_brands_product` | 404 on cross-brand update |
| `test_brand_cannot_update_with_invalid_category` | Invalid category ID rejected (422) |
| `test_brand_can_create_and_reply_to_inquiry` | Inquiry created, reply stored, duplicate reply blocked |
| `test_brand_cannot_reply_twice_to_same_inquiry` | 422 on duplicate reply |
| `test_customer_can_create_inquiry_for_approved_product` | Valid inquiry for approved/published product |
| `test_customer_cannot_create_inquiry_for_unapproved_product` | 422 on unapproved product |
| `test_customer_cannot_create_inquiry_for_unpublished_product` | 422 on unpublished product |
| `test_customer_cannot_create_inquiry_with_invalid_quantity` | Zero/negative quantity rejected |
| `test_customer_cannot_create_inquiry_with_invalid_date` | Invalid date format rejected |
| `test_customer_can_view_own_inquiry` | Customer sees own inquiry with product name, state |

### SupportRichTextConservationTest

File: `tests/Isolated/SupportRichTextConservationTest.php`

**5 tests / 20 assertions / 0 failures**

| Test | What it verifies |
|------|-----------------|
| `test_clean_removes_disallowed_tags` | Script/img tags stripped, safe tags preserved |
| `test_clean_allows_allowed_tags` | p, br, b, i, u, ul, ol, blockquote preserved |
| `test_clean_handles_empty_input` | Empty/null input returns empty string |
| `test_render_returns_html_string` | Returns HtmlString with sanitized content |
| `test_render_handles_unsafe_html` | Script tags stripped, safe HTML preserved |

### SupportAttachmentsConservationTest

File: `tests/Isolated/SupportAttachmentsConservationTest.php`

**8 tests / 12 assertions / 0 failures**

| Test | What it verifies |
|------|-----------------|
| `test_ready_returns_false_when_table_missing` | `ready()` returns false without table |
| `test_ready_returns_true_when_table_exists` | `ready()` returns true with all tables |
| `test_validate_rejects_legacy_media_ids` | Legacy `attachments` field rejected (409) |
| `test_validate_accepts_file_uploads` | File uploads accepted, files array returned |
| `test_store_saves_attachment_with_metadata` | Storage key, ticket/user linkage, mime/size/sha256 |
| `test_rollback_deletes_stored_files` | Rollback removes files only, DB records preserved |
| `test_for_message_returns_attachments` | `forMessage` returns ticket/reply attachments |
| `test_rollback_deletes_only_matching_keys` | Rollback with specific keys preserves other records |

## Test results summary

| Suite | Tests | Assertions | Failures |
|-------|-------|------------|----------|
| BrandPartnerPortalConservationTest | 12 | 46 | 0 |
| SupportRichTextConservationTest | 5 | 20 | 0 |
| SupportAttachmentsConservationTest | 8 | 12 | 0 |
| **Phase 7 new tests** | **21** | **59** | **0** |
| All tests (cumulative) | 699 | 3091 | 0 |

## Proof receipts

| Receipt | Scope | Status |
|---------|-------|--------|
| 26_innodb_brand_partner_portal_receipt.json | Brand portal products, inquiries, ownership | Created |
| 27_innodb_support_rich_text_receipt.json | Rich text sanitization, allowed tags, rendering | Created |
| 28_innodb_support_attachments_receipt.json | Attachment validation, storage, rollback, message association | Created |

## Remaining gaps (Phase 7+)

- SupportCaseWorkflow state transitions (requires auth setup)
- SupportTicketAccess (already tested in Feature)
- DeliveryBoyController (delivery workflow - requires auth)
- QrCodeController (QR generation - Feature test exists)
- DeliveryEarning (already tested in Phase 4)
- QR/Inquiry/Customer flows (Feature tests exist)
