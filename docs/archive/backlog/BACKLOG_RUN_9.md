# Run 9 — backlog disposition (2026-12-01)

## Addressed in Run 9

| Item | Outcome |
|------|---------|
| Analytics tools overview | **Done** — Inertia at `google_analytics.index` shows on/off and whether tracking and pixel ids are set; values stay on `google_analytics.legacy` |
| reCAPTCHA overview | **Done** — Inertia at `google_recaptcha.index`; site key and secret stay on `google_recaptcha.legacy` |
| Google Maps overview | **Polish** — Inertia at `google-map.index` shows status, whether the API key is set, and the saved center; the key stays on `google-map.legacy` |
| Setup hub | **Polish** — hub links to the three overviews |

## Documented / deferred

| Item | Notes |
|------|-------|
| KYC live S3 staging | **Ops gate** — `kyc:staging-preflight --live`; not CI |
| General settings logo upload | Still the legacy media picker at `general_setting.legacy` |
| POS cashier UI | Addon package not in repo |
| Google Firebase | Blade form remains; same secret-free overview is the next candidate |

## Next candidates (post–Run 9)

- Google Firebase Inertia overview with the same secret-free status pattern.
- Logo upload that does not depend on the legacy media picker.
