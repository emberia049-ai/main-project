# Address-book ownership and default selection

Date: 25 October 2026. Scope: web/API self-service address-book operations, AUD-02 / IMP-01. No production connection, deployment, migration or financial data rewrite.

Follow-up: [06_CHECKOUT_CART_ADDRESS_BINDING.md](06_CHECKOUT_CART_ADDRESS_BINDING.md) records checkout/cart binding, shared deletion unlinking and the subsequent bounded InnoDB proof. This report preserves its original address-book evidence.

## Implemented boundaries

`AddressAccess` requires an authenticated, non-banned principal and provides a scoped positive-integer address lookup. Ownership is constrained in the query before private address hydration. Valid account types retain access to their own addresses; no customer-only role restriction or blanket admin/staff override was introduced.

| Surface | Change |
|---|---|
| Web `edit` | Owned lookup before state/city queries, modal view or JSON response. |
| Web `update` / `destroy` | Owned lookup before mutation. Existing web refusal to delete a default address is retained. |
| Web `set_default` | Shared authorized, transactional default-selection operation. |
| Web `store` | New address belongs to the signed-in principal. A supplied different `customer_id` fails before SQL; matching IDs remain compatible. Payload `user_id` does not grant authority. |
| Web `customer_addresses` / `changeAddressType` | Explicit active-principal checks before private lists/profile queries; own-user filters retained. |
| API `addresses` / `createShippingAddress` | Explicit active-principal checks; owner comes from authentication. |
| API `updateShippingAddress` / `updateShippingAddressLocation` | Owned lookup before writes; missing targets fail as not-found instead of null dereferences. |
| API `deleteShippingAddress` | Existing owned lookup and `result:false` missing/foreign response retained, with active-principal guard added. |
| API `makeShippingAddressDefault` | Same shared transactional operation as web. |

Guest and banned requests fail with 403 before SQL in these paths. Foreign/missing object lookups normally become 404, except the existing API-delete response described above. No foreign address is hydrated or rendered by the denied operations. Public geographic state/city/country listing behavior is unchanged.

The web create/delete AJAX response uses the same authorized owner as the write. Self-service creation has no delegated customer-management permission: the only located `addresses.store` form is the frontend address modal, and no backend delegation contract was assumed.

## Default-address correctness

Both entry points validate the target before clearing an existing default. The shared operation then starts a transaction, locks the stable owning user row, revalidates the target, resets only that owner's addresses, reloads the selected model after the bulk reset and saves its new default flag. The reload matters when selecting the already-default address: otherwise Eloquent can see an unchanged in-memory flag and omit the write after the SQL reset.

Tests cover switching, repeating the same selection, preserving another account's default, and rollback after a SQLite trigger rejects the final save. A foreign or missing target does not clear any default. The user-row lock is the intended InnoDB coordination mechanism; **independent MySQL/InnoDB concurrency testing has not been executed**, so this report does not certify race safety.

Existing API deletion behavior can still delete an owned default address; web deletion continues to reject that action. Aligning that business rule is separate from ownership enforcement. Full payload/geography/phone validation and demo-mode mutation coverage remain separate follow-up work.

## Executed evidence

**Final full isolated suite: 195 tests, 867 assertions, all passed**, exit 0, PHP 8.2.26 / PHPUnit 10.5.53. Runtime: 2.353 seconds. All five changed/new PHP files passed syntax checks. Previous seller, invoice and purchase-history regressions remain included.

The new 76 address cases use actual controllers, Eloquent and SQLite `:memory:` rows for two accounts. They cover:

- Foreign and missing target rejection for web edit/update/delete/default and API update/location/default, with unchanged address snapshots and no private model hydration/view calls.
- Guests and banned principals rejected before queries across object, list, creation and API-delete paths.
- Both owners' valid updates, coordinates, ownership preservation, edit data, web default-deletion refusal and API scoped deletion responses.
- Default switching, repeated selection, account isolation and a real database failure trigger proving rollback of the reset and no residual transaction.
- Matching and forged customer IDs on creation; ignoring client-supplied ownership; consistent owner identity in AJAX responses.
- Account-scoped lists and address-type filtering, plus retained own-address access for customer/seller/admin/staff principals.
- Equivalent Laravel routes for seven operations, with both authorized and cross-account requests. These are isolated routes without the production middleware stack.

Pre-fix address execution had 49 cases with 30 failures and six errors; foreign operations reached the view/mutation path, missing API targets caused null dereferences, and failed default saves left previous defaults cleared. Synthetic failures are not production attack evidence. An additional repeated-default model-state defect was caught and corrected during implementation.

Views are recording boundaries in these tests. Address modal/shipping-form HTML, complete API resource serialization, full browser flows, production Sanctum/session/CSRF integration, deployed schema and InnoDB contention remain unverified. Existing invoice/purchase-list template tests are separate and do not certify the address UI.

Run from the repository root:

```powershell
php -d xdebug.mode=off -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect tests/Isolated/run.php --configuration phpunit.isolated.xml
```

The guarded runner prevents the SDK self-updater and requires disabled network functions. Fixtures use synthetic rows and in-memory session/cache; no application environment or production credentials are loaded. Execution used the approved unrestricted process for this machine's PHP restricted-token file-readability limitation.

## Source identity

| File | SHA-256 |
|---|---|
| Web address controller before | `5a10f317a51f1097c7ca3b66e95edd1008ba22c082b10d3d8b343e7e844734c5` |
| Web address controller after | `049f0748e5225df988bf06d668d0bccd8bd52467d0107dcdba18294ac0e0cb31` |
| API address controller before | `73b0442c003dd1a649338bfb1bb4024b5499d0d64ad13ec6a538322f67923e52` |
| API address controller after | `2b13b5acfb50b4298afed4a3523f0dc0296be3dde796cbb5c8efc4e93aec070b` |
| New AddressAccess service | `e7e2cbaa9f4ba8b57752db329bdf83945b05243b311d00bd8775207c0a3b3b7e` |

## Remaining address-related work

Address-book ownership is implemented for the surfaces listed above. **Checkout/cart binding remains pending:** API `updateAddressInCart`, `getShippingInCart`, `updateShippingTypeInCart` and web checkout address selection/private address reads require separate principal/address validation and guest-flow fixtures. The public API cart path currently trusts supplied user IDs; this increment does not fix or certify it. Checkout financial/shipping behavior was deliberately not changed inside this address-book patch.

Recommended next bounded increment: authenticated checkout/cart address binding, with preserved guest semantics and no cross-user cart mutation; then refund and support authorization. Full M0/M1 and AUD-02 remain partial.
