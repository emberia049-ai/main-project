# Implementation progress: seller visibility ownership

Date: 25 October 2026. No production deployment is claimed.

Follow-up: [02_SELLER_PRODUCT_UPDATE_AUTHORIZATION.md](02_SELLER_PRODUCT_UPDATE_AUTHORIZATION.md) records the subsequent main seller update fix and expanded test results. This document preserves the first increment's baseline and evidence.

## Documentation and verification baseline

The parent folder `G:\.web-projects\naveed-bhi` contains the product kernel, BRD versions through v0.20, decision records, Planning Pack v0.1 and Implementation Comparison v0.1. Repository `docs/audit` contains the newer 24 October source audit, requirement matrix, source manifest and M0-M7 roadmap. BRD v0.20 is the audit's baseline; the Planning Pack remains a draft, and unresolved commercial/provider decisions are not engineering assumptions.

Read for this increment: the comparison backlog, planning release plan, audit report and findings, PHPUnit configuration and bootstrap, and relevant controller/model/helper/middleware code. This is not a claim to have reread every historical document or every source file.

A current SHA-256 comparison against `docs/audit/02_SOURCE_MANIFEST.csv` checked 31 source paths referenced by the findings: 30 are unchanged; only the seller product controller differs after this patch. Unchanged bytes support retaining prior static findings as pending; they do not establish runtime behavior or release readiness. Direct current inspection also reconfirmed invoice PDF streaming before its ownership branch, and seller product update invoking mutation services without an ownership check in that method.

There is no Git metadata in this checkout. Controller identity before this increment: `13518b0053309be0643558f5ec03faebc4a5a769993e2fa24f795235762a487c`.

## Implemented: AUD-02 / IMP-01, visibility subset

Both `Seller\ProductController::updatePublished` and `updateFeatured` now resolve their target through a shared ownership query. The principal comes from the authenticated request, not payload seller/user IDs. Guests and non-seller principals are rejected with 403 before product queries. The lookup constrains `products.user_id` to that principal before finding the requested ID. Foreign and missing products produce model-not-found, normally rendered as 404 by Laravel. Neither action reaches mutation or cache clearing after denial.

Owner responses and existing subscription checks remain in place. The separate admin controller and routes are unchanged. Product edit/update/delete/import paths and other AUD-02 findings are not fixed by this patch. Input validation and subscription entitlement coverage remain separate follow-up work.

## Reproducible component tests

Run from the repository root:

```powershell
php -d xdebug.mode=off -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect tests/Isolated/run.php --configuration phpunit.isolated.xml
```

The runner requires disabled network functions and URL fopen, then suppresses the MyFatoorah executable Composer self-updater before PHPUnit loads Composer. Ordinary vendor class autoloading is retained. It fails closed if the updater mapping changes. The suite creates an unbootstrapped Laravel container, one explicit SQLite `:memory:` connection, synthetic products and an empty addon fixture. It loads no application environment file, full application kernel, application service providers, production DB configuration or payment credentials. Cache is in-memory; console clearing commands use a recording fake. This is a focused harness, not complete application/OS network isolation.

The initial ordinary PHPUnit run exposed an unexpected Composer updater HTTPS attempt that failed certificate verification. The updater touches its library file's modification time before requesting the update. This prompted the guarded runner; the guarded pre-fix run repeated the same eight expected authorization failures without that updater warning. No real payment API operation was invoked.

Coverage uses the actual controller and Eloquent queries/writes. It checks both sellers' own enable/disable operations, unchanged unrelated columns/products, foreign IDs plus forged seller fields, missing IDs, guest/customer/admin rejection before queries, no denied cache commands, and the explicit in-memory/unbootstrapped harness. Console and application middleware behavior are not represented as real HTTP integration evidence.

Pre-fix guarded execution: 13 tests, 33 assertions, 8 expected failures. The first post-fix execution passed 13 tests and 57 assertions. Final strengthened execution: **13 tests, 86 assertions, all passed**, exit 0, PHP 8.2.26 / PHPUnit 10.5.53. Runtime was 0.128 seconds. On this Windows machine the restricted token caused PHP `is_readable` to return false even for existing test files; execution used the approved unrestricted runner with the same network-disabled flags.

Controller SHA-256 after the patch: `d14ee313b6b9c20dc2e8599e5a25e96c9b31a4e651a24d259b461734d663bd71`.

## Pending work and dependencies

| Roadmap | Current status | Next work / boundary |
|---|---|---|
| M0 isolated baseline | Partial | This component harness exists. Disposable InnoDB, full application fixtures, provider/storage adapters and HTTP journeys still need implementation. SQLite tests do not establish lock or race safety. |
| M1 / IMP-01 access control | Partial | Finish seller edit/update/request policy, invoice/receipt authorization before render, buyer address/history/refund/support scopes, privileged entry points and wallet principal binding. Preserve legitimate staff permissions. |
| M2 exact contracts | Pending | Resolve documented merchant/invoice/rounding/funding decisions; implement immutable accepted terms and exact allocations with independent numerical oracles. |
| M3 checkout/payment/stock | Pending | All-group validation, authoritative payment evidence, durable attempts, reservation/commit/release and recovery. Requires approved provider/source contracts and synchronized independent InnoDB proof. |
| M4 refunds/earnings | Pending | Idempotent entitlement and refund allowance/funding/reconciliation; do not rewrite historical balances. |
| M5 frontend/catalog | Pending | Reviewed catalog facts, actual build entry, one usable screen, accessibility and truthful metadata; retain existing Blade contracts. |
| M6 partner/RFQ/identity | Pending, decision-gated | Owned capability grants and quote conversion; separately approve identity/financial graph expansion. |
| M7 release evidence | Pending | Full application, HTTP, browser, InnoDB contention, provider sandbox, dependency compatibility, restore and operational evidence. |

These statuses combine current source identity checks with the existing roadmap; only the visibility subset has new dynamic component proof. The old audit remains an historical baseline and has not been rewritten to imply full remediation.
