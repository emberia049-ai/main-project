# Run 7 — backlog disposition (2026-11-30)

## Addressed in Run 7

| Item | Outcome |
|------|---------|
| Payment methods overview | **Done** — read-only Inertia at `payment_method.index`; credential forms remain at `payment_method.legacy` |
| Shipping configuration overview | **Done** — Inertia at `shipping_configuration.index`; method editor at `shipping_configuration.legacy` |
| Order configuration overview | **Polish** — Inertia at `order_configuration.index`; minimum-order form at `order_configuration.legacy` |
| Setup hub copy | **Polish** — hub lead states that those three links open overviews and edits stay on the legacy form |

## Documented / deferred

| Item | Notes |
|------|-------|
| KYC live S3 staging | **Ops gate** — `COMMERCE_KYC_LIVE_S3_VALIDATE=1` and `kyc:staging-preflight --live`; not CI |
| Per-worker E2E fixtures | **Done** (Phase 26) — no Run 7 code change |
| POS cashier UI | Addon package not in repo — Inertia shell only |
| Legacy seller withdraw | Blade-only |

## Next candidates (post–Run 7)

- SMTP, file system, and social login Inertia overviews with the same legacy-form bridge.
- General settings logo upload without the legacy media picker.
