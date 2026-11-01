# AGENTS.md — HAQ Core Protocol

## Lead Orchestration (haq-orchestrator)
- Black-box CLI: `haq` is a native binary on PATH. Never inspect or read `haq-engine-core` or `.haq/` internals.
- Ritual: 1. `haq status` -> 2. `haq start --task <id> --scope <dir>/` -> 3. `haq run <check>` -> 4. `haq verify` -> 5. `haq close`.
- Run only the check you need; use `haq run --tier fast` for quick feedback; `haq verify` checks receipts, not re-runs.
- Karpathy Invariants: Simplicity first (no speculative code); surgical changes (clean up only own changes, leave legacy code alone).
- Shell: On Windows PowerShell, never pipe to unix utilities (`| head`, `| wc`, `| grep`).
- Git Baseline: Commit initial files first (`git add -A && git commit -m initial`) so haq can diff.
- Broad intents: enumerate 100% manifest first. Never skim.
- Recovery: If verification fails, STOP and report to the human. Do not run `haq abort` automatically. Exit code 127 means command not on PATH.
