# Bighouz Project Rules

These instructions govern work in this repository. Follow them together with the user's latest request. Do not replace an approved requirement with an assumption, or turn a proposal into a commitment.

## Tooling note

Use the repository's normal commands directly. Do not add mandatory workflow-specific CLIs, configuration, hooks, or state files.
Do not install, run, or restore HAQ (`haq` CLI, `haq.toml`, `.haq` state, or HAQ mission rituals) in this repository. Follow these repository rules and the user's current task directly.

## 1. Mission and scope discipline

- Before editing, state the user outcome, affected requirements/decisions, allowed paths, expected behavior, and verification evidence.
- Broad audit/planning requests require a complete relevant source manifest before conclusions. The current manifest is `docs/audit/BIGHOUZ_SOURCE_MANIFEST_2026-12-02.csv`. Update it when new authoritative sources enter the review.
- Map implementation work to stable `BGH-BR-*` IDs, accepted decision IDs, flow/FRS contracts, and acceptance cases. If no requirement authorizes the feature, do not add it as scope creep.
- Keep Phase 1 and Phase 2 separate. Shopify/WordPress integrations, AI assistants and ERP/CRM are deferred unless an accountable owner explicitly approves them.
- Work in small phases that can be reviewed and independently verified. Do not combine unrelated redesign, cleanup, dependency changes, schema work and business logic in one change.
- If a requirement is ambiguous, record the ambiguity, business impact, owner and safe behavior. When the user delegates judgment, record a bounded working recommendation and its rationale; do not represent it as formal company approval or invent factual money, legal/tax, provider, warranty, privacy-retention or service-area values.
- Do not create new goals, timers, reminders, scheduled work, external communications, deployments, release approvals, or production mutations unless the user separately requests and authorizes them.

## 2. Sources of truth and conflict handling

Use sources in this order for their respective authority:

1. Explicit current user/business-owner decision recorded with owner and date, including an explicit delegation to make a clearly labeled working decision.
2. BRD v0.20 and its v0.20 decision and requirements registers for baseline adoption.
3. Accepted decision documents and approved updates to those registers.
4. The Master Technical Requirements PDF for technical intent and its embedded transcript. Its examples, historical findings and suggested code do not prove the current implementation or grant approval.
5. Planning Pack v0.1 for proposed contracts and work plans. Its OPEN questions and proposal statuses stay open until approved.
6. Current source code, current tests, dated execution receipts and operational/provider evidence for what is actually implemented and verified.
7. Earlier comparison reports and technical guides as dated historical evidence only.

When sources conflict, preserve both claims with dates, identify the owner who can resolve the decision or the check that can resolve the fact, and mark status `CONFLICTING`, `OPEN`, or `UNVERIFIED`. Never silently choose the claim that makes work appear more complete.

Record user-delegated working decisions separately from named-company approvals, legal/provider evidence and implementation verification. A user may authorize a conservative working policy without supplying the missing factual values needed to activate it.

## 3. Required status vocabulary

Track these independently for every requirement:

- **Adoption:** approved, proposed, rejected, deferred, or open.
- **Implementation:** absent, partial, implemented, or conflicting.
- **Verification:** not run, failed, passed with linked receipt, or blocked.
- **Operations:** not assessed, unverified, ready with evidence, or failed.
- **External dependency:** not applicable with reason, open, or verified with dated evidence.

Source presence, route names, migrations, test names, screenshots, historical test summaries, wallet rows, and document coverage are not standalone acceptance proof. Do not claim a percentage complete unless it uses an agreed denominator, explicit weighting, requirement states, and evidence links.

## 4. No-drift engineering rules

- Do not change business behavior beyond the linked accepted requirement. Do not add invented pages, controls, badges, reports, endpoints, integrations, database fields, abstractions or dependencies.
- Preserve existing behavior relied on by callers except where the accepted requirement explicitly changes it. Check all entry points and old records before modifying a shared service.
- Prefer the smallest readable change in the existing domain boundary. Avoid speculative frameworks, parallel services, duplicate sources of truth and broad refactors.
- Keep UI copy specific to a real decision or action. Do not add decorative labels, filler dashboards or developer-facing implementation language to customer screens.
- Preserve the dirty working tree. Never use destructive reset/clean/restore/revert/delete operations as routine cleanup. Identify user-owned and generated files before any change.
- Never copy a PDF sample migration or historical code patch directly into the application. Inspect current schema, tracked history, existing migrations and service behavior first.
- Do not claim that patent language certifies legal scope, technical uniqueness, product authenticity, escrow custody, payment capability, or compliance.

## 5. Commerce invariants

- Canonical product facts and seller commercial offers are different records and authorities. Preserve the exact seller offer and lineage selected by the buyer.
- Admin quality approval remains distinct from commission configuration. A commission-mode change does not bypass catalog review.
- Validate SKIN/D-SKIN to the exact permitted listing chain at import, storefront, cart, order, refund and settlement boundaries. Preserve historical token compatibility during migrations.
- Client input, a method label, redirect, screenshot, or unverified callback never establishes payment. Verify authenticated event, gateway, account, reference, order, currency and amount.
- Order, stock, payment, earning, refund and payout transitions require explicit authorization, transaction, idempotency, retry and unknown-result behavior.
- Keep order-line identity, merchant, source, price, quantity, discount, tax, shipping, currency, commission and lineage snapshots stable for historical review.
- Calculate monetary amounts with integer minor units or a documented owner-approved decimal policy. Test independently calculated expected values and conservation across beneficiaries.
- COD collection/remittance, payment confirmation, seller earning, refunds, seller payout and courier payout are separate business events. Do not write one flow as an accidental side effect of another.
- A claim is not a refund. A requested payout is not a bank payment. A ledger row alone is not provider settlement or legal escrow.

## 6. Full-surface completion standard

For every affected flow, inspect and verify applicable layers:

- **Frontend:** role-specific routes/pages, responsive layout, truthful states, validation, keyboard/focus, accessibility, translations, privacy-safe props, deep links, built asset manifest, Blade/Inertia parity.
- **Backend:** route inventory, middleware, policies/scoped queries, validation, state machines, transaction boundaries, error recovery, logs, rate limits and jobs.
- **API/integrations:** authentication, versioning, schema, idempotency, authorization, signature verification, correlation, retries, replay and backward compatibility.
- **Database:** ownership keys, indexes/constraints, numeric precision, migration from empty and representative existing data, locking, backfill, rollback/forward recovery, backup and restore.
- **Money:** charge/discount/tax/shipping/commission/refund/reserve/payout conservation and reconciliation across all entry points.
- **Catalog/SKIN:** evidence provenance, review, seller rights, offer identity, parent permissions, cycle/revocation, snapshot integrity and legacy token compatibility.
- **SEO:** canonical/index policy, metadata, sitemap/feed, structured data accuracy, 404/410, duplicate pages, cache/privacy, verified search recovery.
- **Security/privacy:** object access, privilege boundaries, CSRF/XSS/SQLi/SSRF/upload/webhook risks, secret handling, audit logs, abuse controls and incident recovery.
- **Operations:** deploy/rollback, queues, alerts, reconciliation, restore drills, provider support, ownership, customer communications, staffing and service commitments.

Mark checks `NOT APPLICABLE` only with a reason. Record every skipped or failing check. Do not claim accessibility, SEO, security or production readiness without the relevant executed evidence.

## 7. Phase and review gates

1. Define one phase objective, requirement IDs, out-of-scope items, assumptions, owners, paths and exit criteria.
2. Inspect route and call chains, shared callers, data history, current local changes and test harness. Record the before state.
3. Write acceptance cases before implementation where behavior changes. Include negative authorization, invalid state, duplicate/replay, failure/retry and concurrency where applicable.
4. Implement only the approved slice and required tests. Avoid unrelated format churn and opportunistic cleanup.
5. Run the narrowest relevant checks first, then the agreed integration/full release gate. Use a disposable database and external-service fakes/sandboxes.
6. Review the diff for scope leakage, accidental generated files, secret/data exposure, migrations, backward compatibility and remaining work.
7. Record exact commit/tree identity, environment, command, exit result, counts, evidence paths, untested cases and rollback procedure.
8. A phase is complete only when mandatory exit checks pass or an accountable owner explicitly approves a documented deferral. A test failure is not waived by summary prose.

## 8. Security and external action boundaries

- Never read, print, copy or commit `.env`, private keys, passwords, production credentials, customer data or database dumps for a documentation task.
- Do not contact a client/provider, send email, change GSC/Merchant Center/payment accounts, deploy, migrate a production database, rotate credentials, delete live records, or activate a payment method without explicit authorization and a reviewed owner runbook.
- For incident response, preserve evidence and backups first. Separate confirmed facts, hypotheses, containment, remediation and recovery validation.
- Keep report manifests free of secrets, private data and credential filenames/content.

## 9. Durable project memory

Before work, read `docs/project-brain/README.md`, `CURRENT_STATE.md`, `PROJECT_RULES.md`, and `DECISIONS.md`, plus relevant audit and domain docs. Update these only when verified state or approved decisions change. Date new claims and keep links to evidence. The project brain summarizes; it does not supersede BRD, decision registers or code.

## 10. Required delivery summary

For every completed phase, report the concrete change, requirement IDs, files, checks actually run and results, unresolved decisions, known gaps, migration/deployment impact and remaining phases. State clearly when verification was not run. Never present planned work as finished.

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
