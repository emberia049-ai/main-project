# Run 11 — backlog disposition (2026-12-01)

## Addressed in Run 11

| Item | Outcome |
|------|---------|
| Facebook chat overview | **Done** — Inertia at `facebook_chat.index`; page id stays on `facebook_chat.legacy` |
| Facebook comment overview | **Done** — Inertia at `facebook-comment`; app id stays on `facebook-comment.legacy` |
| Setup hub | **Polish** — hub links for Facebook chat and comment |
| General settings logos | **Polish** — empty-state hint + testids when no assets are saved |

## Documented / deferred

| Item | Notes |
|------|-------|
| KYC live S3 staging | **Ops gate** — `kyc:staging-preflight --live`; not CI |
| Logo upload | Still legacy media picker at `general_setting.legacy` |
| POS cashier UI | Addon package not in repo |
| Per-worker E2E fixtures | **Done** (Phase 26) |

## Next candidates (post–Run 11)

- Inertia-friendly logo upload without legacy media picker.
- Addon marketplace tab (external dependency).
- Long-tail admin CRUD per `ADMIN_MIGRATION_PHASES.md` Phase D.