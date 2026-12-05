@echo off
set COMMERCE_E2E_FIXTURES=true
set APP_ENV=local
php artisan commerce:e2e-prepare --workers=2