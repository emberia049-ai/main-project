<!-- SPINE:BEGIN -->
# SPINE Project Governance — main-project

- **Detected Stack:** `laravel-fullstack`
- **Default Role:** `builder` (lifecycle roles: `architect, builder, verifier`)
- **Domain Packs:** `pack.erp_accounting, pack.ops_regional_pk`

## `spn:` Shorthand Trigger (alias: `spine:`)

Whenever a user prompt starts with `spn:` (or `spine:`) in OpenCode, Cursor, Antigravity, Kilo Code, VS Code/Copilot, Codex, Claude Code, Freebuff, ZCode, or DeepAI, automatically run the governed SPINE MCP workflow via `spine-control-plane`:

1. Call `spine.spn.dispatch` (or read `spine://ws/config` and `spine://il/index/status`) to recall `.spine/memory/entries.jsonl`.
2. Run `spine.il.query_impact` on target files before editing.
3. Run `spine.tc.evaluate_assumptions` before high-risk changes.
4. Run `spine.ws.enforce_role_and_gates` and `spine.mc.check_r2p_and_acceptance` before reporting `PASS`.
5. Persist verified engineering decisions via `spine.il.store_memory` into `.spine/memory/entries.jsonl`.
<!-- SPINE:END -->
