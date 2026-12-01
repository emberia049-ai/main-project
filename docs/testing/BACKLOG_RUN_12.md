# Run 12 — backlog disposition (2026-12-01)

## Addressed in Run 12

| Item | Outcome |
|------|---------|
| Inertia-friendly logo upload | **Done** — multipart upload at `general_setting.logos.store`; legacy picker at `general_setting.legacy` retained |
| Currency long-tail list | **Done** — read-only Inertia at `currency.index`; CRUD at `currency.legacy` |
| Addon marketplace tab | **Polish** — external marketplace link + zip install CTA on `Admin/Addons/Index.vue`; embedded marketplace script stays Blade-only |
| Setup hub | **Polish** — hub link for currency setup |

## Documented / deferred

| Item | Notes |
|------|-------|
| KYC live S3 staging | **Ops gate** — `COMMERCE_KYC_LIVE_S3_VALIDATE=1` + `kyc:staging-preflight --live`; not CI; see `KYC_STAGING_VALIDATION.md` |
| Per-worker E2E fixtures | **Done** (Phase 26) — no change in Run 12 |
| POS cashier UI | Addon package not in repo |
| Addon marketplace embed script | External dependency — not ported to Inertia |

## Next candidates (post–Run 12)

- Tax / language long-tail Inertia indexes (Phase D pattern).
- Inertia logo remove/clear action without legacy picker.
- Commit ledger row in `E2E_VERIFICATION.md` after next Playwright pass.