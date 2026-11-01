# Refund provider activation wiring

Date: 26 October 2026

Status: **code boundary implemented and locally verified; production activation remains blocked by external gates.**

## Readiness decision

The refund ledger, immutable allocation policy, independent authorities, funding evidence and provider adapter were sufficient to begin the provider-ingestion increment. They were not sufficient to enable real refunds. No production environment, database, credentials or provider account was accessed, and no real Safepay request was sent.

Safepay's current public Raast delivery contract signs the exact `timestamp.raw_body` bytes with HMAC-SHA256, uses a base64 webhook secret, requires event/header identity agreement and documents at-least-once, potentially out-of-order delivery. The older card/PHP material exposes a different webhook surface. This implementation therefore supports only an explicitly selected `raast_v1` webhook contract and leaves all subject-field paths unset until merchant-specific sandbox payloads are certified.

Official references:

- https://github.com/getsafepay/raast-docs/blob/main/guides/webhooks-delivery.mdx
- https://github.com/getsafepay/raast-docs/blob/main/use-cases/rtp_now.mdx
- https://github.com/getsafepay/sfpy-php

## Implemented

- `POST /webhooks/safepay/raast` accepts JSON only and authenticates the exact raw bytes before parsing.
- Required event, type, aggregator, signature and RFC3339 timestamp headers are checked; the HMAC comparison is constant-time, the signing secret is base64-decoded, and a bounded clock tolerance is enforced.
- The current and immediately previous signing secrets can overlap during a controlled rotation.
- Header/body event identity must match. Invalid signatures, stale timestamps, wrong aggregators and conflicting duplicate IDs write nothing.
- Authenticated events are durably and idempotently stored by provider event ID. Raw payloads are encrypted at rest and separately hash-checked before processing.
- The endpoint acknowledges after durable storage. A scheduled command processes stored events out of band only when webhook ingestion is explicitly enabled; out-of-order dependencies retry with bounded exponential backoff and retain their last error for operations.
- Capture production requires an immutable server-created `combined_order -> provider payment` binding. A signed provider body cannot choose an order or amount.
- Delivery evidence accepts only configured internal source identifiers and a saved order already in `delivered` state. There is no public delivery-evidence route.
- Entitlements are issued only after both the exact bound capture and trusted delivery evidence exist.
- Refund completion/failure webhooks must match the provider account and original durable refund operation.
- Provider submission requires approved eligibility, funding and execution decisions from three independent actors plus exact seller funding evidence.
- Provider network calls occur outside database locks. Submission uses the operation ID as a stable idempotency key; retries reuse the durable original attempt. Reconciliation can only inspect and finalize that original provider operation.
- New provider tables use InnoDB and preserve webhook, binding, capture and delivery evidence history; rollback is intentionally fail-closed.

## Configuration remains fail-closed

The following values must come from approved secret/configuration management, not source control:

- `REFUND_SAFEPAY_ENABLED`
- `REFUND_SAFEPAY_PRODUCTION_APPROVED`
- `REFUND_SAFEPAY_BASE_URL`
- `REFUND_SAFEPAY_SECRET`
- `REFUND_SAFEPAY_ACCOUNT_REFERENCE`
- `REFUND_SAFEPAY_SUBMIT_PATH`
- `REFUND_SAFEPAY_RECONCILE_PATH`
- `REFUND_SAFEPAY_WEBHOOK_ENABLED`
- `REFUND_SAFEPAY_WEBHOOK_CONTRACT=raast_v1`
- `REFUND_SAFEPAY_AGGREGATOR_ID`
- `REFUND_SAFEPAY_WEBHOOK_SECRET`
- optional `REFUND_SAFEPAY_PREVIOUS_WEBHOOK_SECRET` during rotation only
- merchant-certified payment/refund subject paths
- `REFUND_TRUSTED_DELIVERY_SOURCES`

Both provider execution and webhook ingestion remain disabled by default.

## Verification

- Complete isolated suite: **356 tests, 1602 assertions, PASS**. Network functions were disabled and all financial fixtures were synthetic SQLite rows.
- Focused refund policy/provider suite: **9 tests, 56 assertions, PASS**.
- Disposable MySQL 9.1 proof: **PASS**, all 16 fixture tables were InnoDB.
- The new synchronized two-process payment-binding replay converged on one row/ID while both independent connections waited on the same InnoDB barrier.
- The existing refund/chargeback overlap, lifecycle and concurrent entitlement-allocation cases continued to pass.
- Disposable database/user, server and data directory cleanup all completed.

Receipts:

- `docs/implementation/proof/12_refund_activation_regression_receipt.json`
- `docs/implementation/proof/08_innodb_refund_allowance_receipt.json`

## External gates still required

Production activation is not approved until all of these have evidence:

1. Safepay merchant/aggregator onboarding and written confirmation of the exact refund, reconciliation and webhook contracts for the enabled payment rail.
2. Issued sandbox credentials and certified payload samples used to set the currently blank subject paths.
3. Real sandbox certification covering duplicate delivery, stale/bad signatures, partial refund, provider timeout, unknown outcome and exact-operation reconciliation.
4. The checkout payment-attempt writer calling `bindPayment`, and each approved carrier/internal delivery transition calling `recordDelivery`, with deployment-specific tests.
5. Reviewed production migration, backup/restore and rollback runbook. This migration was not run on production.
6. Jurisdiction-specific legal approval for the published customer policy and operational refund windows.
7. Monitoring/alerting for inbox processing errors and an operator-owned reconciliation queue.

Until those gates pass, keep all activation flags false and do not backfill historical orders automatically.
