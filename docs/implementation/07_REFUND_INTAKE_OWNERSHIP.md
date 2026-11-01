# Buyer refund intake ownership and duplicate-request protection

Follow-up: [report 08](08_REFUND_ALLOWANCE_AND_SELLER_REVIEW.md) adds the saved-net monetary ledger, evidence-gated lifecycle and owned seller web/API reviews. Results below are historical; current coverage and outstanding activation dependencies are in report 08 and TODO.md.

Date: 25 October 2026. Implemented and verified directly, as requested by the user. Scope: buyer review intake, owned lists/reasons and duplicate review claims. AUD-09 remains partial: approved refundable allowance, eligibility, funding and payout are separate pending work.

## Findings and resulting behavior

Static inspection found that API `RefundRequestController::send` loaded any supplied order-detail ID and created a new claim on every call. The buyer web routes referred to an absent root `RefundRequestController`; this checkout also lacked buyer refund views and a refund-table migration.

- `app/Services/RefundIntake.php` requires an active authenticated buyer and resolves lines through the parent order's `user_id`. Missing/foreign targets return 404 without hydrating their private line; guests/banned users return 403 before SQL. Malformed IDs are rejected before the target lookup.
- Both API and web submission derive buyer, parent order and seller from authorized records. Only the supplied reason is accepted; body ownership, approval, amount and status fields cannot set claim authority. Reason is required text, at most 5,000 characters; ownership precedes validation.
- Intake takes a parent-order row lock, then rechecks and locks the owned line inside a transaction. An existing matching claim is returned with `created:false`; its reason, approval flags and status are preserved, including rejected/completed records. Conflicting historical ownership returns a generic 409 without hydrating or rewriting that claim. Existing duplicates are not deleted or financially reconciled.
- New claims start with the existing pending flags. The existing `price + tax` review amount is added with decimal strings/BCMath rather than binary floating-point addition. Ambiguous/negative/overprecision/overflowing saved values require review (409). This value is **not** a verified net refundable allowance; no coupon, quantity, funding or chargeback rule is invented.
- Buyer lists and rejection-reason lookups require claim ownership, parent-order ownership and matching line/order/seller references. Orphaned or inconsistent history is excluded from these private reads.
- API submission retains its success/message envelope and additionally returns `refund_request_id` and `created`, allowing a retry to identify the original claim.
- `BuyerRefundRequestController` and three `frontend.user.refunds` Blade templates restore the buyer review form, paginated list and owned reason page. Forms use CSRF, explicit reason labels and escaped text. Existing buyer route names and middleware declarations are retained; path line IDs take precedence over forged body IDs.

The one-claim-per-line behavior matches the existing purchase-history UI, which offers a new request only when no prior request exists. It does not implement reopening, appeal, partial refunds or automatic commercial eligibility. Those rules require the planning decisions below.

## Schema and compatibility

`database/migrations/2026_10_25_130000_create_refund_requests_if_missing.php` creates an InnoDB table only if the addon table is absent, with decimal review amounts and a unique `order_detail_id`. It leaves existing addon schema and records untouched. Its `down()` deliberately refuses an automatic financial-history drop; rollback requires a reviewed procedure.

The migration was executed only against synthetic SQLite and disposable MySQL fixtures. **No production migration or database access occurred.** Existing installations still need an addon-schema/engine audit and a reviewed migration process before release. The concurrency suite also tested an existing-table shape without the unique line key: the service locks prevented duplicate intake by these writers. This does not prove safety against unrelated writers bypassing the service or against non-InnoDB deployed tables.

Only the buyer web route group was redirected to the new controller. Seller/admin web addon routes still reference the missing root controller. The existing seller API approval/rejection paths, payout execution and their access defects are separate pending increments. The buyer screen acknowledges review only and does not promise funding or payment.

## Executed evidence

Full isolated regression suite: **254 tests, 1,076 assertions passed**, PHP 8.2.26 / PHPUnit 10.5.53. This adds 34 refund cases to the prior 220 tests. All changed/new PHP files passed syntax checks.

The refund cases exercise actual services/controllers and equivalent Laravel routes over synthetic SQLite rows: cross-buyer denial before hydration/validation, guest/banned denial before SQL, malformed/missing IDs, forged authority/money, decimal review sums, retries preserving history, reason/money validation, inconsistent history, list/reason isolation, routed path authority and foreign route denial, migration preservation/unique constraint, insert-failure rollback/retry and real Blade output with escaped content and CSRF. Templates render against a minimal layout boundary; this is not browser/full-layout proof. API list query scoping is exercised; the entire resource serialization/application bootstrap is not certified.

```powershell
php -d xdebug.mode=off -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect tests/Isolated/run.php --configuration phpunit.isolated.xml
.\tests\Concurrency\run_address_fixture.ps1 -Suite refund
.\tests\Concurrency\run_address_fixture.ps1 -Suite address
```

The concurrency wrapper initializes a fresh MySQL 9.1.0 data directory under `.runtime/address-innodb-20261025`, binds loopback port 13317, verifies the exact server datadir/port and creates a random restricted fixture user/database. It does not load application `.env` or application database configuration. The historical `address` naming is retained for the common disposable host; refund tables are in a separate randomly named fixture schema. PHP network functions are disabled and the executable Composer SDK updater is suppressed; this is not a claim of an OS-wide egress firewall or full provider-adapter isolation.

[Refund InnoDB receipt](proof/07_innodb_refund_receipt.json): **10 cases PASS**:

| Executed case | Evidence |
|---|---|
| Same line, fresh unique key | Two independent connections simultaneously waiting in InnoDB; one insert, same claim ID, one `created:true`, exact `100.30` review amount. |
| Different lines, same order, unique key | Two confirmed waiters; one claim per line with the correct seller and parent. |
| Independent buyers, unique key | Two confirmed waiters; buyer/order/line/seller identities remain consistent. |
| Same line, legacy table without unique key | Two confirmed waiters; service locking still leaves one claim and one creator. |
| Different lines, legacy table without unique key | Two confirmed waiters; both legitimate lines succeed. |
| Independent buyers, legacy table without unique key | Two confirmed waiters; both legitimate buyers succeed. |
| Foreign line denial | No claim is inserted. |
| Injected insert failure and retry | Transaction closes, no partial claim remains, subsequent valid retry succeeds. |
| Rejected claim replay | Original reason, rejection reason and status remain intact. |
| Inconsistent historical ownership | Generic 409; historical owner remains unchanged. |

The monitor queries `performance_schema.data_locks` and verifies two distinct worker connections in `WAITING` before releasing the deliberate parent-row lock barrier. These are actual concurrent independent PHP processes, not sequential calls or mocked locks.

The shared lock barrier was extracted to `tests/Concurrency/lock_barrier.php`. The existing address suite was rerun after that change: **6 cases PASS**, including its four synchronized contender pairs. [Current address receipt](proof/06_innodb_address_receipt.json).

Both receipt files passed source-SHA256 comparison and cleanup checks. Fixture schemas/users were dropped, disposable servers stopped and the data directory removed. No real provider, mail, storage or payment call was made.

## Remaining work and boundaries

- Resolve/apply approved refund eligibility/window and funding decisions (Q-015/016), discount allocation/rounding (Q-017/037), partial quantities and pending/paid/chargeback overlap; then implement exact remaining-allowance reservation with its own independent InnoDB contention proof. Current review-claim uniqueness is not monetary allowance reservation.
- Repair and authorize seller/admin refund views, approval/rejection and funding/payout transitions in separately bounded increments. Do not restore unsafe payout methods merely to fill the missing controller.
- Verify application middleware, addon enablement, real schema engines/indexes, end-to-end browser flows, client retry handling and provider sandbox behavior before release. Direct buyer intake still accepts review requests independently of the purchase-history UI's eligibility hints; no automatic approval/payment follows.
- No production deployment, production DB access/migration, real charge/refund, or historical balance rewrite was performed. M0/M1 and AUD-09 remain partial.

Next bounded account-ownership increment: support ticket reads and replies. Financial refund allowance remains explicitly pending in [TODO.md](TODO.md).
