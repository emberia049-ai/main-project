# Checkout/cart address binding and InnoDB evidence

Follow-up: [report 07](07_REFUND_INTAKE_OWNERSHIP.md) extracts the shared contender barrier and reruns all six address cases successfully. Historical results below remain scoped to this increment; the receipt now records the latest successful rerun.

Date: 25 October 2026. Scope: saved-address binding/read boundaries in the web checkout and API address/cart handlers, plus bounded InnoDB verification of address default/bind/delete operations. No production application database, credentials, provider calls, migration, deployment or historical financial changes.

## Implemented

- `CartAddressBinding` derives the principal from the authenticated request, including optional Sanctum bearer authentication on the public API address-binding endpoints. A mismatched body `user_id` is rejected; a body ID alone cannot authenticate. Invalid bearer tokens fail with 401 rather than becoming guest requests. A successfully authenticated bearer becomes the request/default guard identity for existing helpers.
- Binding a saved address requires active-user ownership before cart writes. Within a transaction, the service locks the user row, revalidates/locks the address, and updates only that user's carts. API binding retains the active-cart filter; web selection retains its existing all-own-carts behavior.
- API `getShippingInCart` checks the saved reference against the current user instead of blindly following a legacy cart relationship. Empty/no-address carts return an empty resource, while a foreign saved reference cannot hydrate a private address.
- API shipping-type changes scope authenticated carts to the principal and guest carts to a server-session identity, validate all saved address references before any writes, and update the group transactionally. Unexpected operational failures retain the generic `result:false` response after rollback; authorization/not-found errors remain explicit. Existing shipping formulas are not rewritten.
- Web checkout validates saved session addresses before payment-session/upload/cart changes. Finalization validates the selected saved address before profile changes or private address/geography reads. A newly created own address is bound using its actual persisted ID instead of the previous null selected ID.
- Web shipping selection binds the verified address, reloads carts to prevent stale address-based shipping calculations, and saves the verified ID to session. Shipping/delivery views and coupon apply/remove paths validate existing cart address references before private rendering or coupon/cart changes.
- Owned address deletion now shares the per-user transaction/locking boundary and clears that user's cart references before deleting. Web default-address refusal and ordinary API owned/not-found responses remain. This prevents an allowed deletion from leaving a newly bound stale cart reference.

## API and guest compatibility

Saved-address requests must carry a real authenticated session or Sanctum bearer token. Existing clients sending only `user_id` must be updated; arbitrary body IDs are no longer treated as credentials.

Free-form guest shipping information still returns its existing response when guest checkout is enabled, without reading saved addresses or modifying a user's carts. Guest saved-address references are rejected. Guest shipping-type mutations require `temp_user_id` from the server session; any supplied temporary ID must match it, and the query additionally requires `user_id IS NULL`. A temporary ID cannot select a logged-in user's cart.

**Stateless guest clients that previously used only a raw temporary ID now receive 403 for cart mutation.** A secure guest session/capability integration is required for those clients; no new stateless guest capability issuance endpoint is claimed here. Full mobile/browser integration remains pending.

## SQLite/component and authentication evidence

Final complete isolated suite: **220 tests, 958 assertions passed**, exit 0, PHP 8.2.26 / PHPUnit 10.5.53; runtime 3.250 seconds. Earlier seller, invoice, purchase-history and address-book tests remain included.

The new 25 cases exercise actual controllers/services/Eloquent, synthetic Sanctum personal-access tokens and the real Sanctum guard, authenticated/forged/guest identities, stale foreign references, session guest isolation, active/inactive cart scoping, all-reference validation, rollback after a real SQLite trigger failure, deletion unlinking, and foreign web selections before profile/session/cart writes. A positive web selection verifies that the view receives refreshed cart address IDs.

The SQLite fixtures use recording view boundaries and synthetic data. Pickup shipping is exercised without external providers; home/carrier pricing formulas and complete order/payment execution are not certified by these tests. The real Sanctum token test is an isolated guard test, not a complete deployed middleware/session test.

## Executed independent InnoDB proof

Receipt: [proof/06_innodb_address_receipt.json](proof/06_innodb_address_receipt.json).

The proof used a freshly initialized MySQL **9.1.0** server on loopback **13317**, with `--no-defaults` and a new workspace data directory. The harness checked `@@datadir` and port before creating a randomly named fixture database and database-scoped test user. `users`, `addresses` and `carts` were explicitly verified as InnoDB. No existing MySQL service/configuration or application `.env` was used.

Each contention case starts two independent PHP processes and distinct MySQL connections. The coordinator holds the relevant user row(s), waits until **both** connections have pending InnoDB row-lock requests recorded in `performance_schema.data_locks`, then releases the barrier. Success is asserted from worker results and database state, not from process startup or exit code alone.

| Case | Executed result |
|---|---|
| Two competing default changes | Both complete; exactly one default remains for that owner; other owner's default stays unchanged. |
| Two competing cart bindings | Both complete; all active own carts end with one consistent selected address; inactive/other-owner carts stay unchanged. |
| Binding versus address deletion | Two real lock waiters observed; in the recorded ordering deletion wins and binding returns 404; no cart reference to the deleted address remains. The opposite ordering was not forced by this harness. |
| Independent owners | Both complete against separate owner rows without cross-account cart/default changes. |
| InnoDB binding failure rollback | A trigger rejects the second cart update; the entire pre-operation cart snapshot is restored. |
| Foreign address denial | Real MySQL scoped lookup rejects it and the cart snapshot remains unchanged. |

All six cases passed. The four synchronized contention cases each recorded two simultaneous engine waiters. The receipt binds the four relevant implementation files to SHA-256 hashes and records server identity, engine types, independent connection IDs and results.

Initial harness attempts failed to establish the barrier and were not accepted as proof. Windows anonymous pipe reads blocked despite nonblocking mode; readiness moved to explicit temporary files. MySQL optimization-phase lock requests were verified using direct pending-lock records instead of relying on transaction-state telemetry. A wrapper path check also correctly failed closed on MySQL's escaped batch output; raw output fixed the comparison. Final proof used the corrected harness.

The wrapper verified shutdown identity, stopped the disposable server, and removed its checked data directory. The fixture database and test user were removed first. Receipt cleanup fields are both true. No running fixture server or initialized fixture data directory remains.

## Reproduce

From the repository root, using a compatible local MySQL binary directory:

```powershell
# SQLite/component, guard and regression tests
php -d xdebug.mode=off -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect tests/Isolated/run.php --configuration phpunit.isolated.xml

# Fresh MySQL setup, independent contenders, receipt, shutdown and cleanup
.\tests\Concurrency\run_address_fixture.ps1 -MySqlBin 'F:\wamp64\bin\mysql\mysql9.1.0\bin'
```

The wrapper refuses an existing fixture directory or occupied port, starts the server hidden, and validates the cleanup target before recursive removal. This machine required the approved unrestricted process for native PHP file access/processes and local MySQL. PHP network functions remain disabled; PDO connects only to the dedicated loopback fixture.

## Limits and remaining work

This proves only the listed address operations against this disposable MySQL version/schema. It does not establish deployed schema/guard compatibility, every scheduling order, a general deadlock-retry policy, full checkout atomicity, stock reservation safety, refund/wallet races or authoritative payment behavior.

Other API cart operations still have separate unreviewed body-ID paths (for example cart summary/count/add/quantity), and web checked-status/cart mutations are not certified by this increment. Broader checkout/payment entry points, guest client integration, full browser workflows, shipping/pricing contracts and production schema remain pending. M0/M1 are partial. Next bounded business boundary: refund intake ownership and allowance handling with its own synchronized financial proofs.
