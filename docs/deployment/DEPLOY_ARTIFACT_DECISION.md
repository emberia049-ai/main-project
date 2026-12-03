# Deploy artifact decision

**Date:** 2026-11-23  
**Status:** decision recorded, not executed  
**Scope:** repository boundary only. No Laravel skeleton commit, no remote, no CI.

## Current artifact

The only deployable artifact today is **this working tree** on this machine (`G:\.web-projects\naveed-bhi\main-project`, branch `master`).

A server that receives only `git clone` of `master` cannot boot Laravel. Verified by `git ls-files`: `artisan`, `bootstrap/app.php`, `public/index.php`, and `config/app.php` are not tracked. `git remote -v` printed no remotes.

## Why a clean clone does not boot

`master` tracks application code, some `public` assets, docs, tests, routes, and a small set of migrations (including `database/migrations/2026_11_11_140000_add_seller_map_commercial_prices.php`). It does not track the Laravel entrypoint, the bootstrap directory, most of `config/`, or the base schema. Those files exist only in the working tree.

## Secret risk before this ignore file

The root `.gitignore` was empty and untracked. `.env`, `.env.testing`, `bighouz_db_full.sql`, `bighouz_db_schema.sql`, `shop.sql`, `vendor/`, `node_modules/`, and `temp/` sat beside the app. A blanket `git add` of the worktree would have committed secrets and database dumps. That add was not run.

## Future target

Git is the intended deploy source, after a human-reviewed commit boundary.

CI and deployment automation must stay off until a clean clone boots (`php artisan` can start using a local `.env` that is not in git).

## What a later commit must include to boot

A future, reviewed commit of the skeleton only. Not this task.

- `artisan`
- `bootstrap/` except cached PHP (`bootstrap/cache/*.php` stays ignored)
- `config/*.php` (these read environment variables; they are not a place for live secrets)
- `public/index.php` and the other public entry files the app needs
- the base schema path the human chooses: ordered migrations, not a customer database dump
- this `.gitignore` and `.env.example`

## What must never be committed

- `.env`, `.env.testing`, and any `.env.*` except `.env.example`
- `*.sql`, `*.sql.gz`, `*.dump`, plus the local dump trees `db/` and `sqlupdates/`
- `vendor/`, `node_modules/`, `temp/`
- `storage/logs/`, framework cache, sessions, compiled views, and `storage/app/private/`
- `public/uploads/`, `public/storage/`, `public/logs/`, and `public/hot`
- IDE caches (`.idea/`, `.vscode/`, `.cursor/`, `.zcode/`, `.gemini/`)

`public/build` is not ignored. It holds the Vite production manifest already used by the storefront. Do not delete it as part of ignore cleanup.

## Explicitly not done here

No skeleton files were added to the index. No remote was created. No CI config was added. No migration was applied.
