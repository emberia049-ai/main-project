# Run 8 — backlog disposition (2026-12-01)

## Addressed in Run 8

| Item | Outcome |
|------|---------|
| SMTP overview | **Done** — read-only Inertia at `smtp_settings.index`; host, password, and from-address values stay on `smtp_settings.legacy` |
| File system & cache overview | **Done** — Inertia at `file_system.index` shows drivers and whether an AWS bucket is set; keys stay on `file_system.legacy` |
| Social login overview | **Polish** — Inertia at `social_login.index` shows configured/not set per provider; client ids and secrets stay on `social_login.legacy` |
| Setup hub | **Polish** — hub links to the three overviews and states that secrets stay on the legacy form |

## Documented / deferred

| Item | Notes |
|------|-------|
| KYC live S3 staging | **Ops gate** — `kyc:staging-preflight --live` with `COMMERCE_KYC_LIVE_S3_VALIDATE=1`; not CI |
| General settings logo upload | Still the legacy media picker at `general_setting.legacy` |
| POS cashier UI | Addon package not in repo |
| Google analytics / reCAPTCHA / maps | Blade credential forms; same overview pattern is the next candidate |

## Next candidates (post–Run 8)

- Google analytics, reCAPTCHA, and maps Inertia overviews with the same secret-free status pattern.
- Logo upload that does not depend on the legacy media picker.
