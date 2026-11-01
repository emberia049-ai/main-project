# Seller product update authorization

Date: 25 October 2026. Scope: seller web product update (`seller.products.update`), AUD-02 / IMP-01. No deployment, production database access or historical data rewrite.

Follow-up: [03_INVOICE_AND_RECEIPT_AUTHORIZATION.md](03_INVOICE_AND_RECEIPT_AUTHORIZATION.md) records the subsequent invoice/receipt increment and current verification results. This document preserves the seller-update increment's evidence.

## Result

An authenticated, non-banned seller can update only their own persisted product. The seller controller now accepts `SellerProductUpdateRequest`, which inherits the existing product rules but authorizes the bound product before validation. Guests, other sellers, buyers, admins using this seller action, and banned sellers fail authorization. The controller independently checks the actual product argument before service calls or SQL, including calls outside automatic request resolution.

The common `ProductRequest` is unchanged, so this change does not impose seller-only authorization on its admin, create, digital-product or API consumers. Those other consumers still require their own audits; retaining their existing behavior does not certify their security.

The update excludes `id`, `user_id`, `seller_id`, `added_by` and `product_id` from product mass assignment. Category and related-product IDs are handled through their existing relationship paths. The server sets the relationship `product_id` from the authorized product. Other field-level permissions and a full input allowlist remain separate follow-up work.

Product, category, stock, tax, frequently-bought and translation writes now share one `DB::transaction`. The success flash, console cache-clearing commands and redirect run after that transaction commits. An injected stock-insert failure rolls back product changes, category changes and the prior stock deletion, with no success message or cache-clear invocation. Transactional rollback requires transactional tables in the deployment; the source snapshot declares InnoDB, but the live storage engine was not inspected. This patch does not claim to solve concurrent stock/order reservations.

## Executed evidence

The isolated suite runs actual Eloquent models, the update controller and its product/stock/tax/frequently-bought services against fresh SQLite `:memory:` tables. Plain-stock fixtures exercise the complete controller update sequence. Cache/session remain in memory; console calls use the existing recording fake. Network functions are disabled, and the dependency updater is suppressed by the guarded entry point.

Before the controller fix, 18 update tests produced eight failures: five unauthorized direct-call cases, primary-identity/ownership tampering, partial persistence after a forced stock failure, and a mismatched product argument. The request class was already present in that reproduction; its own authorization tests passed while the unguarded controller remained vulnerable to direct invocation.

After the fix, the full suite passed **33 tests, 180 assertions**, exit 0, PHP 8.2.26 / PHPUnit 10.5.53. All four changed/new PHP files passed syntax checks. The previous 13 visibility tests remain included.

Covered behavior:

- Both sellers update their own product name, categories, stock, taxes, related products and translation; the other seller's complete fixture snapshot remains unchanged.
- Guests, other sellers, buyers, admins and banned sellers fail before validation, even with invalid payloads.
- Direct controller denials issue no additional SQL and leave all six product/relationship fixture tables unchanged.
- Forged identity/ownership fields do not change the primary key, owner or `added_by`, or redirect relationship writes to another product.
- Required-name validation remains active for the owner.
- A forced SQLite stock-insert failure restores the full pre-update database snapshot and leaves no active transaction.
- Two routing tests use the real Laravel router, implicit model-binding middleware and framework FormRequest provider: an owner succeeds, while another seller with an invalid payload fails authorization before validation. The route is registered as an isolated equivalent; the full application kernel, production route boot and seller/session/CSRF middleware stack are not executed.

Run from the repository root:

```powershell
php -d xdebug.mode=off -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect tests/Isolated/run.php --configuration phpunit.isolated.xml
```

On this machine PHP's Windows restricted token reports existing test files as unreadable. The suite was executed with the approved unrestricted process and the same network-disabled flags, as in the first increment.

## Source identity

| File | SHA-256 |
|---|---|
| Seller product controller before this increment | `d14ee313b6b9c20dc2e8599e5a25e96c9b31a4e651a24d259b461734d663bd71` |
| Seller product controller after this increment | `9ef4c45d31925288688f095f5209f3f071ca05588d0c6705c902ea6b672e4d3d` |
| New seller update request | `738e3c9bf21a538c1054af6319de52454e066ea3a6c1a44db8c336fdee7e8d2f` |
| Unchanged shared ProductRequest | `a12056040846e3eca6276ae3356a108766f5f3e7be2d09bb0c4c3904a362ba43` |

## Remaining work

The next bounded priority is invoice/receipt authorization before private reads and PDF rendering, preserving legitimate buyer, seller and staff access. Seller edit/delete/import/bulk actions, digital/API/auction/wholesale update routes, broader field permissions and complete payload validation remain to be reviewed. Variant-stock and addon workflows, real application middleware/HTTP/browser behavior, deployed schema compatibility and independent MySQL/InnoDB concurrency proofs remain unverified. M0 and M1 are still partial; this is not full AUD-02 completion or release certification.
