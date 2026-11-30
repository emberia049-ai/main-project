# PHPUnit baseline (local)

**Last verified:** 2026-11-30 (Phase 23 + 24; Run 2)  
**Command:**

```bash
php -d memory_limit=512M vendor/bin/phpunit --do-not-cache-result
```

**Expected result:**

| Metric | Value |
|--------|------:|
| Tests | 194 |
| Assertions | 1597 |
| Failures | 0 |
| Errors | 0 |
| Deprecations | 1 (pre-existing PHPUnit deprecation) |

**Database:** `bighouz_test` per `phpunit.xml` / `.env.testing`. Prefer import + incremental migrations (`docs/testing/TEST_DB_RECOVERY.md`).

**Regression policy:** New work must keep **0 failures** unless this document is updated with a justified baseline change.