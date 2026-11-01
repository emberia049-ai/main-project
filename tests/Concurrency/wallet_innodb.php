<?php

require __DIR__.'/address_bootstrap.php';
require __DIR__.'/lock_barrier.php';

$root = dirname(__DIR__, 2);
$admin = new PDO('mysql:host=127.0.0.1;port=13317;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$identity = $admin->query('SELECT @@datadir AS datadir,@@port AS port,VERSION() AS version')->fetch(PDO::FETCH_ASSOC);
$expected = $root.'/.runtime/address-innodb-20261025';
checkFixture(strtolower(rtrim(str_replace('\\','/',$identity['datadir']),'/')) === strtolower(str_replace('\\','/',$expected)) && (int)$identity['port'] === 13317, 'Disposable server identity mismatch.');
$suffix=bin2hex(random_bytes(4)); $database='bighouz_wallet_fixture_'.$suffix; $username='bh_wallet_'.$suffix; $password=bin2hex(random_bytes(24));
$receipt=['status'=>'RUNNING','scope'=>'Synthetic exact wallet payment debit/idempotency concurrency; no provider calls or production data','server'=>$identity,'cases'=>[]];
foreach (['app/Services/WalletCheckout.php','app/Http/Controllers/Api/V2/WalletController.php','database/migrations/2026_10_27_100000_create_wallet_payment_attempts.php','tests/Concurrency/wallet_worker.php','tests/Concurrency/wallet_innodb.php','tests/Concurrency/lock_barrier.php'] as $source) { $receipt['source_sha256'][$source]=hash_file('sha256',$root.'/'.$source); }
try {
    $admin->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4");
    $admin->exec("CREATE USER '$username'@'localhost' IDENTIFIED BY '$password'");
    $admin->exec("GRANT ALL ON `$database`.* TO '$username'@'localhost'");
    putenv('BIGHOUZ_FIXTURE_DATABASE='.$database); putenv('BIGHOUZ_FIXTURE_USER='.$username); putenv('BIGHOUZ_FIXTURE_PASSWORD='.$password);
    $app=addressFixtureApplication(); $app->bind('db.schema',fn ()=>$app->make('db')->connection()->getSchemaBuilder());
    $db=new PDO('mysql:host=127.0.0.1;port=13317;dbname='.$database,$username,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE wallets(id BIGINT UNSIGNED PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,amount DECIMAL(19,2) NOT NULL,created_at TIMESTAMP NULL,updated_at TIMESTAMP NULL,INDEX(user_id)) ENGINE=InnoDB');
    $db->exec('CREATE TABLE wallet_transactions(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,wallet_id BIGINT UNSIGNED NOT NULL,user_id BIGINT UNSIGNED NOT NULL,order_id BIGINT UNSIGNED NOT NULL,amount DECIMAL(19,2) NOT NULL,type VARCHAR(20),source VARCHAR(64),source_user_id BIGINT UNSIGNED,description VARCHAR(255),created_at TIMESTAMP NULL,updated_at TIMESTAMP NULL) ENGINE=InnoDB');
    $db->exec('CREATE TABLE combined_orders(id BIGINT UNSIGNED PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,grand_total DECIMAL(19,2) NOT NULL) ENGINE=InnoDB');
    (require $root.'/database/migrations/2026_10_27_100000_create_wallet_payment_attempts.php')->up();
    $engines=$admin->query("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='$database'")->fetchAll(PDO::FETCH_KEY_PAIR);
    checkFixture(count($engines)===4 && array_unique(array_values($engines))===['InnoDB'],'All wallet fixture tables must use InnoDB.'); $receipt['engines']=$engines;

    $seed=function(string $balance='100.00') use($db){ foreach(['wallet_payment_attempts','wallet_transactions','combined_orders','wallets'] as $table){$db->exec('DELETE FROM '.$table);} $db->exec("INSERT INTO wallets(id,user_id,amount,created_at,updated_at) VALUES(1,11,$balance,UTC_TIMESTAMP(),UTC_TIMESTAMP())"); };
    $seed();
    $case=runContenders($admin,$db,[['pay|wallet:race:attempt:a|1001|70.00',11,1],['pay|wallet:race:attempt:b|1002|70.00',11,1]],'wallet_worker.php','wallets',[1]);
    checkFixture(count(array_filter($case['results'],fn($r)=>$r['result']==='ok'))===1,'Concurrent debits did not admit exactly one order.');
    checkFixture(count(array_filter($case['results'],fn($r)=>$r['result']==='denied'&&$r['status']===409))===1,'Overspending contender was not denied.');
    checkFixture((string)$db->query('SELECT ROUND(amount*100) FROM wallets WHERE id=1')->fetchColumn()==='3000','Wallet balance is not exact after contention.');
    checkFixture((int)$db->query('SELECT COUNT(*) FROM wallet_transactions')->fetchColumn()===1 && (int)$db->query('SELECT COUNT(*) FROM wallet_payment_attempts')->fetchColumn()===1 && (int)$db->query('SELECT COUNT(*) FROM combined_orders')->fetchColumn()===1,'Denied contender left partial writes.');
    $case['status']='PASS'; $case['balance_minor']='3000'; $receipt['cases']['concurrent_overspend_denial']=$case;

    $seed();
    $case=runContenders($admin,$db,[['pay|wallet:replay:attempt:1|2001|60.00',11,1],['pay|wallet:replay:attempt:1|2001|60.00',11,1]],'wallet_worker.php','wallets',[1]);
    checkFixture(count(array_filter($case['results'],fn($r)=>$r['result']==='ok'))===2,'Idempotent wallet replay did not converge.');
    checkFixture((string)$db->query('SELECT ROUND(amount*100) FROM wallets WHERE id=1')->fetchColumn()==='4000','Wallet replay debited more than once.');
    checkFixture((int)$db->query('SELECT COUNT(*) FROM wallet_transactions')->fetchColumn()===1 && (int)$db->query('SELECT COUNT(*) FROM wallet_payment_attempts')->fetchColumn()===1 && (int)$db->query('SELECT COUNT(*) FROM combined_orders')->fetchColumn()===1,'Wallet replay created duplicate rows.');
    checkFixture(count(array_unique(array_column($case['results'],'combined_order_id')))===1,'Wallet replay returned different orders.');
    $case['status']='PASS'; $case['balance_minor']='4000'; $receipt['cases']['concurrent_idempotent_replay']=$case;
    $receipt['status']='PASS';
} catch(Throwable $e){$receipt['status']='FAIL';$receipt['error']=$e->getMessage();}
finally{
    if($admin->inTransaction()){$admin->rollBack();}
    $admin->exec("DROP DATABASE IF EXISTS `$database`"); $admin->exec("DROP USER IF EXISTS '$username'@'localhost'");
    $receipt['fixture_database_and_user_removed']=true; $receipt['finished_at_utc']=gmdate('c');
    file_put_contents($root.'/docs/implementation/proof/14_innodb_wallet_receipt.json',json_encode($receipt,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");
    echo json_encode($receipt,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";
}
exit($receipt['status']==='PASS'?0:1);
