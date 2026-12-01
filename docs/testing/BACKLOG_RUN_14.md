# Run 14 — backlog disposition (2026-12-01)

## Addressed in Run 14

| Item | Outcome |
|------|---------|
| Language long-tail list | **Done** — read-only Inertia at `languages.index`; full manager (default language, import, toggles) at `languages.legacy` (`/language-configuration`, avoids `languages/{language}` show collision) |
| Setup hub language link | **Done** — hub card links to `languages.index`; lead copy mentions currency, tax, and languages |

## Documented / deferred (unchanged)

| Item | Notes |
|------|-------|
| KYC live S3 staging | **Ops gate** — `kyc:staging-preflight --live` with `COMMERCE_KYC_LIVE_S3_VALIDATE=1`; not CI — `KYC_STAGING_VALIDATION.md` |
| Per-worker E2E fixtures | **Done** (Phase 26) — `E2E_FIXTURE_ISOLATION.md` |
| POS cashier UI | Addon package not in repo — Inertia POS shells only (`PosManager.vue`) |
| E2E verification ledger | Local rows for Run 12–13 in `E2E_VERIFICATION.md` — commit when human approves ledger slice |
| Logo clear upload rows | Bookkeeping-only clear on `BusinessSetting`; legacy picker owns file delete |

## Next candidates (post–Run 14)

- Remaining long-tail Blade CRUD from `admin_sidenav` (migrate only when a feature slice ships).
- Staff roles / pickup points / website settings — see `ADMIN_MIGRATION_PHASES.md` Phase D.