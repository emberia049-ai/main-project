<?php

/**
 * Phase 3 InnoDB concurrency receipt: two independent PHP connections race for the
 * last physical variant unit through the shared CheckoutStock::reserve service.
 *
 * Runs against the live local MySQL on 127.0.0.1:3306 (override with BIGHOUZ_FIXTURE_PORT).
 * Creates a disposable database and user, proves all fixture tables are InnoDB,
 * then removes the database and user. No provider calls, no production data.
 */

require __DIR__.'/phase3_fixture_bootstrap.php';

$root = dirname(__DIR__, 2);
$port = (int) (getenv('BIGHOUZ_FIXTURE_PORT') ?: 3306);
$dsnAdmin = "mysql:host=127.0.0.1;port={$port};charset=utf8mb4";
$admin = new PDO($dsnAdmin, 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$identity = $admin->query('SELECT VERSION() AS version, @@port AS port')->fetch(PDO::FETCH_ASSOC);

$suffix = bin2hex(random_bytes(4));
$database = 'bighouz_p3c_'.$suffix;
$username = 'bh_p3c_'.$suffix;
$password = bin2hex(random_bytes(24));
$lockDir = $root.'/.runtime/phase3-lock/'.bin2hex(random_bytes(4));
if (!is_dir($lockDir) && !mkdir($lockDir, 0777, true) && !is_dir($lockDir)) {
    fwrite(STDERR, "cannot create lock dir\n");
    exit(1);
}

$receipt = [
    'status' => 'RUNNING',
    'date_utc' => gmdate('c'),
    'scope' => 'Synthetic checkout last-unit reservation concurrency through shared CheckoutStock service on live local MySQL; no provider calls or production data',
    'server' => $identity,
    'cases' => [],
];
foreach (['app/Services/CheckoutStock.php', 'app/Models/Product.php', 'app/Models/ProductStock.php', 'tests/Concurrency/phase3_stock_worker.php', 'tests/Concurrency/phase3_innodb.php'] as $source) {
    $receipt['source_sha256'][$source] = hash_file('sha256', $root.'/'.$source);
}

function p3Fail(string $message): void { throw new RuntimeException($message); }

try {
    $admin->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4");
    $admin->exec("CREATE USER '$username'@'localhost' IDENTIFIED BY '$password'");
    $admin->exec("GRANT ALL ON `$database`.* TO '$username'@'localhost'");
    putenv('BIGHOUZ_FIXTURE_DATABASE='.$database);
    putenv('BIGHOUZ_FIXTURE_USER='.$username);
    putenv('BIGHOUZ_FIXTURE_PASSWORD='.$password);
    putenv('BIGHOUZ_FIXTURE_PORT='.$port);

    $db = new PDO("mysql:host=127.0.0.1;port={$port};dbname={$database}", $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE products(id BIGINT UNSIGNED PRIMARY KEY, name VARCHAR(255), digital TINYINT NOT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL) ENGINE=InnoDB');
    $db->exec('CREATE TABLE product_stocks(id BIGINT UNSIGNED PRIMARY KEY, product_id BIGINT UNSIGNED NOT NULL, variant VARCHAR(255), qty INT NOT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX(product_id, variant)) ENGINE=InnoDB');
    $db->exec('CREATE TABLE order_markers(id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB');
    $db->exec("INSERT INTO products(id,name,digital,created_at,updated_at) VALUES(1,'Last unit',0,UTC_TIMESTAMP(),UTC_TIMESTAMP())");
    $db->exec("INSERT INTO product_stocks(id,product_id,variant,qty,created_at,updated_at) VALUES(11,1,'A',1,UTC_TIMESTAMP(),UTC_TIMESTAMP())");

    $engines = $admin->query("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='$database'")->fetchAll(PDO::FETCH_KEY_PAIR);
    if (count($engines) !== 3 || array_unique(array_values($engines)) !== ['InnoDB']) {
        p3Fail('All stock fixture tables must use InnoDB.');
    }
    $receipt['engines'] = $engines;

    // Hold an InnoDB lock on the row both contenders need, then release them together.
    $db->beginTransaction();
    $db->query('SELECT id FROM product_stocks WHERE id = 11 FOR UPDATE')->fetchAll();
    $children = [];
    foreach ([['reserve|1001', 10], ['reserve|1002', 20]] as [$operation, $owner]) {
        $readyFile = $lockDir.'/ready-'.bin2hex(random_bytes(8)).'.json';
        $args = [PHP_BINARY, '-d', 'xdebug.mode=off', '-d', 'allow_url_fopen=0',
            '-d', 'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect',
            __DIR__.'/phase3_stock_worker.php', $operation, (string) $owner, '11', $readyFile];
        $process = proc_open($args, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, null, ['bypass_shell' => true, 'create_no_window' => true]);
        if (!is_resource($process)) { p3Fail('Could not start independent PHP contender.'); }
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $children[] = ['process' => $process, 'out' => $pipes[1], 'err' => $pipes[2], 'buffer' => '', 'connection' => null, 'ready' => $readyFile];
    }

    $waiting = 0;
    $deadline = microtime(true) + 10;
    do {
        foreach ($children as &$child) {
            if ($child['connection'] === null && is_file($child['ready'])) {
                $first = json_decode(file_get_contents($child['ready']), true);
                $child['connection'] = $first['connection_id'] ?? null;
            }
        }
        unset($child);
        $ids = array_filter(array_column($children, 'connection'));
        if (count($ids) === 2) {
            $waiting = (int) $admin->query("SELECT COUNT(DISTINCT t.PROCESSLIST_ID) FROM performance_schema.data_locks l JOIN performance_schema.threads t ON t.THREAD_ID=l.THREAD_ID WHERE l.LOCK_STATUS='WAITING' AND t.PROCESSLIST_ID IN (".implode(',', $ids).')')->fetchColumn();
            if ($waiting === 2) { break; }
        }
        usleep(10000);
    } while (microtime(true) < $deadline);

    if (count($ids) !== 2 || count(array_unique($ids)) !== 2 || $waiting !== 2) {
        $diagnostics = $admin->query('SELECT ID,COMMAND,STATE,INFO FROM information_schema.PROCESSLIST')->fetchAll(PDO::FETCH_ASSOC);
        p3Fail('Both independent contenders did not reach the InnoDB lock barrier: '.json_encode(['waiting' => $waiting, 'connections' => $ids, 'processlist' => $diagnostics]));
    }
    $db->commit();

    $results = [];
    foreach ($children as &$child) {
        $deadline = microtime(true) + 20;
        do {
            $status = proc_get_status($child['process']);
            if (!$status['running']) { break; }
            usleep(10000);
        } while (microtime(true) < $deadline);
        if ($status['running']) { p3Fail('Contender exceeded its bounded deadline.'); }
        $child['buffer'] .= stream_get_contents($child['out']);
        $stderr = stream_get_contents($child['err']);
        $lines = array_filter(explode("\n", trim($child['buffer'])));
        $last = json_decode(end($lines), true);
        if ($status['exitcode'] !== 0 || ($last['result'] ?? 'error') === 'error') {
            p3Fail('Contender failure: '.$stderr.' '.json_encode($last));
        }
        $results[] = $last;
    }
    unset($child);

    $okCount = count(array_filter($results, fn ($r) => $r['result'] === 'ok'));
    $deniedCount = count(array_filter($results, fn ($r) => $r['result'] === 'denied'));
    $remaining = (int) $db->query('SELECT qty FROM product_stocks WHERE id=11')->fetchColumn();
    $markers = (int) $db->query('SELECT COUNT(*) FROM order_markers')->fetchColumn();
    if ($okCount !== 1) { p3Fail('Last unit did not admit exactly one checkout.'); }
    if ($deniedCount !== 1) { p3Fail('Losing checkout was not denied.'); }
    if ($remaining !== 0) { p3Fail('Stock was oversold or not reserved.'); }
    if ($markers !== 1) { p3Fail('Losing checkout left partial order writes.'); }

    $receipt['cases']['concurrent_last_unit'] = [
        'status' => 'PASS',
        'simultaneous_innodb_waiters' => $waiting,
        'connection_ids' => array_values($ids),
        'results' => $results,
        'remaining_qty' => $remaining,
        'order_markers' => $markers,
        'assertions' => [
            'exactly_one_ok' => true,
            'exactly_one_denied' => true,
            'no_oversell' => true,
            'single_marker' => true,
        ],
    ];
    $receipt['status'] = 'PASS';
} catch (Throwable $e) {
    $receipt['status'] = 'FAIL';
    $receipt['error'] = $e->getMessage();
} finally {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    if (isset($children)) {
        foreach ($children as $child) {
            if (proc_get_status($child['process'])['running']) { proc_terminate($child['process']); }
            fclose($child['out']);
            fclose($child['err']);
            proc_close($child['process']);
            if (is_file($child['ready'])) { unlink($child['ready']); }
        }
    }
    $admin->exec("DROP DATABASE IF EXISTS `$database`");
    $admin->exec("DROP USER IF EXISTS '$username'@'localhost'");
    $receipt['fixture_database_and_user_removed'] = true;
    $receipt['finished_at_utc'] = gmdate('c');
    @rmdir($lockDir);
    $path = $root.'/docs/implementation/proof/phase3_innodb_checkout_last_unit_receipt.json';
    file_put_contents($path, json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    echo json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
}
exit($receipt['status'] === 'PASS' ? 0 : 1);
