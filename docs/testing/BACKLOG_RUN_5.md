# Run 5 — backlog disposition (2026-11-30)

## Addressed in Run 5

| Item | Outcome |
|------|---------|
| E2E verification ops | **Done** — `scripts/e2e-verify.ps1` clears stale `:8000`, runs `route:clear` + `route:cache` before Playwright; `E2eVerifyScriptTest` |
| Admin setup hub UX | **Polish** — `Admin/Settings/Hub.vue` card links via Inertia `Link`; general settings back nav matches addon manager pattern |

## Documented / ops-only (unchanged)

| Rank | Item | Notes |
|------|------|-------|
| 16 | KYC staging execution (live S3) | **Ops gate** — staging sign-off only; see `KYC_STAGING_VALIDATION.md` and `kyc:staging-preflight --live` |
| 9 / 18 | Admin long-tail Blade CRUD | **Partial** — general-settings logo media picker, POS cashier, legacy withdraw remain Blade — `ADMIN_PHASE_C_SCOPE.md` |

## Next candidates (post–Run 5)

- General settings logo upload on Inertia (requires legacy uploader bridge).
- POS cashier UI when addon package is available in repo.