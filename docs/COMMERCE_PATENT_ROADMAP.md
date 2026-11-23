# Commerce & patent Phase-1 roadmap (execution)

Tracks work **not** fully covered by `docs/implementation/TODO.md` security increments.  
Business rules: `docs/BIGHOUZ_LOCKED_BUSINESS_RULES.md`.

## Milestone status

Reconciled 2026-11-23 from commits on local `master` and file inspection. Percentages were removed because they were not defensible. This is feature-status, not a production-readiness score. Evidence: `docs/audit/PHASE_1_EVIDENCE_PACK.md`.

| ID | Focus | Status |
|----|--------|--------|
| M1 | Commission engine + approval unblock + category UI + tests | **Implemented and verified.** `CommissionResolverService`, checkout split, and `CommissionResolverTest` are in the tree. Full PHPUnit suite passed on 2026-11-24: 42 tests, 189 assertions, exit code 0. |
| M2 | Commercial Form 2 on `product_seller_map` + seller edit UI | **Implemented in git.** Commit `0f9fa50e`. Tracked migration `database/migrations/2026_11_11_140000_add_seller_map_commercial_prices.php`. Database application and the named test subset were not verified. Do not re-implement. |
| M3 | 3-tier lineage + store margin settlement | **Split math implemented.** Commit `f037683a` (`PlatformLedger` settlement math and lineage tests in tree). Live wallet credit on every paid-and-delivered path is not certified. |
| M4 | Dual storefront + QR + paste SKIN in Inertia | **SKIN flow implemented.** Commit `523e5340`. The no-SKIN inquiry-versus-cart rule still needs a human decision. Current code uses inquiry for wholesale and brand-partner products, not for every canonical URL. |
| M5 | Patent SKIN pipeline (deterministic) | **Not started.** No SKIN v2 feature flag was found in `app/` during the 2026-11-23 inspection. |
| M6 | Security: Google hack remediation | **Not started.** Runbook only. No remediation evidence log was verified. |
| M7 | Homepage/marketplace visual spec parity | **UI structure implemented.** Commits `57a9a8a5` and `0a930e21`. `Index.vue` is 157 lines. Data-flow cleanup and browser QA remain. |

## Refactor / create / update plan

### M1 finish (commission)

1. Replace seller product index fee preview with `CommissionResolverService` (remove `(int)($rate/100)` display bug).  
2. On `ProductService::store` / admin product save, snapshot resolved `admin_commission_*` when category mode ON.  
3. Audit `CommissionController` + `CommissionHistory` for old `fixed_rate` / `seller_based`-only paths; route through resolver or document deprecated.  
4. Ensure `category.commission = 1` set whenever `commision_rate > 0` on save (already in `CategoryController` — verify create blade).

### M2 (commercial layer)

Status: implementation and the migration above are already on `master`. Remaining work is to confirm the migration on the target database and run the named tests. Do not add a second commercial-price implementation unless a test proves a defect.

Original plan, kept as history:

1. Migration: any missing commercial columns on `product_seller_map` (stock, ship days, discount) if not covered by merchandise paisa only.  
2. Seller/Store **commercial edit** screen (read-only canonical + editable commercial).  
3. Cart/checkout reads map commercial price when `e_skin` present.

### M3 (settlement)

Status: lineage and `PlatformLedger` split math are committed. Do not treat that as a certified live payout.

1. `lineage_depth` + explicit `store_partner_id` on map/order_detail where needed.  
2. Extend `PlatformLedger` / delivery settlement for store margin wallet line.  
3. UI tests: 3-hop import Brand → Seller → Store, one checkout.

### M4 (storefront)

Status: SKIN URL, QR, and paste-import code are committed. Step 1 is not closed: the no-SKIN rule is a human decision.

1. `HomeController::product` — branch: no SKIN → inquiry CTA; with SKIN → cart.  
2. `QrCodeController` + seller dashboard download.  
3. Wire Inertia `Seller/Market/Index` paste-SKIN to same API as Blade.

### M5 (identity)

1. Spec document internal `SKIN v2` format; feature flag.  
2. Do not break existing `encrypted_hash` URLs — dual-read period.

### M6 (security)

1. Execute `docs/BIGHOUZ_SECURITY_GOOGLE_HACK_RUNBOOK.md` checklist.  
2. GSC/Merchant disavow + sitemap audit evidence in `docs/audit/`.

### M7 (homepage)

1. Close gaps in `docs/homepage-spec-traceability.md`.  
2. Optional Blade token sync (`frontend/layouts/app.blade.php`).

## Suggested execution order

Do not restart M2, M3, M4, or the M7 page. Next useful work is database confirmation and the named test subset, then the open product decisions (no-SKIN cart rule, homepage empty categories). M5 and M6 remain unstarted. Production readiness is a separate gate: `docs/deployment/DEPLOY_ARTIFACT_DECISION.md`.