# Phase 1 evidence pack

**Date:** 2026-11-23  
**Method:** commands and file inspection on the working tree. No PHPUnit, no browser, no database, no `.env` read.

Classification used below: VERIFIED BY COMMAND OUTPUT, VERIFIED BY CODE INSPECTION, DOCUMENTED BUT NOT VERIFIED, ASSUMPTION, BLOCKED / NEEDS HUMAN DECISION.

## Commands run

Working directory: `G:\.web-projects\naveed-bhi\main-project`.

| Command | Result class | Observed result |
|---|---|---|
| `git status --short --untracked-files=normal` | VERIFIED BY COMMAND OUTPUT | After `.gitignore` was written, `.env`, `.env.testing`, the three SQL dumps, `vendor/`, `node_modules/`, and `temp/` no longer appear. `.env.example` and `.gitignore` appear as untracked. `git diff --cached --name-only` printed nothing. |
| `git status --porcelain=v1` line count | VERIFIED BY COMMAND OUTPUT | PowerShell count after this pack and the deploy note existed: **87**. `wc` is not installed in `cmd` (`'wc' is not recognized`), so the required `wc -l` form could not run. |
| `git check-ignore -v .env` | VERIFIED BY COMMAND OUTPUT | `.gitignore:2:.env` |
| `git check-ignore -v .env.testing` | VERIFIED BY COMMAND OUTPUT | `.gitignore:3:.env.*` |
| `git check-ignore -v .env.example` | VERIFIED BY COMMAND OUTPUT | Verbose line `.gitignore:4:!.env.example`. Quiet `git check-ignore -q .env.example` exited **1**, so the example is not ignored. `git status` lists it as `?? .env.example`. |
| `git check-ignore -v bighouz_db_full.sql` | VERIFIED BY COMMAND OUTPUT | `.gitignore:7:*.sql` |
| `git check-ignore -v bighouz_db_schema.sql` | VERIFIED BY COMMAND OUTPUT | `.gitignore:7:*.sql` |
| `git check-ignore -v shop.sql` | VERIFIED BY COMMAND OUTPUT | `.gitignore:7:*.sql` |
| `git check-ignore -v vendor` | VERIFIED BY COMMAND OUTPUT | `.gitignore:14:/vendor/` |
| `git check-ignore -v node_modules` | VERIFIED BY COMMAND OUTPUT | `.gitignore:15:/node_modules/` |
| `git check-ignore -v temp` | VERIFIED BY COMMAND OUTPUT | `.gitignore:16:/temp/` |
| `git remote -v` | VERIFIED BY COMMAND OUTPUT | No output. No remote. |
| `git log --oneline -5` | VERIFIED BY COMMAND OUTPUT | `0a930e21`, `57a9a8a5`, `f037683a`, `523e5340`, `0f9fa50e` on `master`. |
| `git ls-files artisan bootstrap/app.php public/index.php config/app.php .gitignore` | VERIFIED BY COMMAND OUTPUT | No output. Those paths are not in the index. |
| `git log -1 --oneline -- app/Services/CommissionResolverService.php` | VERIFIED BY COMMAND OUTPUT | `6bbb3f68 feat(commerce): finish M1 commission resolver wiring and docs` |
| `git log --oneline -- database/migrations/2026_11_11_140000_add_seller_map_commercial_prices.php` | VERIFIED BY COMMAND OUTPUT | Touched by `f037683a`, `0f9fa50e`, and `77dd5ea5`. The file is tracked. |
| `.env.example` listing | VERIFIED BY COMMAND OUTPUT | `G:\.web-projects\naveed-bhi\main-project\.env.example`, length 4744 bytes, written 2026-11-23 09:57 local. |
| Non-empty `.env.example` values | VERIFIED BY COMMAND OUTPUT | Only the placeholders listed in the section below. Secret-pattern scan (`sk_live`, `sk_test`, `AKIA`, `BEGIN `, `ghp_`, Slack tokens, URLs with embedded credentials) matched nothing. |

Not run, and why:

- Full PHPUnit, `npm test`, Vite build: out of scope for this safety batch.
- Migrations and any database client: forbidden. Database application of the seller-map migration is **not observed**.
- Browser QA: forbidden.
- `git add`, commit, push: forbidden. Nothing is staged.

## Files inspected

- Empty `.gitignore` before replacement (file length was empty).
- `config/*.php` for `env('KEY')` names only. **146** unique names. File contents were not copied into this pack.
- `app/`, `routes/`, `resources/` for additional `env('KEY')` names. **85** names were not in config. Combined example has **231** keys.
- `.env` and `.env.testing` were not opened.
- `resources/js/Pages/Storefront/Home/Index.vue`: **157** lines. No `carouselSlides`.
- `resources/views/app.php` links `bighouz-home-marketplace.css`.
- `config/bighouz_homepage.php` still contains `show_industrial_depth` default false. `Index.vue` does not reference that flag.
- Search in `app/` for `SKIN v2`, `skin_v2`, and `SkinV2`: no matches.
- Docs updated in this batch: roadmap, TODO, scorecard, M7 surface audit, `AGENTS.md`.

## Claims

| Claim | Class |
|---|---|
| Local `master` has M7 polish `0a930e21`, M7 home `57a9a8a5`, M3 `f037683a`, M4 `523e5340`, M2 `0f9fa50e`. | VERIFIED BY COMMAND OUTPUT |
| M1 resolver wiring commit is `6bbb3f68`. | VERIFIED BY COMMAND OUTPUT |
| Seller-map commercial migration path is tracked. | VERIFIED BY COMMAND OUTPUT |
| That migration has been applied on a target database. | BLOCKED / NEEDS HUMAN DECISION. Not queried. |
| Named commerce tests pass. | DOCUMENTED BUT NOT VERIFIED. Not run in this batch. |
| `Index.vue` is the slim marketplace page (157 lines) and no longer contains the carousel script. | VERIFIED BY CODE INSPECTION |
| Homepage looks correct in a browser. | DOCUMENTED BUT NOT VERIFIED |
| No-SKIN products follow the locked "inquiry on the canonical URL" rule. | BLOCKED / NEEDS HUMAN DECISION. Code was not changed. Prior inspection said inquiry is limited to wholesale and brand-partner; that behavior was not re-tested. |
| Live wallet settlement matches `PlatformLedger` on paid-and-delivered orders. | DOCUMENTED BUT NOT VERIFIED |
| M5 SKIN v2 and M6 runbook execution are not in `app/` / not evidenced here. | VERIFIED BY CODE INSPECTION for the v2 name search. M6 evidence folder was not re-walked beyond the instruction not to treat the runbook as done. |
| A clean clone of `master` boots. | VERIFIED BY COMMAND OUTPUT that boot files are untracked, therefore a clone cannot boot. The boot failure itself was not executed via `git clone`. |
| `.env.example` contains no copied secrets. | VERIFIED BY COMMAND OUTPUT of placeholder values and a negative secret-pattern scan. It was generated from key names, not from `.env`. |
| Production is safe to automate. | ASSUMPTION would be wrong. This pack does not claim that. |

## `.env.example` non-empty values

These are the only assigned values. Every other key is empty.

`APP_NAME=Bighouz`, `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://localhost`, `APP_TIMEZONE=UTC`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=bighouz`, `BROADCAST_DRIVER=log`, `CACHE_DRIVER=file`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=file`, `SESSION_LIFETIME=120`, `LOG_CHANNEL=stack`, `FILESYSTEM_DRIVER=local`, `DEMO_MODE=Off`, `FORCE_HTTPS=false`, `REFUND_SAFEPAY_ENABLED=false`, `REFUND_SAFEPAY_WEBHOOK_ENABLED=false`, `REFUND_SAFEPAY_PRODUCTION_APPROVED=false`.

`APP_KEY` is empty on purpose.

## Database state observed

None. No connection was opened. No table, column, or row was read. Whether `2026_11_11_140000_add_seller_map_commercial_prices` is applied is unknown.

## Remaining deployment risks

1. `master` still cannot boot from a clean clone until the skeleton is committed on purpose.
2. No remote, so the commits exist on one machine.
3. `storage/` remains visible to git except the ignored runtime subpaths. A later add of specific storage files needs a human review.
4. Untracked `config/refunds.php` is present on disk. It was not modified and was not staged. Its runtime values were not read.
5. Refund, payment, homepage, and cart behavior are unchanged and still need the decisions in the Phase 1 report.

## Remaining human decisions

Homepage empty-category behavior, no-SKIN inquiry-versus-cart, deploy target confirmation, which payment methods stay enabled, which legacy modules stay routed, financial ledger reconciliation, seller onboarding, SKIN approval, order lifecycle, currency and tax, SEO policy, and backup/monitoring. None of those were decided in this batch.
