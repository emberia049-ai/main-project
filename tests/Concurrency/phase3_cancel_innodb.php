<?php

/**
 * Phase 3 InnoDB concurrency receipt: two independent PHP connections race to
 * cancel the same delivered-less order through the real OrderCancellationService,
 * which locks the order row first. Exactly one cancellation must commit and the
 * inventory must be restored exactly once (no double restock on replay).
 */

require __DIR__.'/phase3_provision.php';

$root = dirname(__DIR__, 2);
$port = (int) (getenv('BIGHOUZ_FIXTURE_PORT') ?: 3306);
$admin = new PDO("mysql:host=127.0.0.1;port={$port};charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$identity = $admin->query('SELECT VERSION() AS version, @@port AS port')->fetch(PDO::FETCH_ASSOC);

$suffix = bin2hex(random_bytes(4));
$database = 'bighouz_p3c_'.$suffix;
$username = 'bh_p3c_'.$suffix;
$password = bin2hex(random_bytes(24));
$lockDir = $root.'/.runtime/phase3-cancel/'.bin2hex(random_bytes(4));
if (!is_dir($lockDir) && !mkdir($lockDir, 0777, true) && !is_dir($lockDir)) { fwrite(STDERR, "cannot create lock dir\n"); exit(1); }

$receipt = [
    'status' => 'RUNNING',
    'date_utc' => gmdate('c'),
    'scope' => 'Synthetic double-cancellation (cancel-vs-cancel) concurrency through OrderCancellationService on live local MySQL; no provider calls or production data',
    'server' => $identity,
    'cases' => [],
];
foreach (['app/Services/OrderCancellationService.php', 'tests/Concurrency/phase3_cancel_worker.php', 'tests/Concurrency/phase3_cancel_innodb.php'] as $source) {
    $receipt['source_sha256'][$source] = hash_file('sha256', $root.'/'.$source);
}

function p3cFail(string $message): void { throw new RuntimeException($message); }
function p3cStatus($process): array
{
    try { $s = proc_get_status($process); return ['running' => (bool) $s['running'], 'exitcode' => (int) $s['exitcode']]; }
    catch (\Throwable $e) { return ['running' => false, 'exitcode' => 0]; }
}

try {
    $db = p3pProvision($root, $admin, $database, $username, $password, $port);
    putenv('BIGHOUZ_FIXTURE_DATABASE='.$database);
    putenv('BIGHOUZ_FIXTURE_USER='.$username);
    putenv('BIGHOUZ_FIXTURE_PASSWORD='.$password);
    putenv('BIGHOUZ_FIXTURE_PORT='.$port);

    $now = (new DateTimeImmutable())->format('Y-m-d H:i:s');
    $db->prepare('INSERT INTO users(name,email,user_type,banned,created_at,updated_at) VALUES(?,?,?,?,?,?)')
        ->execute(['Cancel Seller', 'cancel_seller_'.$suffix.'@test.com', 'seller', 0, $now, $now]);
    $sellerId = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO products(name,slug,user_id,added_by,unit_price,approved,published,auction_product,digital,num_of_sale,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute(['Cancel Product', 'cancel-'.$suffix, $sellerId, 'seller', 1000, 1, 1, 0, 0, 1, $now, $now]);
    $productId = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO product_stocks(product_id,variant,sku,price,qty,created_at,updated_at) VALUES(?,?,?,?,?,?,?)')
        ->execute([$productId, '', 'CAN'.$suffix, 1000, 0, $now, $now]);
    $db->prepare('INSERT INTO product_seller_map(product_id,seller_id,source_seller_id,original_skin,store_merchandise_paisa,commercial_stock,imported,is_live,lineage_depth,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$productId, $sellerId, $sellerId, 'CANCEL-SKIN', 100000, 0, 1, 1, 1, $now, $now]);
    $mapId = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO orders(user_id,seller_id,payment_status,delivery_status,payment_type,grand_total,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?)')
        ->execute([$sellerId, $sellerId, 'unpaid', 'pending', 'cash_on_delivery', 1000, $now, $now]);
    $orderId = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO order_details(order_id,seller_id,product_id,quantity,price,payment_status,delivery_status,variation,commercial_stock_consumed,seller_map_id,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$orderId, $sellerId, $productId, 1, 1000, 'unpaid', 'pending', '', 1, $mapId, $now, $now]);

    $engines = $admin->query("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='$database' AND TABLE_NAME IN ('orders','order_details','products','product_stocks','product_seller_map')")->fetchAll(PDO::FETCH_KEY_PAIR);
    $receipt['engines'] = $engines;
    if (array_unique(array_values($engines)) !== ['InnoDB']) { p3cFail('All cancellation fixture tables must use InnoDB.'); }

    $db->beginTransaction();
    $db->query('SELECT id FROM orders WHERE id = '.$orderId.' FOR UPDATE')->fetchAll();
    $children = [];
    foreach ([1, 2] as $slot) {
        $readyFile = $lockDir.'/ready-'.bin2hex(random_bytes(8)).'.json';
        $args = [PHP_BINARY, '-d', 'xdebug.mode=off', '-d', 'allow_url_fopen=0',
            '-d', 'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect',
            __DIR__.'/phase3_cancel_worker.php', 'cancel', (string) $orderId, $readyFile];
        $process = proc_open($args, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, null, ['bypass_shell' => true, 'create_no_window' => true]);
        if (!is_resource($process)) { p3cFail('Could not start contender.'); }
        fclose($pipes[0]); stream_set_blocking($pipes[1], false); stream_set_blocking($pipes[2], false);
        $children[] = ['process' => $process, 'out' => $pipes[1], 'err' => $pipes[2], 'buffer' => '', 'connection' => null, 'ready' => $readyFile];
    }

    $waiting = 0;
    $deadline = microtime(true) + 15;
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
        p3cFail('Both contenders did not reach the InnoDB lock barrier: '.json_encode(['waiting' => $waiting, 'connections' => $ids]));
    }
    $db->commit();

    $results = [];
    foreach ($children as &$child) {
        $deadline = microtime(true) + 25;
        do {
            $status = p3cStatus($child['process']);
            if (!$status['running']) { break; }
            usleep(10000);
        } while (microtime(true) < $deadline);
        if ($status['running']) { p3cFail('Contender exceeded its bounded deadline.'); }
        $child['buffer'] .= stream_get_contents($child['out']);
        $stderr = stream_get_contents($child['err']);
        $lines = array_filter(explode("\n", trim($child['buffer'])));
        $last = json_decode(end($lines), true);
        if ($status['exitcode'] !== 0 || ($last['result'] ?? 'error') === 'error') { p3cFail('Contender failure: '.$stderr.' '.json_encode($last)); }
        $results[] = $last;
    }
    unset($child);

    $cancelled = count(array_filter($results, fn ($r) => $r['result'] === 'cancelled'));
    $replay = count(array_filter($results, fn ($r) => $r['result'] === 'replay'));
    $stockQty = (int) $db->query('SELECT qty FROM product_stocks WHERE product_id='.$productId)->fetchColumn();
    $pool = (int) $db->query('SELECT commercial_stock FROM product_seller_map WHERE id='.$mapId)->fetchColumn();
    $orderStatus = $db->query('SELECT delivery_status FROM orders WHERE id='.$orderId)->fetchColumn();
    if ($cancelled !== 1) { p3cFail('Exactly one cancellation must commit.'); }
    if ($replay !== 1) { p3cFail('The second cancellation must be a no-op replay.'); }
    if ($stockQty !== 1) { p3cFail('Physical stock must be restored exactly once.'); }
    if ($pool !== 1) { p3cFail('Seller pool must be restored exactly once.'); }
    if ($orderStatus !== 'cancelled') { p3cFail('Order must end cancelled.'); }

    $receipt['cases']['cancel_vs_cancel'] = [
        'status' => 'PASS',
        'simultaneous_innodb_waiters' => $waiting,
        'connection_ids' => array_values($ids),
        'results' => $results,
        'restored_stock_qty' => $stockQty,
        'restored_pool' => $pool,
        'order_delivery_status' => $orderStatus,
        'assertions' => ['exactly_one_commit' => true, 'exactly_one_replay' => true, 'stock_restored_once' => true, 'pool_restored_once' => true, 'order_cancelled' => true],
    ];
    $receipt['status'] = 'PASS';
} catch (Throwable $e) {
    $receipt['status'] = 'FAIL';
    $receipt['error'] = $e->getMessage();
} finally {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    if (isset($children)) {
        foreach ($children as $child) {
            if (p3cStatus($child['process'])['running']) { @proc_terminate($child['process']); }
            @fclose($child['out']); @fclose($child['err']); @proc_close($child['process']);
            if (is_file($child['ready'])) { @unlink($child['ready']); }
        }
    }
    $admin->exec("DROP DATABASE IF EXISTS `$database`");
    $admin->exec("DROP USER IF EXISTS '$username'@'localhost'");
    $receipt['fixture_database_and_user_removed'] = true;
    $receipt['finished_at_utc'] = gmdate('c');
    @rmdir($lockDir);
    file_put_contents($root.'/docs/implementation/proof/phase3_innodb_cancel_vs_cancel_receipt.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    echo json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
}
exit($receipt['status'] === 'PASS' ? 0 : 1);
