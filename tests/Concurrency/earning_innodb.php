<?php

require __DIR__.'/address_bootstrap.php';
require __DIR__.'/lock_barrier.php';

$root = dirname(__DIR__, 2);
$admin = new PDO('mysql:host=127.0.0.1;port=13317;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$identity = $admin->query('SELECT @@datadir AS datadir,@@port AS port,VERSION() AS version')->fetch(PDO::FETCH_ASSOC);
$expected = $root.'/.runtime/address-innodb-20261025';
checkFixture(strtolower(rtrim(str_replace('\\','/',$identity['datadir']),'/')) === strtolower(str_replace('\\','/',$expected)) && (int)$identity['port'] === 13317, 'Disposable server identity mismatch.');
$suffix=bin2hex(random_bytes(4)); $database='bighouz_earning_fixture_'.$suffix; $username='bh_earning_'.$suffix; $password=bin2hex(random_bytes(24));
$receipt=['status'=>'RUNNING','scope'=>'Synthetic paid delivery earning idempotency concurrency; no provider calls or production data','server'=>$identity,'cases'=>[]];
foreach (['app/Services/DeliveryEarning.php','app/Http/Controllers/Seller/OrderController.php','database/migrations/2026_10_27_110000_create_delivery_earning_operations.php','tests/Concurrency/earning_worker.php','tests/Concurrency/earning_innodb.php','tests/Concurrency/lock_barrier.php'] as $source) { $receipt['source_sha256'][$source]=hash_file('sha256',$root.'/'.$source); }
try {
    $admin->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4");
    $admin->exec("CREATE USER '$username'@'localhost' IDENTIFIED BY '$password'");
    $admin->exec("GRANT ALL ON `$database`.* TO '$username'@'localhost'");
    putenv('BIGHOUZ_FIXTURE_DATABASE='.$database); putenv('BIGHOUZ_FIXTURE_USER='.$username); putenv('BIGHOUZ_FIXTURE_PASSWORD='.$password);
    $app=addressFixtureApplication(); $app->bind('db.schema',fn ()=>$app->make('db')->connection()->getSchemaBuilder()); $app->make('config')->set('commerce.earning_admin_user_id',1);
    $db=new PDO('mysql:host=127.0.0.1;port=13317;dbname='.$database,$username,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE users(id BIGINT UNSIGNED PRIMARY KEY,user_type VARCHAR(32),created_at TIMESTAMP NULL,updated_at TIMESTAMP NULL) ENGINE=InnoDB');
    $db->exec('CREATE TABLE orders(id BIGINT UNSIGNED PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,payment_status VARCHAR(20),delivery_status VARCHAR(20),delivery_viewed VARCHAR(4) NULL,delivered_date TIMESTAMP NULL,created_at TIMESTAMP NULL,updated_at TIMESTAMP NULL) ENGINE=InnoDB');
    $db->exec('CREATE TABLE order_details(id BIGINT UNSIGNED PRIMARY KEY,order_id BIGINT UNSIGNED NOT NULL,seller_id BIGINT UNSIGNED,source_seller_id BIGINT UNSIGNED NULL,payment_status VARCHAR(20),delivery_status VARCHAR(20),seller_profit_amount VARCHAR(40),source_seller_profit_amount VARCHAR(40) NULL,admin_profit_amount VARCHAR(40),created_at TIMESTAMP NULL,updated_at TIMESTAMP NULL,INDEX(order_id)) ENGINE=InnoDB');
    $db->exec('CREATE TABLE wallets(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,amount DECIMAL(20,2) NOT NULL,created_at TIMESTAMP NULL,updated_at TIMESTAMP NULL,INDEX(user_id)) ENGINE=InnoDB');
    $db->exec('CREATE TABLE wallet_transactions(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,wallet_id BIGINT UNSIGNED NOT NULL,user_id BIGINT UNSIGNED NOT NULL,order_id BIGINT UNSIGNED NULL,amount DECIMAL(20,2) NOT NULL,type VARCHAR(20),source VARCHAR(160),source_user_id BIGINT UNSIGNED,description VARCHAR(255),created_at TIMESTAMP NULL,updated_at TIMESTAMP NULL) ENGINE=InnoDB');
    (require $root.'/database/migrations/2026_10_27_110000_create_delivery_earning_operations.php')->up();
    $db->exec("INSERT INTO users(id,user_type,created_at,updated_at) VALUES(1,'admin',UTC_TIMESTAMP(),UTC_TIMESTAMP()),(10,'seller',UTC_TIMESTAMP(),UTC_TIMESTAMP()),(20,'seller',UTC_TIMESTAMP(),UTC_TIMESTAMP())");
    $db->exec("INSERT INTO orders(id,user_id,payment_status,delivery_status,created_at,updated_at) VALUES(100,99,'paid','pending',UTC_TIMESTAMP(),UTC_TIMESTAMP())");
    $db->exec("INSERT INTO order_details(id,order_id,seller_id,source_seller_id,payment_status,delivery_status,seller_profit_amount,source_seller_profit_amount,admin_profit_amount,created_at,updated_at) VALUES(501,100,10,20,'unpaid','pending','10.01','2.02','1.03',UTC_TIMESTAMP(),UTC_TIMESTAMP())");
    $engines=$admin->query("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='$database'")->fetchAll(PDO::FETCH_KEY_PAIR);
    checkFixture(count($engines)===6 && array_unique(array_values($engines))===['InnoDB'],'All earning fixture tables must use InnoDB.'); $receipt['engines']=$engines;

    $case=runContenders($admin,$db,[['deliver',10,100],['deliver',10,100]],'earning_worker.php','order_details',[501]);
    checkFixture(count(array_filter($case['results'],fn($r)=>$r['result']==='ok'&&$r['status']==='delivered'))===2,'Concurrent delivery replays did not converge.');
    checkFixture((int)$db->query('SELECT COUNT(*) FROM delivery_earning_operations')->fetchColumn()===3,'Delivery replay created duplicate or missing entitlements.');
    checkFixture((int)$db->query('SELECT COUNT(*) FROM wallet_transactions')->fetchColumn()===3,'Delivery replay created duplicate or missing wallet transactions.');
    $balances=$db->query('SELECT user_id,ROUND(amount*100) amount_minor FROM wallets ORDER BY user_id')->fetchAll(PDO::FETCH_KEY_PAIR);
    checkFixture($balances===[1=>'103',10=>'1001',20=>'202'] || $balances===['1'=>'103','10'=>'1001','20'=>'202'],'Wallet balances are not exact after concurrent replay.');
    checkFixture($db->query('SELECT delivery_status FROM orders WHERE id=100')->fetchColumn()==='delivered','Order did not reach delivered state.');
    $case['status']='PASS'; $case['balances_minor']=$balances; $receipt['cases']['concurrent_delivery_replay']=$case;
    $receipt['status']='PASS';
} catch(Throwable $e){$receipt['status']='FAIL';$receipt['error']=$e->getMessage();}
finally{
    if($admin->inTransaction()){$admin->rollBack();}
    $admin->exec("DROP DATABASE IF EXISTS `$database`"); $admin->exec("DROP USER IF EXISTS '$username'@'localhost'");
    $receipt['fixture_database_and_user_removed']=true; $receipt['finished_at_utc']=gmdate('c');
    file_put_contents($root.'/docs/implementation/proof/16_innodb_delivery_earning_receipt.json',json_encode($receipt,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");
    echo json_encode($receipt,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";
}
exit($receipt['status']==='PASS'?0:1);
