# Support content, private files and case progress

Date: 25 October 2026. Scope: safe support rich-text rendering, a private pipeline for new support evidence, and named owners/next-update/manual escalation. Refund-policy decisions remain deferred. No production data, migration, deployment, real mail or provider operation was used.

## Implemented behavior

### Rich text

`SupportRichText` uses the already installed/locked HTMLPurifier v4.18.0. Only paragraphs, line breaks, bold/strong, italic/emphasis, underline, lists and blockquotes are retained. No attributes, links, images, CSS or embeds are allowed, so messages cannot introduce script handlers, tracking pixels or resource URLs. Definition caching is disabled; no network/package installation is needed. If the class is unavailable, rendering falls back to escaped text rather than raw HTML.

New ticket details and replies are sanitized before persistence. The actual customer, seller, staff and support-email templates also sanitize on render, covering historical stored bodies without rewriting them in bulk. Empty content after sanitization is rejected. Original subject/name/reason fields continue to use Blade escaping. Customer timestamp rendering now handles missing historical dates and uses the proper minute format.

### Private new attachments

Support forms use ordinary multipart `support_files[]` inputs instead of the public media picker. Limits are five files per submission, ten MB per file, with server-side MIME validation for JPEG, PNG, GIF, WebP, PDF and plain text. SVG, unsupported/oversize uploads and body-supplied filesystem paths are rejected. PHP/web-server multipart limits still need deployment verification.

`SupportAttachments` writes random extensionless keys under the new local `support_private` disk (`storage/app/support-private`), outside the public web root. It creates `SupportAttachment` records bound to the authorized ticket, optional reply and authenticated uploader, with normalized filename, actual MIME/size and SHA256. These records never enter the public `Upload` library. Keys/hashes are hidden from model JSON and omitted from generated links.

File writes and metadata/reply/status updates share a bounded service operation: if a caught database/storage error rolls the transaction back, only the new random file keys are deleted. Already committed evidence is preserved. Tests physically write/read temporary private files and verify cleanup and rollback. A process crash between filesystem and database operations can still leave a private orphan requiring an operational cleanup/retention process; filesystem and database commits are not claimed to be a distributed atomic transaction.

`GET /support-files/{ticket}/{attachment}` uses authentication middleware and a controller guard before private attachment lookup. Customers/sellers require ticket ownership; staff/admin require the existing support-view permission. Attachment IDs must match that ticket. The service rejects invalid keys, canonical path escapes, symlinked files, missing/tampered bytes and public-root disk configuration. Responses force `attachment`, `application/octet-stream`, `private, no-store`, `nosniff` and a sandbox CSP. No request may select a disk/path or invoke a remote storage/provider fetch.

**Legacy compatibility is deliberately changed:** a nonempty `attachments` public-media-ID field now returns 409 for even an owned public upload. Updated web forms use private multipart files; existing API/integrator clients must switch fields. Ticket/reply pages stop resolving historical public file IDs and show a reattachment/privacy-review notice instead. This removes those disclosure links and foreign-file metadata reads from support pages; it does not remove pre-existing public bytes elsewhere.

### Owners, update commitments and manual escalation

`SupportCaseWorkflow` uses the existing staff view **and** reply permissions for mutations. It adds no financial authority or unrestricted role bypass. The first successful staff reply assigns its authenticated author as case owner inside the same ticket transaction; later replies retain that owner. Demo mode blocks the new standalone workflow mutation path.

Authorized staff can select another active authorized admin/staff owner, enter an explicit future UTC next-update time and record a required handoff reason. Escalation additionally requires that next-update commitment. No default return window, response SLA, staffing schedule or fabricated completion time is introduced. The new UTC datetime fields avoid database-session timestamp conversion; UTC parsing is tested under a non-UTC PHP application timezone.

Ticket locks serialize the assignment/update and event insertion. History records actor, action, reason and before/after ownership/deadline/escalation state. Even explicitly clearing an old update commitment requires a reason and preserves the previous value in history. Escalation markers are not silently erased by reassignment or ticket status changes. A missing/banned/wrong-role owner is flagged for reassignment.

Customer/seller pages show the accountable owner, committed next update, overdue status and escalation flag. Internal handoff/escalation notes and event history are fetched only in a staff-authorized summary and are not rendered to customers/sellers. The staff detail has the assignment/escalation form and history. The staff list offers `Needs attention`, finding active unassigned, overdue, escalated and missing/banned/wrong-role-owner cases. Permission revocation alone still requires an operational ownership review; it is not completely modeled by that SQL filter.

These changes do not mark a refund paid, release allowance, erase financial obligations, automatically deny a remedy or implement appeal powers. Automatic notification/escalation scheduling and independent appeals remain separate operational/authority work. The implementation is a visible queue and audited manual handling, not an unattended escalation service.

## Schema and main paths

Two additive migrations create three InnoDB-declared tables: `support_attachments`, `support_case_progress`, `support_case_events`. Their rollback refuses automatic evidence/history deletion. They ran only against synthetic SQLite in this increment; real MySQL schema behavior/deployment was not executed or certified.

Main services: `SupportRichText`, `SupportAttachments`, `SupportTicketAccess`, `SupportCaseWorkflow`. New controllers: `SupportAttachmentController` and `SupportCaseWorkflowController`. The existing staff controller/list, customer/seller support forms/details, shared support partials and support-email Blade template are updated. Existing customer/seller reply routes remain; the admin progress action is `POST support_ticket/{ticket}/progress` within the existing admin route group.

Without the new schema, text-only support remains available; private attachment submission and standalone progress mutation fail closed instead of falling back to public storage. There is no schema/data backfill or production activation in this work.

## Executed evidence

**347 tests, 1,546 assertions PASS**, PHP 8.2.26 / PHPUnit 10.5.53, with no reported deprecations. This includes 28 new support privacy/workflow cases and updated legacy media-ID expectations from report 09. Changed/new PHP files passed syntax checks.

- [Captured final command output](proof/10_support_regression_output.txt)
- [Execution summary and source SHA256 receipt](proof/10_support_regression_receipt.json)

```powershell
php -d xdebug.mode=off -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect tests/Isolated/run.php --configuration phpunit.isolated.xml --display-deprecations
```

Executed checks cover ten active-markup/tracking payloads, retained formatting, sanitized persistence, real historical customer/seller/staff/email Blade output, public-link removal, private local byte storage, exact ticket/author association, owner/staff and cross-ticket download routing, attachment response headers, malformed keys/changed bytes, count/MIME/size/body-path rejection, public-root configuration denial, database failure with new-byte cleanup and old-byte preservation, first-owner retention, audited handoff/escalation/deadline clearing, invalid actors/owners/deadlines, workflow-event rollback, UTC interpretation, attention-queue membership, internal-note isolation and demo-mode denial.

The runner uses synthetic in-memory SQLite and temporary local files, suppresses the executable Composer SDK updater and disables network PHP functions. Mail and permission grants are fixtures. Selected real templates render against minimal layouts; this is not browser/full-layout, actual multipart HTTP-server, deployed middleware/role installation, queued-mail or malware-scanning proof. No support InnoDB contention suite was run; no support race-safety claim is inferred from SQLite. Earlier financial/address InnoDB receipts retain their separate scopes.

## Remaining release work

1. **Historical public files:** inventory ticket/reply media IDs and review catalog/shared references, then plan controlled private copying, URL revocation and origin/object/CDN cache handling. Existing public copies and their old URLs were not deleted or made private. General AIZ upload/preview/download paths remain outside this bounded pipeline and require their own audit. Do not call historical support files private merely because ticket links disappeared.
2. **Operations and appeals:** approve and implement independent appeal authority, staffed schedules, automation/notification channels, permission-revocation reassignment and escalation resolution rules. No fixed deadline or new financial override role was assumed.
3. **Files and deployment:** review schema/engines/indexes and private-root serving configuration, PHP/proxy upload limits, TLS/authenticated downloads, capacity quotas, scanning, retention/backups and crash-orphan cleanup. Validate real browser, storage permissions, mail and deployed role/middleware behavior before release.

AUD-15 and M1 remain partial for those material limits. [TODO.md](TODO.md) records the current scope and deferred refund work.
