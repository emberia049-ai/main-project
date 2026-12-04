<?php

/**
 * Phase 3 InnoDB concurrency receipt: two independent PHP connections race for the
 * last seller-offer commercial-stock unit through the real CustomerCheckout::place
 * service, which locks product rows before seller-map rows.
 *
 * Creates a disposable database, applies the tracked migrations, creates the
 * legacy product_stocks table (no tracked migration), seeds a minimal order, then
 * races two customers. Cleans up the database and user afterwards. No provider
 * calls, no production data.
 */

require __DIR__.'/phase3_fixture_bootstrap.php';

$root = dirname(__DIR__, 2);
$port = (int) (getenv('BIGHOUZ_FIXTURE_PORT') ?: 3306);
$admin = new PDO("mysql:host=127.0.0.1;port={$port};charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$identity = $admin->query('SELECT VERSION() AS version, @@port AS port')->fetch(PDO::FETCH_ASSOC);

$suffix = bin2hex(random_bytes(4));
$database = 'bighouz_p3c_'.$suffix;
$username = 'bh_p3c_'.$suffix;
$password = bin2hex(random_bytes(24));
$lockDir = $root.'/.runtime/phase3-pool/'.bin2hex(random_bytes(4));
if (!is_dir($lockDir) && !mkdir($lockDir, 0777, true) && !is_dir($lockDir)) { fwrite(STDERR, "cannot create lock dir\n"); exit(1); }

$receipt = [
    'status' => 'RUNNING',
    'date_utc' => gmdate('c'),
    'scope' => 'Synthetic seller commercial-pool last-unit reservation concurrency through CustomerCheckout::place on live local MySQL; no provider calls or production data',
    'server' => $identity,
    'cases' => [],
];
foreach (['app/Services/CustomerCheckout.php', 'app/Models/ProductSellerMap.php', 'tests/Concurrency/phase3_pool_worker.php', 'tests/Concurrency/phase3_pool_innodb.php'] as $source) {
    $receipt['source_sha256'][$source] = hash_file('sha256', $root.'/'.$source);
}

function p3pFail(string $message): void { throw new RuntimeException($message); }

function p3pStatus($process): array
{
    try {
        $status = proc_get_status($process);
        return ['running' => (bool) $status['running'], 'exitcode' => (int) $status['exitcode']];
    } catch (\Throwable $e) {
        return ['running' => false, 'exitcode' => 0];
    }
}

function p3pArtisan(string $root, array $env, array $args): void
{
    $cmd = array_merge([PHP_BINARY, $root.'/artisan'], $args);
    $process = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env, ['bypass_shell' => true]);
    if (!is_resource($process)) { p3pFail('Could not start artisan.'); }
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    $code = proc_close($process);
    if ($code !== 0) { p3pFail('artisan '.implode(' ', $args).' failed: '.$out.' '.$err); }
}

try {
    $admin->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $admin->exec("CREATE USER '$username'@'localhost' IDENTIFIED BY '$password'");
    $admin->exec("GRANT ALL ON `$database`.* TO '$username'@'localhost'");
    putenv('BIGHOUZ_FIXTURE_DATABASE='.$database);
    putenv('BIGHOUZ_FIXTURE_USER='.$username);
    putenv('BIGHOUZ_FIXTURE_PASSWORD='.$password);
    putenv('BIGHOUZ_FIXTURE_PORT='.$port);

    $env = getenv();
    $env['DB_CONNECTION'] = 'mysql';
    $env['DB_HOST'] = '127.0.0.1';
    $env['DB_PORT'] = (string) $port;
    $env['DB_DATABASE'] = $database;
    $env['DB_USERNAME'] = $username;
    $env['DB_PASSWORD'] = $password;
    $env['APP_ENV'] = 'testing';
    p3pArtisan($root, $env, ['migrate', '--force', '--no-interaction']);

    $db = new PDO("mysql:host=127.0.0.1;port={$port};dbname={$database}", $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE IF NOT EXISTS product_stocks(id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT, product_id BIGINT UNSIGNED NOT NULL, variant VARCHAR(255) NULL, sku VARCHAR(255) NULL, price DECIMAL(19,2) NULL, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX(product_id, variant)) ENGINE=InnoDB');
    // The tracked migrations use the legacy MyISAM default; the race requires row locks.
    foreach (['products', 'product_seller_map', 'carts', 'orders', 'combined_orders', 'order_details'] as $table) {
        $db->exec("ALTER TABLE `$table` ENGINE=InnoDB");
    }
    // The tracked migrations are stricter than the legacy dump: give NOT NULL
    // columns safe defaults so place() may insert without legacy-only fields.
    foreach (['orders', 'combined_orders', 'order_details', 'carts', 'products', 'product_seller_map'] as $table) {
        $columns = $db->query("SELECT COLUMN_NAME, DATA_TYPE, COLUMN_DEFAULT, IS_NULLABLE, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='".$table."'")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($columns as $column) {
            if ($column['IS_NULLABLE'] === 'YES' || $column['EXTRA'] === 'auto_increment' || $column['COLUMN_DEFAULT'] !== null) { continue; }
            $type = strtolower($column['DATA_TYPE']);
            if (in_array($type, ['text', 'blob', 'tinytext', 'mediumtext', 'longtext', 'tinyblob', 'mediumblob', 'longblob', 'json', 'geometry', 'date', 'time', 'year'], true)) { continue; }
            if (in_array($type, ['timestamp', 'datetime'], true)) {
                $default = '(CURRENT_TIMESTAMP)';
            } elseif (in_array($type, ['int', 'bigint', 'smallint', 'tinyint', 'mediumint', 'decimal', 'double', 'float'], true)) {
                $default = '0';
            } else {
                $default = "''";
            }
            $db->exec("ALTER TABLE `{$table}` ALTER COLUMN `{$column['COLUMN_NAME']}` SET DEFAULT {$default}");
        }
    }

    $now = (new DateTimeImmutable())->format('Y-m-d H:i:s');
    $sellerId = (int) $db->query("SELECT id FROM users WHERE user_type='seller' LIMIT 1")->fetchColumn();
    // Seed a seller if none exists.
    if (!$sellerId) {
        $db->prepare('INSERT INTO users(name,email,user_type,banned,created_at,updated_at) VALUES(?,?,?,?,?,?)')
            ->execute(['Pool Seller', 'pool_seller_'.$suffix.'@test.com', 'seller', 0, $now, $now]);
        $sellerId = (int) $db->lastInsertId();
    }
    $db->prepare('INSERT INTO users(name,email,user_type,banned,email_verified_at,created_at,updated_at) VALUES(?,?,?,?,?,?,?)')
        ->execute(['Pool Buyer A', 'pool_a_'.$suffix.'@test.com', 'customer', 0, $now, $now, $now]);
    $buyerA = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO users(name,email,user_type,banned,email_verified_at,created_at,updated_at) VALUES(?,?,?,?,?,?,?)')
        ->execute(['Pool Buyer B', 'pool_b_'.$suffix.'@test.com', 'customer', 0, $now, $now, $now]);
    $buyerB = (int) $db->lastInsertId();

    $db->prepare('INSERT INTO products(name,slug,user_id,added_by,unit_price,approved,published,auction_product,digital,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
        ->execute(['Pool Product', 'pool-'.$suffix, $sellerId, 'seller', 1000, 1, 1, 0, 0, $now, $now]);
    $productId = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO product_seller_map(product_id,seller_id,source_seller_id,original_skin,store_merchandise_paisa,commercial_stock,imported,is_live,lineage_depth,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$productId, $sellerId, $sellerId, 'POOL-SKIN', 150000, 1, 1, 1, 1, $now, $now]);
    $mapId = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO product_stocks(product_id,variant,sku,price,qty,created_at,updated_at) VALUES(?,?,?,?,?,?,?)')
        ->execute([$productId, '', 'POOL'.$suffix, 1000, 10, $now, $now]);
    foreach ([$buyerA, $buyerB] as $buyer) {
        $db->prepare('INSERT INTO carts(user_id,product_id,skin_code,variation,quantity,created_at,updated_at) VALUES(?,?,?,?,?,?,?)')
            ->execute([$buyer, $productId, 'POOL-SKIN', '', 1, $now, $now]);
    }

    $engines = $admin->query("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='$database' AND TABLE_NAME IN ('products','product_stocks','product_seller_map','carts','orders','combined_orders','order_details')")->fetchAll(PDO::FETCH_KEY_PAIR);
    $receipt['engines'] = $engines;
    if (array_unique(array_values($engines)) !== ['InnoDB']) { p3pFail('All pool fixture tables must use InnoDB.'); }

    // Barrier: hold the product row lock both contenders need, then release together.
    $db->beginTransaction();
    $db->query('SELECT id FROM products WHERE id = '.$productId.' FOR UPDATE')->fetchAll();
    $children = [];
    foreach ([$buyerA, $buyerB] as $buyer) {
        $readyFile = $lockDir.'/ready-'.bin2hex(random_bytes(8)).'.json';
        $args = [PHP_BINARY, '-d', 'xdebug.mode=off', '-d', 'allow_url_fopen=0',
            '-d', 'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect',
            __DIR__.'/phase3_pool_worker.php', 'place', (string) $buyer, (string) $productId, $readyFile];
        $process = proc_open($args, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, null, ['bypass_shell' => true, 'create_no_window' => true]);
        if (!is_resource($process)) { p3pFail('Could not start contender.'); }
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
        p3pFail('Both contenders did not reach the InnoDB lock barrier: '.json_encode(['waiting' => $waiting, 'connections' => $ids]));
    }
    $db->commit();

    $results = [];
    foreach ($children as &$child) {
        $deadline = microtime(true) + 25;
        do {
            $status = p3pStatus($child['process']);
            if (!$status['running']) { break; }
            usleep(10000);
        } while (microtime(true) < $deadline);
        if ($status['running']) { p3pFail('Contender exceeded its bounded deadline.'); }
        $child['buffer'] .= stream_get_contents($child['out']);
        $stderr = stream_get_contents($child['err']);
        $lines = array_filter(explode("\n", trim($child['buffer'])));
        $last = json_decode(end($lines), true);
        if ($status['exitcode'] !== 0 || ($last['result'] ?? 'error') === 'error') {
            p3pFail('Contender failure: '.$stderr.' '.json_encode($last));
        }
        $results[] = $last;
    }
    unset($child);

    $okCount = count(array_filter($results, fn ($r) => $r['result'] === 'ok'));
    $deniedCount = count(array_filter($results, fn ($r) => $r['result'] === 'denied'));
    $remaining = (int) $db->query('SELECT commercial_stock FROM product_seller_map WHERE id='.$mapId)->fetchColumn();
    $orders = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    if ($okCount !== 1) { p3pFail('Exactly one checkout must succeed.'); }
    if ($deniedCount !== 1) { p3pFail('The losing checkout must be denied.'); }
    if ($remaining !== 0) { p3pFail('Seller pool was oversold or not decremented.'); }
    if ($orders !== 1) { p3pFail('Losing checkout left partial order writes.'); }

    $receipt['cases']['seller_pool_last_unit'] = [
        'status' => 'PASS',
        'simultaneous_innodb_waiters' => $waiting,
        'connection_ids' => array_values($ids),
        'results' => $results,
        'remaining_commercial_stock' => $remaining,
        'orders_created' => $orders,
        'assertions' => ['exactly_one_ok' => true, 'exactly_one_denied' => true, 'no_oversell' => true, 'single_order' => true],
    ];
    $receipt['status'] = 'PASS';
} catch (Throwable $e) {
    $receipt['status'] = 'FAIL';
    $receipt['error'] = $e->getMessage();
} finally {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    if (isset($children)) {
        foreach ($children as $child) {
            if (p3pStatus($child['process'])['running']) { @proc_terminate($child['process']); }
            @fclose($child['out']); @fclose($child['err']); @proc_close($child['process']);
            if (is_file($child['ready'])) { @unlink($child['ready']); }
        }
    }
    $admin->exec("DROP DATABASE IF EXISTS `$database`");
    $admin->exec("DROP USER IF EXISTS '$username'@'localhost'");
    $receipt['fixture_database_and_user_removed'] = true;
    $receipt['finished_at_utc'] = gmdate('c');
    @rmdir($lockDir);
    file_put_contents($root.'/docs/implementation/proof/phase3_innodb_seller_pool_receipt.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    echo json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
}
exit($receipt['status'] === 'PASS' ? 0 : 1);
