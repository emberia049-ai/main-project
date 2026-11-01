# Support ticket ownership and atomic replies

Follow-up: [report 10](10_SUPPORT_CONTENT_FILES_AND_ESCALATION.md) sanitizes content, replaces new support media-ID attachments with private multipart files and adds audited owner/deadline/escalation handling. Results and compatibility below are historical; old public attachment IDs are now rejected for new submissions.

Date: 25 October 2026. The user deferred unresolved refund-policy decisions and requested the next implementation step. This increment covers support ticket owner reads/replies and existing staff permissions. Refund policy, financial activation and provider work remain deferred; no new refund role decision was inferred from the earlier answer `3`.

## Findings

Static inspection found both customer and seller `show()` methods globally loaded decrypted ticket IDs, marked them viewed and loaded private reply history without checking the owner. Both self-service reply methods trusted body `user_id` and `ticket_id`, updated ticket state and then saved the reply separately. The staff controller applied `view_all_support_tickets` middleware only to the list; the reply permission was present in Blade but missing from server action guards. Seller creation also read the latest global ticket just to produce a code.

## Implemented

- `SupportTicketAccess` requires an active authenticated customer on customer paths and seller on seller paths. Lists and creation derive ownership from that same request principal. The root controller's historical `seller_store` method remains the customer reply endpoint; its name is not an authorization rule.
- Detail paths authorize the role before decryption, reject malformed ciphertext and invalid decrypted IDs, and select the ticket through `user_id` before private row hydration. Viewed-state changes and reply loading occur under the authorized ticket's transaction/row lock. A foreign/missing ticket returns 404 without rendering its history or changing viewed flags.
- Self-service replies scope the ticket before reason/body validation, attachment lookup or writes. The reply author is always authenticated; body `user_id` cannot impersonate another buyer, seller or staff member. Hidden author fields were removed from customer/seller forms.
- Reply insertion, ticket status and opposite-party unread flags share one transaction and ticket lock. Customer/seller replies retain the existing `pending` behavior. Staff reply status is allowlisted to the existing UI values `pending`, `open`, `solved`. Failure in either save rolls back both records.
- Staff list/detail actions require an active `admin`/`staff` principal with the existing `view_all_support_tickets` permission. Reply additionally requires `reply_to_support_tickets`. Both middleware declarations and service guards protect the server paths; direct controller calls cannot rely on hiding a form. A role name alone is insufficient, and customer/seller principals do not acquire staff access by asserting a permission or body role.
- New tickets require a subject of at most 255 characters and details of at most 20,000; replies require text of at most 20,000 characters. Attachments accept the existing comma-separated positive-ID format, at most 20 entries/2,000 characters, and every selected active upload must belong to the actor, including staff. Missing/foreign/deleted uploads are rejected before ticket/reply writes. Empty attachment values remain supported.
- Creation generates a timestamp/random numeric reference instead of reading another user's latest ticket. This avoids the global private read; it is not a new uniqueness guarantee or an authorization token. Ticket IDs and ownership remain authoritative.
- Existing mail helpers run only after committed writes. No mail/provider integration was exercised or changed; test subclasses count intended notifications and assert staff reply notifications occur outside the transaction.

## Changed paths

- `app/Services/SupportTicketAccess.php`
- `app/Http/Controllers/SupportTicketController.php`
- `app/Http/Controllers/Seller/SupportTicketController.php`
- `resources/views/frontend/user/support_ticket/show.blade.php`
- `resources/views/seller/support_ticket/show.blade.php`
- `tests/Isolated/SupportTicketAuthorizationTest.php`

Existing route names and customer/seller layouts are retained. No schema migration, new dependency, production database access, deployment or real mail/provider call occurred.

## Executed verification

Full isolated regression suite: **319 tests, 1,393 assertions passed**, PHP 8.2.26 / PHPUnit 10.5.53. This adds **27 support cases** to report 08's historical 292-test baseline. All four changed/new PHP source/test files passed syntax checks.

```powershell
php -d xdebug.mode=off -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect tests/Isolated/run.php --configuration phpunit.isolated.xml
```

The tests use actual controllers, shared service, encryption, Eloquent and SQLite transactions over synthetic rows. Views are recording boundaries; outgoing mail helpers are replaced with test counters. Staff grants are explicit test-principal fixtures, not a deployed Spatie role/permission installation. One equivalent Laravel customer detail route exercises both allowed and denied ownership. No application `.env`, kernel or production database is loaded; network functions and the Composer SDK updater are disabled by the existing isolated runner.

| Executed coverage | Result |
|---|---|
| Foreign customer/seller detail and reply | No private ticket/reply hydration, rendering, writes or mail. Ownership precedes validation. |
| Guest, banned and wrong-role self-service actor | Denied before fixture SQL. |
| Valid owner detail | Only the selected owned ticket/replies load; only its client-viewed state changes. |
| Valid owner reply with forged author/status | Authenticated author recorded; self-service cannot choose staff status; other tickets unchanged. |
| Foreign, missing and soft-deleted attachment IDs | No reply/status mutation. |
| Malformed ciphertext, arrays, zero, decimal and missing IDs | No private hydration or state mutation. |
| Staff list/detail/reply role and permission gates | Ungranted roles denied; read-only staff cannot reply; authorized staff can reply and set an allowlisted status. |
| Injected reply-insert and ticket-update failures | All customer/seller/staff reply and ticket-state changes roll back; no notification follows a failed transaction. |
| Lists and creation | Authenticated owner retained; forged body owner ignored; only that owner's list returned. |
| Equivalent routed customer detail request | Owner succeeds; foreign ticket is denied before viewed-state update. |

The initial forced-failure fixture used the staff ticket's unchanged `open` status, which did not force a ticket update in every iteration. The fixture was corrected to request `solved`; the final passing suite therefore executes the intended ticket-update failure path. No skipped failure is reported as passing evidence.

No synchronized InnoDB support contention suite was run. The transaction/lock structure is implemented and rollback-tested in SQLite; no new real concurrent support-race claim is made. The existing financial/address InnoDB receipts remain scoped to their earlier reports.

## Remaining boundaries

- **Rich text:** existing customer, seller and staff views render stored ticket/reply HTML without a demonstrated sanitizer. This increment does not certify stored-XSS safety or rewrite historical content; it remains an explicit next hardening item.
- **Files:** new attachment selection is actor-owned at validation time. Historical references, storage URL privacy, authenticated downloads, uploader behavior and ownership/deletion changes after validation remain unverified. Existing records/links were not mass-rewritten.
- **Operations:** assigned case owners, next-update deadlines, escalation and independent appeals remain unimplemented. They are separate from ticket-object access.
- **Runtime:** full application/browser flows, real middleware/role installation, selected layout rendering, queued-mail delivery, input-limit compatibility and deployed schema remain unverified. No production release claim follows from isolated test counts.

AUD-15 and M1 remain partial for these reasons. Current status and deferred refund decisions are recorded in [TODO.md](TODO.md).
