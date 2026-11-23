# AGENTS.md — HAQ Core Protocol

## Rhythms
- **DRAFT (default):** Explore and edit without `haq start` unless the human asked to ship a deliverable. Read `skills/haq-core/reference/session-ship.md` when installed.
- **SHIP:** Human says deliver → tight scope mission → receipts → close.
- **RESEARCH:** `haq start --task "research:…" --scope …` — hook blocks writes; mutate task prefix to implement.

## Lead Orchestration (haq-orchestrator)
- Black-box CLI: `haq` is a native binary on PATH. No MCP. Never inspect or read `haq-engine-core` or `.haq/` internals.
- Ship ritual: 1. `haq status` -> 2. `haq start --task <id> --scope <dir-or-files>` -> 3. `haq run <check>` -> 4. `haq close` (verifies first when ACTIVE).
- Run only the check you need; use `haq run --tier fast` for quick feedback; `haq verify` checks receipts, not re-runs.
- Karpathy Invariants: Simplicity first (no speculative code); surgical changes (clean up only own changes, leave legacy code alone).
- If the clean place for this change is a refactor outside the mission, stop before editing and tell the human. Do not bolt it on, and do not start that refactor in the same turn.
- Shell: On Windows PowerShell, never pipe to unix utilities (`| head`, `| wc`, `| grep`).
- Broad intents: enumerate the manifest inside the mission scope, then stop.
- Finish: `haq run <required>` then `haq close`. Do not run `haq intent` or `haq obligations` unless this mission has a slice. Do not abort; ask the human.
- Recovery: If verification fails, STOP and report to the human. Do not run `haq abort` automatically. Exit code 127 means command not on PATH.


## Commission (naveed-bhi)
- Seller-map commercial implementation is already on local `master` (commit `0f9fa50e`). Do not start or re-implement `ship-seller-map-commercial`.
- The tracked migration is `database/migrations/2026_11_11_140000_add_seller_map_commercial_prices.php`.
- Remaining work:
  1. Confirm that migration is applied to the target database.
  2. Run the named test subset (`haq.toml` `test`, plus paste-SKIN, QR, and three-tier lineage tests). Do not run that subset unless the human asks.
  3. Resolve the no-SKIN inquiry-versus-cart rule with the human before changing `HomeController::product`.
  4. Do not rewrite the committed implementation unless a test proves a defect.
- HAQ: check `haq status` before any SHIP. Do not run `haq abort`. Do not start a mission from this file. Stale ABORTED missions are a human ledger task.
- Daily DRAFT: no `haq start` until the human says ship.
