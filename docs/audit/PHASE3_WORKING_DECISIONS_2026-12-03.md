# Phase 3 working decisions

**Date:** 3 Dec 2026 (Asia/Karachi)  
**Authority:** User delegated bounded business and technical choices to project-document analysis and expert judgment in this conversation. These are implementation working policies, not named-company, legal, provider, or operational approvals.

## COD payment confirmation

- Mark an order paid manually only for `cash_on_delivery` after the assigned courier has a recorded collection whose amount exactly matches the order total.
- Store the confirming staff actor and collection reference in payment-intent history when an intent exists. Update the order, order details, and combined order in a retry-safe transaction. A combined order becomes paid only after every child is paid.
- Online payment status is changed only by the authenticated, correlated gateway-confirmation flow. Manual transfer remains disabled until its evidence/approval flow is enabled.
- Grant `update_order_payment_status` to `finance_manager`. Grant `assign_delivery_boy_for_orders` and `update_order_delivery_status` to `order_operations_manager`. Do not assign individual staff accounts from repository seed code. The application super-admin override remains as currently configured; actual staff assignment must be made through the staff role editor after identity/role ownership is verified.
- Courier assignment is allowed only for active `delivery_boy` accounts while an order is pending, confirmed or picked up. A changed assignment appends history within the locked order transaction; replaying the same assignment is a no-op. Admin/staff delivery-status updates require the operations permission and a valid `DeliveryStatus` transition; couriers remain limited to their assigned orders.

**Rationale:** Q-021 requires COD collection/remittance, payment confirmation, seller earning and courier payout to remain distinct. Q-026 requires least privilege for sensitive financial and fulfillment actions. Existing `CourierCodCollection` records provide an exact, idempotent collection record; admin order screens already use the `update_order_payment_status`, `assign_delivery_boy_for_orders`, and `update_order_delivery_status` grant names.

## Order-history deletion

- Routine admin order deletion is disabled. Preserve order, line, commission and financial history. Use the existing cancellation/refund workflows for operational remedies; any future archival or legally required erasure needs a separate retention policy and recovery design.

**Rationale:** BRD v0.20 and Q-028 require preserving existing order history and incremental compatibility. The legacy delete path silently swallowed stock-restoration failures and removed financial lineage.

## POS monetary arithmetic

- Use integer minor units for POS line gross, stored line discount, tax accumulation, order discount, subtotal and grand-total arithmetic. Convert to the existing decimal database/display boundary only after the integer total is established.
- Round percentage discounts to the nearest minor unit using half-up rounding at the line or order boundary. Accumulate all tax components at sub-minor precision and round the combined line tax once, preserving the existing combined-tax rounding point.
- Preserve the existing catalog price and tax values as inputs. This decision does not invent tax rates, shipping, provider fees, commission, beneficiary allocation or merchant settlement rules.

**Rationale:** BGH-BR-012 and BGH-BR-062 require centrally calculated and reconcilable amounts. Integer minor units remove binary-float drift from POS aggregation while retaining the current catalog/tax authority and line-level tax rounding behavior. Routed and whole-order conservation still require verification.

## Verification limits

These policies do not assert a live courier record, named staff assignment, provider approval, or production readiness. Isolated tests can verify local state and permissions; MySQL/InnoDB, routed user-role assignments, full migration replay and operations remain separate verification gates.
