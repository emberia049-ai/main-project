param([string]$MySqlBin = 'F:\wamp64\bin\mysql\mysql9.1.0\bin', [ValidateSet('address','refund','refund_allowance','wallet','earning','stock')][string]$Suite = 'address')

$ErrorActionPreference = 'Stop'
$projectRoot = [System.IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..\..'))
$fixtureRoot = Join-Path $projectRoot '.runtime\address-innodb-20261025'
$receiptName = switch ($Suite) { 'stock' { '17_innodb_checkout_stock_receipt.json' }; 'earning' { '16_innodb_delivery_earning_receipt.json' }; 'wallet' { '14_innodb_wallet_receipt.json' }; 'refund_allowance' { '08_innodb_refund_allowance_receipt.json' }; 'refund' { '07_innodb_refund_receipt.json' }; default { '06_innodb_address_receipt.json' } }
$receiptPath = Join-Path $projectRoot ('docs\implementation\proof\' + $receiptName)
$proofScript = 'tests/Concurrency/' + $Suite + '_innodb.php'
$mysqld = Join-Path $MySqlBin 'mysqld.exe'
$mysql = Join-Path $MySqlBin 'mysql.exe'
$mysqladmin = Join-Path $MySqlBin 'mysqladmin.exe'
foreach ($binary in @($mysqld, $mysql, $mysqladmin)) {
    if (!(Test-Path -LiteralPath $binary -PathType Leaf)) { throw "Missing fixture binary: $binary" }
}
if (Test-Path -LiteralPath $fixtureRoot) { throw 'Fixture directory exists; refusing to reuse existing data.' }
$listener = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Loopback, 13317)
try { $listener.Start() } finally { $listener.Stop() }
New-Item -ItemType Directory -Path $fixtureRoot -Force | Out-Null
$normalizedFixture = $fixtureRoot.Replace('\', '/')
$baseDir = (Split-Path $MySqlBin -Parent).Replace('\', '/')
$ownedServer = $false
$serverStarted = $false
$serverStopped = $false
$dataRemoved = $false
$proofRan = $false
$proofExit = 1
try {
    & $mysqld --no-defaults --initialize-insecure "--basedir=$baseDir" "--datadir=$normalizedFixture" --console
    if ($LASTEXITCODE -ne 0) { throw 'Disposable initialization failed.' }
    $serverArgs = @('--no-defaults', "--basedir=$baseDir", "--datadir=$normalizedFixture", '--port=13317', '--bind-address=127.0.0.1', '--mysqlx=0', '--skip-log-bin', '--innodb-buffer-pool-size=64M', "--log-error=$normalizedFixture/server.err", "--pid-file=$normalizedFixture/server.pid")
    $serverProcess = Start-Process -FilePath $mysqld -ArgumentList $serverArgs -WindowStyle Hidden -PassThru
    $serverStarted = $true
    $deadline = [DateTime]::UtcNow.AddSeconds(15)
    do {
        # Connection refusal is expected while the disposable server starts. Do not let
        # PowerShell's native stderr promotion abort the readiness loop on the first probe.
        $previousPreference = $ErrorActionPreference
        try {
            $ErrorActionPreference = 'SilentlyContinue'
            $reportedDir = & $mysql --no-defaults --host=127.0.0.1 --port=13317 --user=root --connect-timeout=1 --batch --raw --skip-column-names '--execute=SELECT @@datadir;' 2>$null
            $probeExit = $LASTEXITCODE
        } finally {
            $ErrorActionPreference = $previousPreference
        }
        if ($probeExit -eq 0) {
            if ($reportedDir.Trim().Replace('\', '/').TrimEnd('/') -ine $normalizedFixture) { throw 'Port belongs to another server; refusing access.' }
            $ownedServer = $true
            break
        }
        Start-Sleep -Milliseconds 100
    } while ([DateTime]::UtcNow -lt $deadline)
    if (!$ownedServer) { throw 'Disposable server did not become ready; refusing unverified access.' }
    Push-Location $projectRoot
    try {
        $proofRan = $true
        & php -d xdebug.mode=off -d allow_url_fopen=0 -d 'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect' $proofScript
        $proofExit = $LASTEXITCODE
    } finally { Pop-Location }
} finally {
    if ($ownedServer) {
        $reportedDir = & $mysql --no-defaults --host=127.0.0.1 --port=13317 --user=root --batch --raw --skip-column-names '--execute=SELECT @@datadir;'
        if ($LASTEXITCODE -ne 0 -or $reportedDir.Trim().Replace('\', '/').TrimEnd('/') -ine $normalizedFixture) { throw 'Server identity changed; refusing shutdown or directory removal.' }
        & $mysqladmin --no-defaults --host=127.0.0.1 --port=13317 --user=root shutdown
        if ($LASTEXITCODE -ne 0) { throw 'Disposable shutdown failed; preserving data directory.' }
        Wait-Process -Id $serverProcess.Id -Timeout 10 -ErrorAction SilentlyContinue
        $serverStopped = $true
    }
    if (!$serverStarted -or $serverStopped) {
        $resolved = (Resolve-Path -LiteralPath $fixtureRoot).Path
        $expectedParent = [System.IO.Path]::GetFullPath((Join-Path $projectRoot '.runtime'))
        if ((Split-Path $resolved -Parent) -ine $expectedParent -or (Split-Path $resolved -Leaf) -ne 'address-innodb-20261025' -or ((Get-Item -LiteralPath $resolved).Attributes -band [System.IO.FileAttributes]::ReparsePoint)) { throw 'Unsafe cleanup target; refusing removal.' }
        Remove-Item -LiteralPath $resolved -Recurse -Force
        $dataRemoved = $true
    }
    if ($proofRan -and (Test-Path -LiteralPath $receiptPath)) {
        $receipt = Get-Content -LiteralPath $receiptPath -Raw | ConvertFrom-Json
        $receipt | Add-Member -NotePropertyName cleanup -NotePropertyValue @{server_stopped=$serverStopped;data_directory_removed=$dataRemoved} -Force
        $receipt | ConvertTo-Json -Depth 15 | Set-Content -LiteralPath $receiptPath -Encoding utf8
    }
}
exit $proofExit
