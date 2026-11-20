# Google Merchant / Search Console anomaly runbook

**Symptom:** Thousands of Japanese product URLs in GSC or Merchant Center not matching real catalog.  
**Phase:** Operational + security; no auto-fix in application code until forensics complete.

## Read-only repo checks (developer)

1. Inspect `public/index.php`, `public/.htaccess` for `eval`, `base64_decode`, user-agent conditionals (`Googlebot`, `Mediapartners-Google`).  
2. Search repo for rogue sitemaps/feeds: `*.xml`, `google*.html`, unexpected PHP under `public/`.  
3. Review `routes/web.php` for catch-all routes serving foreign HTML.

## Server checks (ops)

1. Compare deployed `public/` to git; scan for recently modified PHP.  
2. Review cron jobs and unknown admin users.  
3. Merchant Center: remove fraudulent feeds; reset product data source after cleanup.  
4. GSC: Security Issues + Removals; request review after fix.

## Application hygiene (after clean bill)

1. Canonical product URLs only from `products` + approved maps in sitemap generator.  
2. `robots.txt` / `noindex` on staging.  
3. Do not expose admin or uploader paths without auth.

## Evidence log

Record date, finder, files removed, and GSC/Merchant screenshots under `docs/audit/` when remediation runs.