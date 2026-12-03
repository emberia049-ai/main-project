# PHPUnit baseline (local)

**Last recorded green baseline (not reproduced):** 2026-12-02 (Run 18 — POS checkout completion)
**Command:**

```bash
php -d memory_limit=512M vendor/bin/phpunit --do-not-cache-result
```

**Expected result:**

| Metric | Value |
|--------|------:|
| Tests | 268 |
| Assertions | 1878 |
| Failures | 0 |
| Errors | 0 |
| Deprecations | 1 (pre-existing PHPUnit deprecation) |

**Database:** `bighouz_test` per `phpunit.xml` / `.env.testing`. Prefer import + incremental migrations (`docs/testing/TEST_DB_RECOVERY.md`).

**Regression policy:** New work must keep **0 failures** unless this document is updated with a justified baseline change.

## Current isolated-suite execution (2 Dec 2026)

The isolated harness was rerun after Phase 2 authorization changes:

```text
php vendor/bin/phpunit tests/Isolated
PHP 8.2.26; PHPUnit 10.5.53
Tests: 473, Assertions: 2232, Failures: 0, Errors: 0
Deprecations: 3, PHPUnit deprecations: 1
Exit: 0
```

The run includes API cart identity, seller API ownership/gateway-payment denial, courier assignment/state-transition and legacy generic payment-success fail-closed coverage.

The two formerly failing storefront assertions were updated to check the current documented M7 component/token contract. The checkout frontend now explains unavailable payment and disables order submission when no enabled approved gateway exists; its production Vite build passed to a temporary output directory. The dated local 268-test/1,878-assertion green run is an older suite snapshot. The command used `phpunit.xml`; that config points to `bighouz_test`, while isolated tests install their own in-memory SQLite schemas. This run does not complete Phase 0's clean-clone/restricted-disposable-MySQL reproducibility gate.
