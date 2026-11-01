<?php

require __DIR__.'/address_bootstrap.php';

require __DIR__.'/lock_barrier.php';

function seedFixture(PDO $db): void
{
    foreach (['carts', 'addresses', 'users'] as $table) { $db->exec("DELETE FROM `$table`"); }
    $db->exec("INSERT INTO users(id) VALUES (11),(22)");
    $db->exec("INSERT INTO addresses(id,user_id,set_default) VALUES (101,11,1),(102,11,0),(201,22,1)");
    $db->exec("INSERT INTO carts(id,user_id,address_id,status) VALUES (1001,11,101,1),(1002,11,101,1),(1003,11,101,0),(2001,22,201,1)");
    // Initialize fresh-table statistics before the deliberate row-lock barrier.
    $db->query('ANALYZE TABLE users,addresses,carts')->fetchAll();
}

$root = dirname(__DIR__, 2);
$admin = new PDO('mysql:host=127.0.0.1;port=13317;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$identity = $admin->query('SELECT @@datadir AS datadir, @@port AS port, VERSION() AS version')->fetch(PDO::FETCH_ASSOC);
$expected = $root.'/.runtime/address-innodb-20261025';
checkFixture(strtolower(rtrim(str_replace('\\', '/', $identity['datadir']), '/')) === strtolower(str_replace('\\', '/', $expected)), 'Server is not the explicitly initialized disposable instance.');
checkFixture((int) $identity['port'] === 13317, 'Unexpected server port.');
$suffix = bin2hex(random_bytes(4)); $database = 'bighouz_address_fixture_'.$suffix; $username = 'bh_addr_'.$suffix;
$password = bin2hex(random_bytes(24));
$receipt = ['status' => 'RUNNING', 'server' => $identity, 'cases' => []];
foreach (['app/Services/AddressAccess.php', 'app/Services/CartAddressBinding.php', 'app/Http/Controllers/CheckoutController.php', 'app/Http/Controllers/Api/V2/AddressController.php'] as $source) {
    $receipt['source_sha256'][$source] = hash_file('sha256', $root.'/'.$source);
}
try {
    $admin->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4");
    $admin->exec("CREATE USER '$username'@'localhost' IDENTIFIED BY '$password'");
    $admin->exec("GRANT ALL ON `$database`.* TO '$username'@'localhost'");
    putenv('BIGHOUZ_FIXTURE_DATABASE='.$database); putenv('BIGHOUZ_FIXTURE_USER='.$username); putenv('BIGHOUZ_FIXTURE_PASSWORD='.$password);
    $db = new PDO('mysql:host=127.0.0.1;port=13317;dbname='.$database, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE users (id INT PRIMARY KEY) ENGINE=InnoDB STATS_PERSISTENT=1 STATS_AUTO_RECALC=0');
    $db->exec('CREATE TABLE addresses (id INT PRIMARY KEY,user_id INT NOT NULL,set_default INT NOT NULL DEFAULT 0,created_at TIMESTAMP NULL,updated_at TIMESTAMP NULL,INDEX(user_id)) ENGINE=InnoDB');
    $db->exec('CREATE TABLE carts (id INT PRIMARY KEY,user_id INT NOT NULL,address_id INT NULL,status INT NOT NULL,created_at TIMESTAMP NULL,updated_at TIMESTAMP NULL,INDEX(user_id),INDEX(address_id)) ENGINE=InnoDB');
    $engines = $admin->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='$database'")->fetchAll(PDO::FETCH_KEY_PAIR);
    checkFixture(count($engines) === 3 && array_unique(array_values($engines)) === ['InnoDB'], 'Fixture tables must all use InnoDB.');
    $receipt['engines'] = $engines;
    foreach ([
        'two_default_changes' => [['default', 11, 101], ['default', 11, 102]],
        'two_cart_bindings' => [['bind', 11, 101], ['bind', 11, 102]],
        'binding_vs_deletion' => [['bind', 11, 102], ['delete', 11, 102]],
        'independent_owners' => [['bind', 11, 102], ['bind', 22, 201]],
    ] as $name => $operations) {
        seedFixture($db); $case = runContenders($admin, $db, $operations);
        $active = $db->query('SELECT DISTINCT address_id FROM carts WHERE user_id=11 AND status=1')->fetchAll(PDO::FETCH_COLUMN);
        if ($name === 'two_default_changes') {
            checkFixture((int) $db->query('SELECT COUNT(*) FROM addresses WHERE user_id=11 AND set_default=1')->fetchColumn() === 1, 'Competing default changes did not leave exactly one default.');
        } elseif ($name === 'two_cart_bindings') {
            checkFixture(count($active) === 1 && in_array((int) $active[0], [101, 102], true), 'Competing bindings left mixed active carts.');
            checkFixture((int) $db->query('SELECT address_id FROM carts WHERE id=1003')->fetchColumn() === 101, 'Inactive cart changed.');
        } elseif ($name === 'binding_vs_deletion') {
            checkFixture((int) $db->query('SELECT COUNT(*) FROM addresses WHERE id=102')->fetchColumn() === 0, 'Deletion did not complete.');
            checkFixture((int) $db->query('SELECT COUNT(*) FROM carts WHERE address_id=102')->fetchColumn() === 0, 'Concurrent deletion left dangling cart references.');
        } else { checkFixture($active === [102], 'Independent owner binding failed.'); }
        checkFixture((int) $db->query('SELECT address_id FROM carts WHERE id=2001')->fetchColumn() === 201, 'Other owner cart changed.');
        checkFixture((int) $db->query('SELECT set_default FROM addresses WHERE id=201')->fetchColumn() === 1, 'Other owner default changed.');
        if ($name !== 'binding_vs_deletion') { foreach ($case['results'] as $result) { checkFixture($result['result'] === 'ok', 'Expected operation was denied.'); } }
        $case['status'] = 'PASS'; $case['active_owner_address_ids'] = $active; $receipt['cases'][$name] = $case;
    }
    seedFixture($db);
    $before = $db->query('SELECT * FROM carts ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $db->exec("CREATE TRIGGER fail_binding BEFORE UPDATE ON carts FOR EACH ROW BEGIN IF NEW.id=1002 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture bind failure'; END IF; END");
    $app = addressFixtureApplication();
    $user = (new App\Models\User())->setRawAttributes(['id' => 11, 'banned' => false]);
    $failed = false;
    try { $app->make(App\Services\CartAddressBinding::class)->bind($user, 102); }
    catch (Illuminate\Database\QueryException $e) { $failed = str_contains($e->getMessage(), 'fixture bind failure'); }
    checkFixture($failed && $before === $db->query('SELECT * FROM carts ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'InnoDB failed binding did not roll back all carts.');
    $db->exec('DROP TRIGGER fail_binding'); $receipt['cases']['binding_failure_rollback'] = ['status' => 'PASS'];
    $failed = false;
    try { $app->make(App\Services\CartAddressBinding::class)->bind($user, 201); }
    catch (Illuminate\Database\Eloquent\ModelNotFoundException $e) { $failed = true; }
    checkFixture($failed && $before === $db->query('SELECT * FROM carts ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Foreign InnoDB binding was not side-effect free.');
    $receipt['cases']['foreign_address_denial'] = ['status' => 'PASS'];
    $receipt['status'] = 'PASS';
} catch (Throwable $e) {
    $receipt['status'] = 'FAIL'; $receipt['error'] = $e->getMessage();
} finally {
    if ($admin->inTransaction()) { $admin->rollBack(); }
    $admin->exec("DROP DATABASE IF EXISTS `$database`");
    $admin->exec("DROP USER IF EXISTS '$username'@'localhost'");
    $receipt['fixture_database_and_user_removed'] = true;
    $receipt['finished_at_utc'] = gmdate('c');
    $directory = $root.'/docs/implementation/proof';
    if (!is_dir($directory)) { mkdir($directory, 0755, true); }
    file_put_contents($directory.'/06_innodb_address_receipt.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    echo json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
}
exit($receipt['status'] === 'PASS' ? 0 : 1);
