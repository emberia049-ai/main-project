# Refund policy and trusted integration boundary

Date: 26 October 2026.

This increment resolves the previously deferred business defaults and implements the safe application boundary around report 08's allowance ledger. It does not enable production refunds, migrate historical balances, call a real provider, or claim legal sign-off.

## Policy v1

Policy reference: `refund-policy-pk-v1-2026-10-26`.

- Defective, damaged, wrong, incomplete, counterfeit or materially not-as-described items use a 14-calendar-day automatic review window from verified delivery.
- Change-of-mind is limited to seven days for unopened, unused standard-stock items. Installed, commissioned, activated, custom-sized/cut and specially procured items are excluded from change-of-mind only.
- Warranty, latent-defect, safety, non-delivery and applicable statutory claims remain reviewable outside the automatic window; a missing entitlement does not close the buyer case.
- Seller-fault refunds include the saved attributable tax and shipping allocation. Consumed outward shipping is not automatically refunded for change-of-mind.
- Original payment route is preferred. COD/direct-bank alternatives require verified beneficiary evidence and separate finance/execution authority.
- Seller suspension, absence or insufficient funds leaves the operation `funding_pending`; it does not manufacture platform funding or silently reject the claim.

This is an application policy baseline, not legal advice. Public activation still requires jurisdiction and merchant-contract review.

## Implemented allocation and quantity rules

`RefundEntitlementIssuer` accepts only an internal verified capture plus verified delivery evidence. It locks the combined order, order and lines, checks saved buyer/order identity, `paid` plus `delivered` state, exact PKR captured total and conserved saved order total, then creates immutable line snapshots and matching entitlements.

All arithmetic uses canonical integer minor-unit strings and BCMath. Order discount is allocated across merchandise value by deterministic largest remainder with line ID tie-breaking. Saved line tax and saved line shipping remain separate components. Each line net is then split across purchased units with deterministic remainder distribution. The snapshot hash covers the component values, quantity, unit allocations, policy, payment, capture and delivery references.

Buyer web/API intake now records a server-validated reason code and requested quantity. A current-policy claim reserves only the sum of its saved unit allocations. Retries return the original claim without changing quantity/reason. Current-policy entitlements without their matching immutable allocation fail closed; earlier separately verified entitlement versions retain their existing whole-line behavior.

## Staff authority

`RefundAuthority` records one immutable decision per authority and operation:

| Authority | Required permission | Constraint |
|---|---|---|
| Eligibility | `review_refund_requests` | Approves/rejects policy and evidence only. |
| Funding | `approve_refund_funding` | Requires approved eligibility and a different actor. |
| Execution | `execute_refund_payments` | Requires approved eligibility/funding and another independent actor. |
| Appeal | `review_refund_appeals` | Cannot reuse an earlier operation actor. |

Admin status alone is not a bypass. Existing admin addon routes are still not connected to this service; their protected work screens remain a separate increment.

## Safepay integration boundary

`SafepayRefundProvider` implements the provider contract with:

- sandbox/production host allowlisting;
- production disabled unless separately approved;
- required merchant account and secret configuration;
- required durable idempotency key on submission;
- exact original-operation reconciliation;
- strict amount, PKR currency and tracker validation;
- bounded connect/request timeouts; and
- response hashes suitable for the existing submission/execution evidence ledger.

The adapter is intentionally disabled by default. Safepay's public refund guide exposes refund semantics, partial refunds and tracker states, but the current public SDK inspected during implementation did not expose a matching refund resource. Therefore submit/reconcile endpoint templates must come from the merchant's approved integration contract; the code refuses to guess them. No credential was read and no HTTP provider request was executed.

## Schema

`2026_10_26_100000_create_refund_policy_and_authority_tables.php` adds:

- requested quantity and reason code to refund requests when missing;
- immutable `refund_allocation_snapshots`; and
- append-only `refund_authorizations` with one decision per authority/operation.

Rollback refuses destructive history removal. The migration ran only in isolated SQLite and disposable MySQL fixtures.

## Verification

- PHP 8.2.26 / PHPUnit 10.5.53: **352 tests, 1,572 assertions PASS**.
- New focused checks: **6 tests, 29 assertions PASS**.
- Disposable MySQL 9.1.0: **14 InnoDB cases PASS**. This includes the original 11 synchronized refund/chargeback contender pairs, rollback/history checks, plus two independent synchronized entitlement issuers converging on the same two snapshots and conserving exactly 21,800 minor units.
- All 12 fixture tables were InnoDB; both issuer workers were simultaneously observed waiting through distinct connections before release.
- Fixture database/user, server and data directory were removed. PHP network functions were disabled for tests.

Evidence:

- [Regression receipt](proof/11_refund_policy_regression_receipt.json)
- [Expanded InnoDB receipt](proof/08_innodb_refund_allowance_receipt.json)

## Remaining external activation work

Code policy, allocation, quantity, authority and adapter boundaries are implemented. Production activation still requires Safepay merchant onboarding/contract endpoint confirmation, sandbox certification with issued credentials, protected admin work screens, real webhook/reconciliation wiring, reviewed production migration and jurisdiction-specific legal approval. Those are external/release gates, not silently simulated by this increment.
