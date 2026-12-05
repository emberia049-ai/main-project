# Run 4 — backlog disposition (2026-11-30)

## Addressed in Run 4

| Item | Outcome |
|------|---------|
| Admin Phase C — `addons.create` | **Done** — `Admin/Addons/Create.vue` + `AddonsCreateController`; `AddonController::store` unchanged |
| Admin addon manager UX | **Polish** — Inertia `Link` navigation between list and install; shared card styling |

## Documented / ops-only (unchanged)

| Rank | Item | Notes |
|------|------|-------|
| 16 | KYC staging execution (live S3) | **Ops gate** — run on staging only: `COMMERCE_KYC_LIVE_S3_VALIDATE=1` + `php artisan kyc:staging-preflight --live`. Sign-off in `KYC_STAGING_VALIDATION.md`. Not automated in CI. |
| 9 / 18 | Admin long-tail Blade CRUD | **Partial** — POS cashier UI, addon marketplace tab, legacy withdraw UI remain Blade. See `ADMIN_PHASE_C_SCOPE.md`. |

## Next candidates (post–Run 4)

- General settings logo uploads (legacy media picker integration on Inertia).
- POS cashier package when addon artifact exists in repo.