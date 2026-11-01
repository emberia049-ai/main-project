# Invoice and receipt access before rendering

Date: 25 October 2026. Scope: AUD-01 and the invoice/receipt part of IMP-01. No production connection, deployment, migration or financial data rewrite.

Follow-up: [04_PURCHASE_HISTORY_AUTHORIZATION.md](04_PURCHASE_HISTORY_AUTHORIZATION.md) records the subsequent customer purchase-history increment and current test results. This document preserves the invoice/receipt increment's evidence.

## Implemented behavior

| Existing route | Identifier | Allowed document scope |
|---|---|---|
| `invoice/{order_id}` | Combined-order ID | Active buyer who owns the combined order; admin; staff with existing `view_order_details` permission |
| `checkout/order-receipt/download/{order}` | Combined-order ID | Same buyer/admin/authorized-staff rule |
| `seller/invoice/{order_id}` | Individual order ID | Active seller with authorized order lines; only those lines in that order |
| API `v2/invoice/download/{id}` | Individual order ID | Owning buyer, entitled seller, admin or authorized staff; only the requested individual order, with seller lines filtered when accessed as a seller |

All four actions resolve the authenticated principal before their document query. Guests and banned users fail with 403 without queries. Unauthorized object requests use scoped queries and fail without hydrating the target private rows or reaching the renderer (model-not-found normally becomes 404). Payload `user_id`/`seller_id` does not grant access. Missing documents cannot render. The guards also protect direct controller invocation instead of relying only on route middleware.

Staff authorization reuses `view_order_details`, already required by the order-detail controller; a staff label alone does not grant access to other buyers' documents. Seller access uses the existing seller order-list rules: brand partners see their source lines; seller partners see selling or source lines; store and legacy sellers see their selling lines. Unknown seller types receive no broad fallback grant. A seller can still download their own purchases as a buyer through the combined route.

`OrderDocumentAccess` centralizes these scopes. For individual documents it checks that the parent and child agree on buyer identity, then provides a combined-order container with only the authorized child in the `orders` relation. Seller `orderDetails` are also prefiltered. This matches the existing templates' combined-order shape without exposing sibling sellers or unrelated lines. The seller template now iterates the supplied order collection before its detail rows.

## Rendering and compatibility repairs

`InvoicePdfRenderer` uses the already installed Dompdf engine and returns a normal PDF attachment response with `private, no-store` caching. The old web controller's unconditional stream and unreachable authorization branch are removed. The checkout receipt referenced a missing view and an uninstalled Barryvdh facade; it now uses the existing backend invoice template and preserves the `order-receipt.pdf` filename. Individual invoice filenames retain a sanitized saved order code.

Repeated locale/font preparation was removed from the three invoice controllers: neither current template consumes those variables. Existing currency helpers remain in the templates. The four routes, their IDs and checkout controller constructor remain unchanged; payment controllers can still instantiate checkout normally.

Both templates now embed SVG QR codes instead of requiring the PNG/Imagick backend. The installed CLI has no Imagick extension. Actual SVG QR generation and Dompdf rendering were executed against synthetic fixtures.

Renderer PHP execution and remote resource fetching are disabled, and local resource access is bounded to the public directory. Logos stored locally are resolved to canonical files inside that directory; traversal outside it, missing uploads and external-logo URLs use the local placeholder. A regression test covers the boundary. External-only logos and decorative CDN images are not fetched; visual parity remains follow-up work. Existing invoice monetary formulas, legal wording and seller earnings presentation were not corrected or certified in this access-control increment.

## Executed verification

**Final suite: 87 tests, 390 assertions, all passed**, exit 0, PHP 8.2.26 / PHPUnit 10.5.53. Runtime: 1.856 seconds. All eight changed/new non-Blade PHP files passed syntax checks. The two modified Blade templates compiled and rendered during the tests. Existing seller update and visibility regressions remain included.

Evidence levels:

- Real SQLite `:memory:` queries and model retrieval events verify denied users do not hydrate private order/header/detail rows, reach the renderer, or mutate fixture rows. Guests/banned users issue no queries. Multi-seller fixtures exercise selling/source grants and negative role cases.
- A recording implementation of the project's renderer verifies authorized document scope and template/filename routing at each controller boundary. This does not represent real rendering by itself.
- Real Laravel routing tests verify dependency injection for all four equivalent routes and guest rejection through routing. They do not boot the complete production routes, Sanctum/session/CSRF middleware or application kernel.
- Four additional tests compile the actual invoice templates, assert which synthetic product names are included/excluded, and generate real PDF bytes with Dompdf. Combined buyer documents include their full own order; individual/API and seller documents exclude other orders; seller documents exclude other seller lines. A separate renderer test verifies PDF and private attachment headers. These are functional rendering tests, not a visual-layout or QR-scanning certification.
- Permission fixtures use Laravel Gate with a deterministic grant for the existing ability. Production Spatie role assignments and deployed guards remain unverified.

Pre-fix endpoint tests stopped legacy rendering at a deliberate tripwire or missing PDF aliases/facades. The web guest case demonstrably reached the view before authorization. Those errors are not counted as 29 successful exploits; several reflected the deliberately minimal harness and existing missing receipt dependency. The scoped post-fix tests establish the negative behavior described above.

Run from the repository root:

```powershell
php -d xdebug.mode=off -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect tests/Isolated/run.php --configuration phpunit.isolated.xml
```

The existing guarded runner suppresses the Composer SDK self-updater and refuses enabled network functions. Tests use synthetic rows, in-memory session/cache and temporary compiled Blade files with bounded cleanup. The approved unrestricted process was used because PHP `is_readable` is unreliable under this machine's restricted Windows token. No application `.env`, real credentials or production database were loaded.

## Source identity after this increment

| File | SHA-256 |
|---|---|
| Web invoice controller | `54c2d3d1f763214eca1dbf2b620152bdc76985028e735b36b1d836cab0ee6a0f` |
| Checkout controller | `5241055c88aa5583e2ba87528f2015999ec9646711a459b9ce53c62147f1d96f` |
| Seller invoice controller | `f9a04cad0f6ae3bddd04f80e3b49d5c9c1dd886c27ab9d8a5f2c82266321c40b` |
| API invoice controller | `71a75a658b6df45dd34289afac9d0706ea6167c089f6be1e6c54c3aa4dd0d3a8` |
| Order document access | `f5d0509a3ee8b67c120507d20adc33c380d8461774ca7155f806f1844b926b19` |
| PDF renderer | `1090bda5414f9a281e7a062aaced56f7b15a9d9905f8cf6a1032d5be31a93e6f` |

## Remaining work

Next bounded priority: purchase-history detail authorization before private reads and viewed-state writes, followed by address/refund/support ownership. Receipt uploads and storage privacy are separate from these download handlers and remain pending. Full application browser workflows, role provisioning, production storage-engine checks, invoice arithmetic/financial contracts, dependency advisories and MySQL/InnoDB concurrency evidence remain pending. M0 and M1 are partial; these results do not certify a production release.
