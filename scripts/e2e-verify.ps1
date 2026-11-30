#Requires -Version 5.1
param(
    [string]$ProjectRoot = (Split-Path -Parent $PSScriptRoot)
)

Set-Location $ProjectRoot

$mysqlUp = $false
try {
    $tcp = New-Object System.Net.Sockets.TcpClient
    $tcp.Connect('127.0.0.1', 3306)
    $mysqlUp = $tcp.Connected
    $tcp.Close()
} catch {
    $mysqlUp = $false
}

if (-not $mysqlUp) {
    Write-Error "MySQL is not accepting connections on 127.0.0.1:3306. Start WAMP/MySQL (e.g. wampmysqld64) and retry."
    exit 2
}

Get-NetTCPConnection -LocalPort 8000 -ErrorAction SilentlyContinue | ForEach-Object {
    if ($_.OwningProcess -gt 0) {
        Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue
    }
}

php artisan route:clear | Out-Null
php artisan route:cache | Out-Null
if ($LASTEXITCODE -ne 0) {
    Write-Error "route:cache failed. Fix duplicate route names before E2E."
    exit 3
}

Remove-Item -Force public/hot -ErrorAction SilentlyContinue
$env:COMMERCE_E2E_FIXTURES = '1'
npm run test:e2e
exit $LASTEXITCODE