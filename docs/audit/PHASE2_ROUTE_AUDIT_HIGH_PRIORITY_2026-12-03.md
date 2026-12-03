# Phase 2 Route Matrix Audit — High-Priority Domains

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Method:** Read-only source/doc analysis of `PHASE2_ROUTE_ACTOR_VERB_MATRIX_2026-12-02.csv` (1,268 rows). No code changes, no DB access, no production mutation.

## Scope

High-priority domains per AGENTS.md Phase 2 priorities: **wallet, payout, refund, kyc/upload, payment, orders** — 299 routes total.

## Highest-risk findings: WRITE_NO_VISIBLE_AUTH_SIGNAL (73 routes)

These routes have state-changing verbs with **no explicit permission middleware** and only generic `web`/`api` middleware (Authenticate, IsCustomer, IsUser, AppLanguage) or no middleware at all.

### By domain

| Domain | Count | Example routes |
|--------|-------|----------------|
| payment | ~55 | bkash, flutterwave, iyzico, khalti, nagad, paypal, paytm, phonepe, razorpay, stripe, payhere, paymob, tap, safepay, myfatoorah, mercadopago, rozer callbacks + checkout/payment, customer/checkout |
| kyc/upload | ~15 | refund-request-send, ngenius/wallet_payment_callback |
| orders | ~12 | orders/upload-receipts, customer/orders/{order}/gateway/start, order/re-payment |
| refund | ~6 | customer/orders/{order}/refund, refund-request-send/{id} |
| wallet | ~6 | offline-wallet-recharge approve/reject, payhere/wallet/notify|cancel |
| payout | ~1 | courier/payouts |

### Routes WITH explicit permission middleware (lower risk)

| URI | Permission |
|-----|-----------|
| `offline-customer-package-payment/approved` | `approve_offline_customer_package_payments` |
| `offline-wallet-recharge-requests/{id}/approve` | `approve_offline_wallet_recharges` |
| `offline-wallet-recharge-requests/{id}/reject` | `approve_offline_wallet_recharges` |
| `courier/payouts` | `IsUser` + `EnsureEmailIsVerified` + `IsUnbanned` + `PreventBackHistory` |
| `customer/orders/{order}/refund` | `IsCustomer` + `EnsureEmailIsVerified` + `IsUnbanned` |
| `refund-request-send/{id}` | `IsUser` + `EnsureEmailIsVerified` |

### Routes WITHOUT explicit permission middleware (highest risk — review gaps)

**Payment gateway callbacks (provider callbacks — Phase 4 activation blocked):**
- `api/v2/bkash/api/callback`, `api/v2/flutterwave/payment/callback`, `api/v2/iyzico/callback`, `api/v2/khalti/payment/*`, `api/v2/nagad/verify/*`, `api/v2/paypal/payment/*`, `api/v2/paytm/payment/*`, `api/v2/phonepe/callbackUrl`, `api/v2/razorpay/payment`, `api/v2/stripe/create-checkout-session`, `api/v2/stripe/payment/callback`, `api/v2/webhooks/payment/gateway`, `api/v2/payfast/return`
- `iyzico/payment/callback/*`, `mercadopago/payment/*`, `myfatoorah/webhook`, `ngenius/*_callback` (5 routes), `paymob/callback`, `rozer/payment/pay-success`, `stripe/create-checkout-session`, `stripe/payment/callback`, `tap/callback`, `webhooks/safepay/raast`
- `payhere/checkout/{cancel,notify,return}`, `payhere/customer_package_payment/{cancel,notify,return}`, `payhere/order-re-payment/{cancel,notify,return}`, `payhere/seller_package_payment/{cancel,notify,return}`, `payhere/wallet/{cancel,notify,return}`

**Checkout/order mutation routes:**
- `checkout/apply-club-point`, `checkout/apply-coupon-code`, `checkout/checkout/update-checked-status`, `checkout/delivery-info`, `checkout/finalize_order_checkout`, `checkout/get-pick-up-points`, `checkout/payment`, `checkout/payment-select`, `checkout/remove-club-point`, `checkout/remove-coupon-code`
- `customer/checkout`, `customer/orders/{order}/payment`, `customer/orders/{order}/payment/status`, `order/re-payment`

**Refund/wallet routes:**
- `customer/orders/{order}/refund`, `refund-request-send/{id}`
- `offline-wallet-recharge-requests/{id}/approve|reject` (has permission middleware — see above)
- `payhere/wallet/cancel|notify`

**Legacy upload route (already blocked):**
- `orders/upload-receipts` — already in `BlockUnapprovedPaymentRoutes`, returns 503 while manual payment disabled

## Review status

| Status | Count |
|--------|-------|
| NOT_REVIEWED | 72 |
| FOCUSED_SOURCE_REVIEW | 1 (`orders/upload-receipts`, already blocked) |

## Evidence linkage

All 73 routes carry requirement IDs: BGH-BR-015, BGH-BR-016, BGH-BR-021, BGH-BR-023, BGH-BR-038, BGH-BR-044, BGH-BR-047, BGH-BR-048, BGH-BR-052, BGH-BR-053, BGH-BR-054, BGH-BR-058, BGH-BR-060, BGH-BR-061, BGH-BR-062, BGH-BR-063, BGH-BR-064, BGH-BR-067.

## Next actions

1. **Do not add middleware to these routes without an accepted requirement ID** — adding authorization changes business behavior and requires requirement linkage.
2. Payment gateway callback routes are **fail-closed / activation-blocked** per existing Phase 2 decision (Phase 4 defers provider activation).
3. Routes with existing permission middleware (`approve_offline_wallet_recharges`, etc.) have focused source review but **authenticated HTTP route tests remain NOT RUN** — these require a disposable MySQL test DB (Slice 3).
4. Full CSV audit saved to `docs/audit/PHASE2_HIGH_RISK_ROUTE_AUDIT_2026-12-03.csv`.

## Operational restrictions honored

- No production database accessed or modified
- No named live staff roles assigned (owner decision only)
- No provider/account, storage, hosting, or deployment changes
- No business behavior changes beyond linked accepted requirements