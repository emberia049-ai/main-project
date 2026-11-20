# Commerce & patent Phase-1 roadmap (execution)

Tracks work **not** fully covered by `docs/implementation/TODO.md` security increments.  
Business rules: `docs/BIGHOUZ_LOCKED_BUSINESS_RULES.md`.

## Milestone status

| ID | Focus | Status |
|----|--------|--------|
| M1 | Commission engine + approval unblock + category UI + tests | **Done** — resolver, snapshot, seller UI, legacy commission history fallback |
| M2 | Commercial Form 2 on `product_seller_map` + seller edit UI | **~25%** |
| M3 | 3-tier lineage + store margin settlement | **~40%** |
| M4 | Dual storefront + QR + paste SKIN in Inertia | **~20%** |
| M5 | Patent SKIN pipeline (deterministic) | **~5%** |
| M6 | Security: Google hack remediation | **0%** (runbook only) |
| M7 | Homepage/marketplace visual spec parity | **~85%** (M7 v1 narrative + Inertia slim + S11–S13; PDP polish later) |

## Refactor / create / update plan

### M1 finish (commission)

1. Replace seller product index fee preview with `CommissionResolverService` (remove `(int)($rate/100)` display bug).  
2. On `ProductService::store` / admin product save, snapshot resolved `admin_commission_*` when category mode ON.  
3. Audit `CommissionController` + `CommissionHistory` for old `fixed_rate` / `seller_based`-only paths; route through resolver or document deprecated.  
4. Ensure `category.commission = 1` set whenever `commision_rate > 0` on save (already in `CategoryController` — verify create blade).

### M2 (commercial layer)

1. Migration: any missing commercial columns on `product_seller_map` (stock, ship days, discount) if not covered by merchandise paisa only.  
2. Seller/Store **commercial edit** screen (read-only canonical + editable commercial).  
3. Cart/checkout reads map commercial price when `e_skin` present.

### M3 (settlement)

1. `lineage_depth` + explicit `store_partner_id` on map/order_detail where needed.  
2. Extend `PlatformLedger` / delivery settlement for store margin wallet line.  
3. UI tests: 3-hop import Brand → Seller → Store, one checkout.

### M4 (storefront)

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

`M1 finish` → `M2` → `M3` → `M4` → parallel `M6` + `M7` → `M5` last (highest migration risk).