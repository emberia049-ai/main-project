# Purchase-history authorization before reads and viewed-state writes

Date: 25 October 2026. Scope: the customer web detail action and its purchase-list links, AUD-02 / IMP-01. No production connection, migration, deployment or financial-data rewrite.

Follow-up: [05_ADDRESS_BOOK_OWNERSHIP.md](05_ADDRESS_BOOK_OWNERSHIP.md) records the subsequent address-book increment and expanded verification. This document preserves the purchase-history increment's evidence.

## Implemented behavior

`PurchaseHistoryController::purchase_history_details` now requires an authenticated, non-banned customer before decrypting the path ID or issuing SQL. This matches the route's existing `customer` and `unbanned` boundaries. Admin, staff, seller and delivery-account detail surfaces are not changed or granted access through this customer action.

The encrypted identifier must decrypt to a positive integer or compatible integer string. Malformed ciphertext, a mismatched encryption key, and authenticated non-ID values fail with 404 before SQL. Encryption remains an identifier transport mechanism; possession of a valid ciphertext does not authorize access.

The lookup constrains `orders.user_id` to the authenticated customer's ID before selecting the individual order. A foreign or missing order raises model-not-found without hydrating the target order, reaching the view boundary or changing either viewed flag. Query-string `order_id` and `user_id` cannot override the route or principal. Framework handling normally renders model-not-found as 404; production middleware may redirect guests before this action, as before.

Only after the scoped lookup succeeds does the existing non-demo code set `delivery_viewed` and `payment_status_viewed` and save. Both buyers' legitimate reads work, repeat views remain successful, and demo mode retains authorized reads without writes. No broad financial/stock concurrency guarantee is inferred from this single-row path.

## Purchase-list compatibility

The handler and notification links use encrypted individual order IDs, but completed/pending list headers passed combined-order IDs. The completed-list detail action also passed an ignored query-string child ID alongside the wrong combined route ID. With distinct ID sequences this could select the wrong row or fail ownership.

Three live links now encrypt the already selected `$order->id`: completed-list header, completed-list detail action, and pending-list header. The obsolete extra query parameter is removed. Combined order codes and receipt/invoice routes are unchanged. These links continue to open the first child order selected by the existing row; this increment does not create a combined-order detail screen or add navigation for every child order.

## Executed evidence

**Final isolated suite: 119 tests, 556 assertions, all passed**, exit 0, PHP 8.2.26 / PHPUnit 10.5.53. Runtime: 2.675 seconds. Controller and new test file passed PHP syntax checks; both edited list templates compiled and rendered in tests. Existing seller and invoice/receipt regressions remain included.

The new 32 cases cover:

- Real Laravel encryption and Eloquent queries against disposable SQLite `:memory:` rows for two buyers and multiple orders.
- Legitimate owner reads, both saved flags and the model passed to the existing view, with other orders unchanged.
- Cross-buyer access in both directions, forged query fields, missing IDs, guests, banned customers and wrong account roles.
- Model retrieval events and query logs showing denied requests do not hydrate foreign orders, reach the view, or issue writes. Guests, banned/wrong-role users and malformed IDs issue no SQL.
- Malformed/wrong-key ciphertext; signed arrays, objects, null, booleans, floats, nonpositive and nonnumeric values. These signed synthetic values test the input contract and are not evidence that an external attacker can generate valid ciphertext without the application key.
- Numeric-string compatibility, repeated reads, demo-mode no-write behavior and continued demo-mode ownership enforcement.
- Real Laravel routing for equivalent detail routes, including successful owner access and cross-buyer denial. The full production middleware/kernel stack is not booted.
- Rendering the actual completed and pending list templates through a minimal synthetic layout, inspecting their anchors with DOM, decrypting all rendered detail-link payloads, and following a generated link through the router. Combined ID 909 and child ID 101 are deliberately different. Pagination and the application shell are fixture boundaries; this is not full browser validation.

The detail screen itself uses a recording view boundary so unauthorized access is detected before private view rendering. Its complete Blade layout, related-model queries, JavaScript and accessibility were not executed in this increment.

Pre-fix detail execution: 30 cases produced 16 expected assertion failures and five errors, including unauthorized view access and malformed-ID/decryption behavior. Separate pre-fix list rendering reproduced two wrong-ID failures (909 instead of 101). These were local fixture reproductions, not production exploit attempts.

Run from the repository root:

```powershell
php -d xdebug.mode=off -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect tests/Isolated/run.php --configuration phpunit.isolated.xml
```

The guarded runner suppresses the dependency self-updater and refuses enabled network functions. Tests use a synthetic encryption key, in-memory rows/cache/session, and bounded temporary Blade-cache cleanup. The same approved unrestricted process was used for this machine's PHP file-readability limitation. No application `.env` or production credentials were loaded.

## Source identity

| File | SHA-256 |
|---|---|
| PurchaseHistoryController before | `c7729100eca7a5fa1d84ebcb5f2a387b30a2ad48d03cd9a4d4f48649f70e2bc1` |
| PurchaseHistoryController after | `746d35032ff2fcd29cbe890c13874d3b1644c52bc3cb816fb7b67360e377a17c` |
| Completed purchase list after | `d27b6f18cc770ee4032ae38d87a8e084c79477185a8ec55c8c2700baefc600be` |
| Pending order list after | `56c835617260f5b22965877b988567c220acdf0028205b46b0d0f00dc01b4dc9` |

## Remaining work

Address ownership is the next bounded priority, followed by refund/support scopes. Re-order, digital downloads, API purchase-history edge cases and seller/admin order-detail surfaces remain separately reviewable; no complete AUD-02 remediation is claimed. Full application/browser journeys, deployed role assignments, production schema and MySQL/InnoDB concurrency proof remain unverified. M0 and M1 are still partial.
