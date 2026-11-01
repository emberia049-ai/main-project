<?php

require __DIR__.'/address_bootstrap.php';
require __DIR__.'/lock_barrier.php';

function seedRefunds(PDO $db): void
{
    foreach (['refund_requests', 'order_details', 'orders'] as $table) { $db->exec('DELETE FROM '.$table); }
    $db->exec("INSERT INTO orders(id,user_id) VALUES (1001,11),(2001,22)");
    $db->exec("INSERT INTO order_details(id,order_id,seller_id,price,tax) VALUES (5001,1001,33,100.10,0.20),(5002,1001,44,75.10,0.20),(6001,2001,33,100.10,0.20)");
    $db->query('ANALYZE TABLE orders,order_details,refund_requests')->fetchAll();
}

$root = dirname(__DIR__, 2);
$admin = new PDO('mysql:host=127.0.0.1;port=13317;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$identity = $admin->query('SELECT @@datadir AS datadir, @@port AS port, VERSION() AS version')->fetch(PDO::FETCH_ASSOC);
$expected = $root.'/.runtime/address-innodb-20261025';
checkFixture(strtolower(rtrim(str_replace('\\', '/', $identity['datadir']), '/')) === strtolower(str_replace('\\', '/', $expected)) && (int) $identity['port'] === 13317, 'Refusing any server except the explicitly initialized disposable instance.');
$suffix = bin2hex(random_bytes(4)); $database = 'bighouz_address_fixture_'.$suffix; $username = 'bh_addr_'.$suffix;
$password = bin2hex(random_bytes(24));
$receipt = ['status' => 'RUNNING', 'scope' => 'Buyer intake ownership and one review claim per line; no net allowance or payout proof', 'server' => $identity, 'cases' => []];
foreach (['app/Services/RefundIntake.php', 'app/Http/Controllers/Api/V2/RefundRequestController.php', 'app/Http/Controllers/BuyerRefundRequestController.php', 'routes/refund_request.php', 'database/migrations/2026_10_25_130000_create_refund_requests_if_missing.php', 'tests/Concurrency/lock_barrier.php', 'tests/Concurrency/refund_worker.php', 'tests/Concurrency/refund_innodb.php'] as $source) {
    $receipt['source_sha256'][$source] = hash_file('sha256', $root.'/'.$source);
}
try {
    $admin->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4");
    $admin->exec("CREATE USER '$username'@'localhost' IDENTIFIED BY '$password'");
    $admin->exec("GRANT ALL ON `$database`.* TO '$username'@'localhost'");
    putenv('BIGHOUZ_FIXTURE_DATABASE='.$database); putenv('BIGHOUZ_FIXTURE_USER='.$username); putenv('BIGHOUZ_FIXTURE_PASSWORD='.$password);
    $app = addressFixtureApplication();
    $app->bind('db.schema', fn () => $app->make('db')->connection()->getSchemaBuilder());
    $app->instance(\Illuminate\Contracts\Validation\Factory::class, new \Illuminate\Validation\Factory(new \Illuminate\Translation\Translator(new \Illuminate\Translation\ArrayLoader(), 'en'), $app));
    $db = new PDO('mysql:host=127.0.0.1;port=13317;dbname='.$database, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE orders (id BIGINT UNSIGNED PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,INDEX(user_id)) ENGINE=InnoDB STATS_PERSISTENT=1 STATS_AUTO_RECALC=0');
    $db->exec('CREATE TABLE order_details (id BIGINT UNSIGNED PRIMARY KEY,order_id BIGINT UNSIGNED NOT NULL,seller_id BIGINT UNSIGNED NOT NULL,price DECIMAL(19,2),tax DECIMAL(19,2),INDEX(order_id)) ENGINE=InnoDB');
    $migration = require $root.'/database/migrations/2026_10_25_130000_create_refund_requests_if_missing.php';
    $migration->up();
    $engines = $admin->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='$database'")->fetchAll(PDO::FETCH_KEY_PAIR);
    checkFixture(count($engines) === 3 && array_unique(array_values($engines)) === ['InnoDB'], 'All fixture tables must use InnoDB.');
    $receipt['engines'] = $engines;
    // Repeat with the unique key removed: existing addon tables are preserved by the migration.
    foreach ([true, false] as $uniqueKey) {
        if (!$uniqueKey) { $db->exec('ALTER TABLE refund_requests DROP INDEX refund_requests_order_detail_id_unique'); }
        foreach ([
            'same_line' => [[['submit', 11, 5001], ['submit', 11, 5001]], [1001], 1],
            'different_lines_same_order' => [[['submit', 11, 5001], ['submit', 11, 5002]], [1001], 2],
            'independent_buyers' => [[['submit', 11, 5001], ['submit', 22, 6001]], [1001, 2001], 2],
        ] as $name => [$operations, $barriers, $expectedCount]) {
            seedRefunds($db);
            $case = runContenders($admin, $db, $operations, 'refund_worker.php', 'orders', $barriers);
            checkFixture((int) $db->query('SELECT COUNT(*) FROM refund_requests')->fetchColumn() === $expectedCount, 'Wrong number of claims after contention.');
            foreach ($case['results'] as $result) { checkFixture($result['result'] === 'ok', 'Expected refund intake failed.'); }
            if ($name === 'same_line') {
                checkFixture(count(array_unique(array_column($case['results'], 'claim_id'))) === 1, 'Duplicate retries did not return the same claim.');
                checkFixture(array_sum(array_column($case['results'], 'created')) === 1, 'Exactly one contender must create.');
                checkFixture($db->query('SELECT refund_amount FROM refund_requests')->fetchColumn() === '100.30', 'Review amount was multiplied or lost precision.');
            }
            checkFixture((int) $db->query('SELECT COUNT(*) FROM refund_requests r JOIN orders o ON o.id=r.order_id JOIN order_details d ON d.id=r.order_detail_id WHERE r.user_id<>o.user_id OR d.order_id<>r.order_id OR d.seller_id<>r.seller_id')->fetchColumn() === 0, 'Claim identity crossed a boundary.');
            $case['status'] = 'PASS'; $case['unique_key_present'] = $uniqueKey;
            $receipt['cases'][$name.($uniqueKey ? '_unique' : '_legacy_no_unique')] = $case;
        }
    }
    seedRefunds($db);
    $user = (new App\Models\User())->setRawAttributes(['id' => 11, 'banned' => false]);
    $intake = new App\Services\RefundIntake();
    $denied = false;
    try { $intake->submit($user, 6001, 'Foreign'); }
    catch (Illuminate\Database\Eloquent\ModelNotFoundException $e) { $denied = true; }
    checkFixture($denied && (int) $db->query('SELECT COUNT(*) FROM refund_requests')->fetchColumn() === 0, 'Foreign line intake was not side-effect free.');
    $receipt['cases']['foreign_line_denial'] = ['status' => 'PASS'];
    $db->exec("CREATE TRIGGER fail_refund BEFORE INSERT ON refund_requests FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture refund failure'");
    $failed = false;
    try { $intake->submit($user, 5001, 'Failure'); }
    catch (Illuminate\Database\QueryException $e) { $failed = str_contains($e->getMessage(), 'fixture refund failure'); }
    checkFixture($failed && $app->make('db')->connection()->transactionLevel() === 0 && (int) $db->query('SELECT COUNT(*) FROM refund_requests')->fetchColumn() === 0, 'Failed refund insert did not roll back.');
    $db->exec('DROP TRIGGER fail_refund');
    checkFixture($intake->submit($user, 5001, 'First reason')['created'], 'Retry after rollback failed.');
    $receipt['cases']['insert_failure_rollback_and_retry'] = ['status' => 'PASS'];
    $db->exec("UPDATE refund_requests SET refund_status=2,reject_reason='Historical reason'");
    $retry = $intake->submit($user, 5001, 'Overwrite attempt');
    checkFixture(!$retry['created'] && $retry['claim']->reason === 'First reason' && (int) $retry['claim']->refund_status === 2 && $retry['claim']->reject_reason === 'Historical reason', 'Retry changed historical review state.');
    $receipt['cases']['rejected_claim_replay'] = ['status' => 'PASS'];
    $db->exec('UPDATE refund_requests SET user_id=22');
    $denied = false;
    try { $intake->submit($user, 5001, 'Overwrite inconsistent history'); }
    catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { $denied = $e->getStatusCode() === 409; }
    checkFixture($denied && (int) $db->query('SELECT user_id FROM refund_requests')->fetchColumn() === 22, 'Inconsistent history was overwritten.');
    $receipt['cases']['inconsistent_history_denial'] = ['status' => 'PASS'];
    $receipt['status'] = 'PASS';
} catch (Throwable $e) {
    $receipt['status'] = 'FAIL'; $receipt['error'] = $e->getMessage();
} finally {
    if ($admin->inTransaction()) { $admin->rollBack(); }
    $admin->exec("DROP DATABASE IF EXISTS `$database`");
    $admin->exec("DROP USER IF EXISTS '$username'@'localhost'");
    $receipt['fixture_database_and_user_removed'] = true;
    $receipt['finished_at_utc'] = gmdate('c');
    file_put_contents($root.'/docs/implementation/proof/07_innodb_refund_receipt.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    echo json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
}
exit($receipt['status'] === 'PASS' ? 0 : 1);
