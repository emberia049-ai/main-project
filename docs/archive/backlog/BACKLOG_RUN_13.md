# Run 13 — backlog disposition (2026-12-01)

## Addressed in Run 13

| Item | Outcome |
|------|---------|
| Run 12 wiring gap | **Done** — `logoUpload` / `logoClear` on general settings; hub links for currency and VAT & tax |
| VAT & tax long-tail list | **Done** — read-only Inertia at `tax.index`; manager at `tax.legacy` (`/tax-configuration`, avoids `tax/{tax}` show collision) |
| Logo clear on Inertia | **Done** — `general_setting.logos.clear` clears setting value without legacy picker |

## Documented / deferred

| Item | Notes |
|------|-------|
| KYC live S3 staging | **Ops gate** — `kyc:staging-preflight --live`; not CI — `KYC_STAGING_VALIDATION.md` |
| Per-worker E2E fixtures | **Done** (Phase 26) |
| Language long-tail Inertia | Next Phase D slice |
| POS cashier UI | Addon package not in repo |

## Next candidates (post–Run 13)

- Language setup Inertia list + `languages.legacy`.
- Commit or split `E2E_VERIFICATION.md` Run 12 row if not yet on `master`.
- Inertia logo clear does not delete `uploads` rows (bookkeeping-only; legacy picker still owns file lifecycle).