# Run 10 — backlog disposition (2026-12-01)

## Addressed in Run 10

| Item | Outcome |
|------|---------|
| Google Firebase overview | **Done** — Inertia at `google-firebase.index`; FCM key stays on `google-firebase.legacy` |
| Setup hub | **Polish** — hub link to Firebase overview |
| Playwright guest parallelism | **Polish** — guest project uses `COMMERCE_E2E_WORKERS` (default 2) to avoid `artisan serve` overload timeouts |

## Documented / deferred (unchanged ops gates)

| Item | Notes |
|------|-------|
| KYC live S3 staging | **Ops gate** — `kyc:staging-preflight --live`; not CI; see `KYC_STAGING_VALIDATION.md` |
| Per-worker E2E fixtures | **Done** (Phase 26) — no code change in Run 10; verified still documented in `E2E_FIXTURE_ISOLATION.md` |
| General settings logo upload | Still the legacy media picker at `general_setting.legacy` |
| POS cashier UI | Addon package not in repo |

## Next candidates (post–Run 10)

- Logo upload or Inertia-friendly media picker on general settings.
- Addon marketplace tab (external script dependency).
- Long-tail `admin_sidenav` CRUD only when a feature slice ships (`ADMIN_MIGRATION_PHASES.md` Phase D).