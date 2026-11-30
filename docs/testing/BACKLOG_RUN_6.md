# Run 6 — backlog disposition (2026-11-30)

## Addressed in Run 6

| Item | Outcome |
|------|---------|
| Admin Phase C — feature activation | **Done** — read-only Inertia overview at `activation.index`; legacy Blade toggles at `activation.legacy` |
| General settings logo bridge | **Polish** — Inertia page links to `general_setting.legacy` for `aizuploader` logo fields |
| KYC live S3 staging | **Unchanged (ops)** — still gated by `COMMERCE_KYC_LIVE_S3_VALIDATE` + `kyc:staging-preflight --live`; not CI |
| Per-worker E2E fixtures | **Done (Phase 26)** — no Run 6 code change |

## Documented / deferred

| Item | Notes |
|------|-------|
| Payment methods Blade CRUD | Credential forms remain on `payment_method.index` Blade — candidate for thin Inertia overview + legacy deep link |
| POS cashier UI | Addon package not in repo — Inertia shell only per `ADMIN_PHASE_C_SCOPE.md` |
| Legacy seller withdraw | Blade-only; commission minimum withdraw already on Inertia |

## Next candidates (post–Run 6)

- Payment methods Inertia overview (read-only) + legacy configure link.
- Shipping / order configuration Inertia hubs matching setup hub card pattern.