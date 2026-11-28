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

Remove-Item -Force public/hot -ErrorAction SilentlyContinue
$env:COMMERCE_E2E_FIXTURES = '1'
npm run test:e2e
exit $LASTEXITCODE