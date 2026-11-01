<?php

require __DIR__.'/address_bootstrap.php'; require __DIR__.'/lock_barrier.php';
$root=dirname(__DIR__,2); $admin=new PDO('mysql:host=127.0.0.1;port=13317;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$identity=$admin->query('SELECT @@datadir AS datadir,@@port AS port,VERSION() AS version')->fetch(PDO::FETCH_ASSOC); $expected=$root.'/.runtime/address-innodb-20261025';
checkFixture(strtolower(rtrim(str_replace('\\','/',$identity['datadir']),'/'))===strtolower(str_replace('\\','/',$expected))&&(int)$identity['port']===13317,'Disposable server identity mismatch.');
$suffix=bin2hex(random_bytes(4));$database='bighouz_stock_fixture_'.$suffix;$username='bh_stock_'.$suffix;$password=bin2hex(random_bytes(24));
$receipt=['status'=>'RUNNING','scope'=>'Synthetic checkout last-unit reservation concurrency; no provider calls or production data','server'=>$identity,'cases'=>[]];
foreach(['app/Services/CheckoutStock.php','app/Http/Controllers/OrderController.php','app/Http/Controllers/Api/V2/OrderController.php','app/Http/Controllers/CheckoutController.php','tests/Concurrency/stock_worker.php','tests/Concurrency/stock_innodb.php','tests/Concurrency/lock_barrier.php'] as $source){$receipt['source_sha256'][$source]=hash_file('sha256',$root.'/'.$source);}
try{
 $admin->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4");$admin->exec("CREATE USER '$username'@'localhost' IDENTIFIED BY '$password'");$admin->exec("GRANT ALL ON `$database`.* TO '$username'@'localhost'");
 putenv('BIGHOUZ_FIXTURE_DATABASE='.$database);putenv('BIGHOUZ_FIXTURE_USER='.$username);putenv('BIGHOUZ_FIXTURE_PASSWORD='.$password);$app=addressFixtureApplication();
 $db=new PDO('mysql:host=127.0.0.1;port=13317;dbname='.$database,$username,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $db->exec('CREATE TABLE products(id BIGINT UNSIGNED PRIMARY KEY,name VARCHAR(255),digital TINYINT NOT NULL,created_at TIMESTAMP NULL,updated_at TIMESTAMP NULL) ENGINE=InnoDB');
 $db->exec('CREATE TABLE product_stocks(id BIGINT UNSIGNED PRIMARY KEY,product_id BIGINT UNSIGNED NOT NULL,variant VARCHAR(255),qty INT NOT NULL,created_at TIMESTAMP NULL,updated_at TIMESTAMP NULL,INDEX(product_id,variant)) ENGINE=InnoDB');
 $db->exec('CREATE TABLE order_markers(id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB');
 $db->exec("INSERT INTO products(id,name,digital,created_at,updated_at) VALUES(1,'Last unit',0,UTC_TIMESTAMP(),UTC_TIMESTAMP())");$db->exec("INSERT INTO product_stocks(id,product_id,variant,qty,created_at,updated_at) VALUES(11,1,'A',1,UTC_TIMESTAMP(),UTC_TIMESTAMP())");
 $engines=$admin->query("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='$database'")->fetchAll(PDO::FETCH_KEY_PAIR);checkFixture(count($engines)===3&&array_unique(array_values($engines))===['InnoDB'],'All stock fixture tables must use InnoDB.');$receipt['engines']=$engines;
 $case=runContenders($admin,$db,[['reserve|1001',10,11],['reserve|1002',20,11]],'stock_worker.php','product_stocks',[11]);
 checkFixture(count(array_filter($case['results'],fn($r)=>$r['result']==='ok'))===1,'Last unit did not admit exactly one checkout.');checkFixture(count(array_filter($case['results'],fn($r)=>$r['result']==='denied'))===1,'Losing checkout was not denied.');
 checkFixture((int)$db->query('SELECT qty FROM product_stocks WHERE id=11')->fetchColumn()===0,'Stock was oversold or not reserved.');checkFixture((int)$db->query('SELECT COUNT(*) FROM order_markers')->fetchColumn()===1,'Losing checkout left partial order writes.');
 $case['status']='PASS';$case['remaining_qty']=0;$receipt['cases']['concurrent_last_unit']=$case;$receipt['status']='PASS';
}catch(Throwable $e){$receipt['status']='FAIL';$receipt['error']=$e->getMessage();}finally{if($admin->inTransaction()){$admin->rollBack();}$admin->exec("DROP DATABASE IF EXISTS `$database`");$admin->exec("DROP USER IF EXISTS '$username'@'localhost'");$receipt['fixture_database_and_user_removed']=true;$receipt['finished_at_utc']=gmdate('c');file_put_contents($root.'/docs/implementation/proof/17_innodb_checkout_stock_receipt.json',json_encode($receipt,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");echo json_encode($receipt,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";}
exit($receipt['status']==='PASS'?0:1);
