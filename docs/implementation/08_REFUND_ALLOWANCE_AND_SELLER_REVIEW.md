# Saved-net refund allowance and seller reviews

Date: 25 October 2026. This increment implements the monetary reservation boundary and lifecycle safeguards, restores seller reviews and leaves unapproved financial policy/provider activation closed. It is not a complete refund-release certification.

## Grounding and missing decisions

Inspected DEC-001C v0.2, the BRD v0.20 decision register, planning-pack BGH-FR-010 and question register Q-015/016/017/037. Seller-funded third-party refunds are the confirmed direction. These documents explicitly leave return windows/exceptions, partial quantity/shipping/tax/discount allocation, staff override/appeal authority, funding routes and recovery details open. A clarification requesting the approved policy was sent to the user during this increment; no policy values were inferred from elapsed time or from the instruction to implement.

The existing checkout writes gross line totals and order-level coupon discounts; it does not supply an approved immutable net refundable allocation or trustworthy payment evidence suitable for this boundary. Consequently, `price + tax`, the body's amount, a mutable product flag or `payment_status='paid'` cannot mint spendable entitlement. No historical financial backfill is included.

## Implemented behavior

### One monetary allowance across refunds and disputes

`RefundAllowance` uses integer minor-unit strings and BCMath. No binary floating-point calculation or currency conversion is performed. The persisted currency and exponent are explicit; supported exponents are 0 through 4, with no default currency/rounding policy invented. Canonical positive integer amounts are bounded to 18 digits, safely within the chosen database integer range.

The financial limit is a separately verified saved net line entitlement, not the legacy gross review amount. The service locks parent order, line, entitlement and related operations in that order and executes mutations transactionally with bounded deadlock retries. It checks buyer/order/line/seller identity and requires payment, allocation, policy and case-eligibility references plus verification time.

`available = saved net minor units - all consuming refund/dispute operations`

Consuming states are `reserved`, `funding_pending`, `funded`, `submitted`, `outcome_unknown` and `confirmed`. `released` frees capacity; unknown or overconsumed historical ledger states stop new spending for reconciliation. A global operation key is unique; exact replays return the original operation, including its released/terminal state. Reuse with another amount/kind/line is rejected. The internal reservation API supports amount-based partial operations; it does not invent partial quantity or allocation formulas or accept public monetary amounts.

New buyer review cases automatically reserve the remaining allowance **only when a valid saved entitlement exists and its case eligibility is current**. A missing entitlement, expired discretionary eligibility snapshot or fully consumed balance keeps the buyer case open without monetary reservation. This does not reject statutory/warranty rights or silently approve a payout. Existing claim replays do not import old history into the new ledger. Untracked historical claims block new monetary spending until separately reconciled.

Verified external chargeback operations share this allowance and may be accounted for after a discretionary window expires; unreconciled history or overlap requiring more than the available amount returns an actionable conflict. The future dispute ingestion adapter must preserve the real external event and create a reconciliation exception in that situation, not discard the event. No live ingestion adapter is claimed by this increment.

### Approval, funds and provider outcomes remain separate

The internal state transition boundary records append-only transition events with evidence references. Approval moves a reserved refund to `funding_pending` and requires an accountable owner reference. It does not change a wallet, claim payment completion or promise a platform advance.

Moving to `funded` requires verified funding evidence for the same seller, operation amount and currency. Moving to `submitted` additionally requires a single durable authorized original attempt with the original payment reference, amount/currency, provider account and operation reference. That attempt has a unique provider-account/operation pair. No provider call occurs while database locks are held; this increment contains no outbound transfer implementation.

Timeouts move a submitted operation to `outcome_unknown`, which keeps capacity consumed and cannot be resubmitted as a new transfer. Confirmation requires verified outcome evidence for the same amount/currency, original payment and durable original attempt. Conflicting provider outcomes stay unresolved. A submitted/unknown operation can release capacity only against matching definitive failure evidence. Confirmed refunds stay consumed. Externally confirmed chargebacks consume the same allowance without inventing a new platform transfer.

**Trust boundary:** reservation/transition methods are internal domain APIs, not public action-authorized endpoints. Final reviewer authorization, funding verification and provider authentication must run in separately approved adapters before writing trusted evidence or invoking transitions. Evidence references/`verified_at` fields are not themselves proof that a provider was authenticated. No HTTP snapshot/evidence writer, staff approval grant, automatic final approval or payout path was added. Existing historical approval/status flags cannot invoke these transitions.

### Seller review ownership and usable pages

The old seller API loaded a global claim and could write its rejection reason before checking the actor. `SellerRefundReview` now requires an active seller and scopes claim, line, parent order and seller consistently before hydration, validation or mutation. Guests, banned users, customers and admin/staff using seller endpoints are rejected; admin/staff do not receive an unrestricted refund bypass.

Both web and API review writes lock order, line and owned claim. Seller support/disagreement updates only seller review fields; it cannot set admin approval, final denial/payment status or release allowance. Repeated identical decisions preserve the original reason; conflicting or already finalized decisions require review rather than overwriting history.

`SellerRefundRequestController` and two `seller.refunds` Blade templates restore the seller list, owned reason/review page and CSRF-protected response forms. Existing seller route names and middleware declarations remain. Forms explain that seller input is separate from final approval/funding/payment. Buyer web/API progress reports distinguish review-only, reserved, funding pending, funded, submitted, uncertain, confirmed and released states without exposing private provider evidence references.

**Admin web addon routes remain unresolved:** they still reference the missing root controller for admin list/configuration/approval/payout behavior. Filling those routes with unrestricted financial methods would invent the open authority matrix. They are explicitly pending rather than presented as fixed.

## Schema and integration contract

New migration: `database/migrations/2026_10_25_140000_create_refund_allowance_ledger.php` creates six InnoDB tables:

| Table | Purpose |
|---|---|
| `refund_entitlements` | One saved net line allocation with buyer/order/seller, currency/exponent and trusted evidence/policy references. Eloquent updates/deletes are refused; this is not a database-admin immutability guarantee. |
| `refund_operations` | Unique operation key and optional unique buyer claim link, exact amount, kind, state and funding owner. |
| `refund_operation_events` | Reservation and transition history with unique event keys and evidence references. |
| `refund_funding_evidence` | Separately verified same-seller funding associated with the operation. |
| `refund_submission_evidence` | Durable authorized original provider attempt; one attempt per operation. |
| `refund_execution_evidence` | Verified original-operation outcomes for reconciliation. |

The migration was run only in synthetic SQLite and newly initialized disposable MySQL. No production schema, data, balances or payout history was touched. Its rollback refuses automatic destruction of financial history. Existing production schema/engines/indexes must be reviewed before any controlled migration.

There is intentionally **no entitlement producer/backfill or evidence ingestion writer** yet. An approved integration must supply the conserved net amount after approved quantity/discount/tax/shipping allocation, original verified captured-payment association, purchase-time policy/eligibility reference and seller identity. Trusted ingestion must then authenticate funding/provider results and enforce approved final action/appeal roles. Until that exists, real orders without these records remain review-only. The application does not manufacture production financial facts merely to make a new table look populated.

## Executed verification

Full isolated suite: **292 tests, 1,235 assertions passed**, PHP 8.2.26 / PHPUnit 10.5.53. Changed/new PHP files passed syntax checks. The suite exercises actual services/controllers, selected equivalent routes and real buyer/seller Blade templates against minimal fixture layouts. It does not certify the full application shell, deployed middleware, browser behavior or provider sandbox.

New/refined checks include exact high-value and single-minor-unit money, partial conservation, refund/dispute overlap, retries/key conflicts, pending/unknown/confirmed consumption, missing/expired snapshots, fully consumed review-only cases, corrupt identity/evidence, historical claim protection, immutable snapshot model guards, owner/funding gates, cross-seller/currency/amount funding denial, durable attempt matching, unknown-result replay prevention, provider outcome mismatch/conflict, definitive failure release, atomic claim/operation/event rollback, seller API/web private-read/write isolation and escaped CSRF-protected views.

```powershell
php -d xdebug.mode=off -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect tests/Isolated/run.php --configuration phpunit.isolated.xml
.\tests\Concurrency\run_address_fixture.ps1 -Suite refund_allowance
```

[Current InnoDB allowance receipt](proof/08_innodb_refund_allowance_receipt.json): **13 cases PASS**, including **11 synchronized independent-process contender pairs**:

| Scenario | Executed invariant |
|---|---|
| Competing partial refunds | At most one 700-unit operation succeeds against 1,000 units. |
| Refund versus chargeback | Their combined reservations cannot exceed 1,000 units. |
| Exact partial partition | 300 + 700 both succeed and conserve 1,000 units. |
| Idempotent replay | Both workers return one operation ID and only one reservation exists. |
| Different sellers in one order | Each line retains its own allowance/seller partition. |
| Independent buyers | Both legitimate lines succeed independently. |
| Buyer intake versus dispute | The buyer case survives; its reserved remainder and the dispute do not exceed the saved net. |
| Unknown result versus new refund | Timeout preserves capacity; a new over-limit request is denied. |
| Release versus new refund | Either allowed serialization conserves allowance; no double spend. |
| Funding versus new refund | Funded obligations still consume capacity. |
| Confirmation versus new refund | Confirmed money remains consumed. |
| Injected event failure | Claim, reservation and event all roll back. |
| Unreconciled legacy history | Historical claims prevent new spending until reconciliation. |

Before each synchronized release, the MySQL monitor confirmed two distinct independent PHP connections simultaneously `WAITING` in `performance_schema.data_locks` on the deliberate order-row barrier. No sequential-call or mocked-lock claim is substituted for this proof. All nine fixture tables used InnoDB. Entitlement, policy, funding and provider evidence were explicitly synthetic fixtures; no real provider claim is established.

The wrapper required a fresh workspace data directory, loopback port 13317 and exact server datadir identity, then created a random restricted fixture user/database. It did not load application `.env`/DB configuration. Network PHP functions were disabled and the executable Composer SDK updater suppressed. This is not an OS-wide network-firewall claim. Receipt hashes matched current covered files after execution; schema/user removal, server shutdown and data-directory cleanup were verified.

Earlier reports/receipts 06/07 remain historical. Some files hashed there are changed by this increment; receipt 08 is the current source-bound proof for the files it covers. Unrelated address behavior was not modified in this increment; the shared helper only adds the new allowed worker name.

## Still required before real financial activation

1. Supply the approved policy answers requested from the user: windows/exceptions, quantity/discount/tax/shipping treatment and final reviewer/override/appeal authority. No universal return period or staff power was invented.
2. Implement and verify immutable allocation/payment snapshot production and a reviewed historical reconciliation path. Existing `paid` text and gross fields are insufficient; untracked historical cases cannot be ignored.
3. Implement authenticated funding/dispute/provider adapters, durable attempt preparation and reconciliation/exception handling, with actual original-route/beneficiary capability and permitted seller funding/recovery. Provider calls belong outside locked transactions. Test these in the approved provider sandbox before enablement.
4. Restore protected admin review/configuration/appeal/execution screens against the approved authority matrix; connect explicit action authorization to internal transition APIs. No actor may use raw body IDs/amounts or self-asserted evidence as financial authority.
5. Review/apply schema through the approved deployment process, validate real engines/indexes, run full-application/browser flows and verify monitoring/escalation owners. No production migration/deployment or real transfer occurred here.

AUD-09, M0/M1 and refund release remain partial because these business/data/integration dependencies are material. The implemented ledger and tests are concrete safeguards, not a claim that automatic refunds are already active for real orders. See [TODO.md](TODO.md).
