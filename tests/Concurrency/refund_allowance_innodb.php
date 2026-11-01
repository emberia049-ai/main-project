<?php

require __DIR__.'/address_bootstrap.php';
require __DIR__.'/lock_barrier.php';

function seedAllowance(PDO $db): void
{
    foreach (['refund_delivery_evidence', 'refund_payment_captures', 'refund_payment_bindings', 'safepay_webhook_events', 'refund_authorizations', 'refund_allocation_snapshots', 'refund_submission_evidence', 'refund_execution_evidence', 'refund_funding_evidence', 'refund_operation_events', 'refund_operations', 'refund_entitlements', 'refund_requests', 'order_details', 'orders', 'combined_orders'] as $table) { $db->exec('DELETE FROM '.$table); }
    $db->exec('INSERT INTO orders(id,user_id) VALUES (1001,11),(2001,22)');
    $db->exec('INSERT INTO order_details(id,order_id,seller_id,price,tax) VALUES (5001,1001,33,100.10,0.20),(5002,1001,44,75.10,0.20),(6001,2001,33,100.10,0.20)');
    $db->exec("INSERT INTO refund_entitlements(order_detail_id,order_id,user_id,seller_id,currency,currency_exponent,net_minor,payment_reference,allocation_reference,policy_reference,eligibility_reference,verified_at) VALUES
        (5001,1001,11,33,'PKR',2,1000,'payment-1001','net-5001','fixture-policy','fixture-review',UTC_TIMESTAMP()),
        (5002,1001,11,44,'PKR',2,1000,'payment-1001','net-5002','fixture-policy','fixture-review',UTC_TIMESTAMP()),
        (6001,2001,22,33,'PKR',2,1000,'payment-2001','net-6001','fixture-policy','fixture-review',UTC_TIMESTAMP())");
    $db->query('ANALYZE TABLE orders,order_details,refund_entitlements,refund_operations')->fetchAll();
}

$root = dirname(__DIR__, 2);
$admin = new PDO('mysql:host=127.0.0.1;port=13317;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$identity = $admin->query('SELECT @@datadir AS datadir, @@port AS port, VERSION() AS version')->fetch(PDO::FETCH_ASSOC);
$expected = $root.'/.runtime/address-innodb-20261025';
checkFixture(strtolower(rtrim(str_replace('\\', '/', $identity['datadir']), '/')) === strtolower(str_replace('\\', '/', $expected)) && (int) $identity['port'] === 13317, 'Disposable server identity mismatch.');
$suffix = bin2hex(random_bytes(4)); $database = 'bighouz_address_fixture_'.$suffix; $username = 'bh_addr_'.$suffix; $password = bin2hex(random_bytes(24));
$receipt = ['status' => 'RUNNING', 'scope' => 'Exact saved-net refund/dispute allowance, immutable allocation/payment binding production and evidence-gated lifecycle; synthetic verified inputs, no provider calls', 'server' => $identity, 'cases' => []];
foreach (['app/Services/RefundPolicy.php', 'app/Services/RefundEntitlementIssuer.php', 'app/Services/RefundAllowance.php', 'app/Services/RefundIntake.php', 'app/Services/RefundTrustedEvidence.php', 'app/Services/RefundProviderExecution.php', 'app/Services/SafepayWebhookVerifier.php', 'app/Services/SafepayWebhookInbox.php', 'app/Services/SellerRefundReview.php', 'app/Models/RefundAllocationSnapshot.php', 'app/Models/RefundEntitlement.php', 'app/Models/RefundOperation.php', 'app/Http/Controllers/SellerRefundRequestController.php', 'routes/refund_request.php', 'resources/views/seller/refunds/index.blade.php', 'resources/views/seller/refunds/show.blade.php', 'app/Http/Controllers/Api/V2/Seller/RefundController.php', 'app/Http/Controllers/Api/V2/RefundRequestController.php', 'app/Http/Resources/V2/RefundRequestCollection.php', 'resources/views/frontend/user/refunds/index.blade.php', 'database/migrations/2026_10_25_140000_create_refund_allowance_ledger.php', 'database/migrations/2026_10_26_100000_create_refund_policy_and_authority_tables.php', 'database/migrations/2026_10_26_120000_create_refund_provider_activation_tables.php', 'tests/Concurrency/lock_barrier.php', 'tests/Concurrency/refund_allowance_worker.php', 'tests/Concurrency/refund_allowance_innodb.php'] as $source) {
    $receipt['source_sha256'][$source] = hash_file('sha256', $root.'/'.$source);
}
try {
    $admin->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4");
    $admin->exec("CREATE USER '$username'@'localhost' IDENTIFIED BY '$password'");
    $admin->exec("GRANT ALL ON `$database`.* TO '$username'@'localhost'");
    putenv('BIGHOUZ_FIXTURE_DATABASE='.$database); putenv('BIGHOUZ_FIXTURE_USER='.$username); putenv('BIGHOUZ_FIXTURE_PASSWORD='.$password);
    $app = addressFixtureApplication(); $app->bind('db.schema', fn () => $app->make('db')->connection()->getSchemaBuilder());
    $app->instance(\Illuminate\Contracts\Validation\Factory::class, new \Illuminate\Validation\Factory(new \Illuminate\Translation\Translator(new \Illuminate\Translation\ArrayLoader(), 'en'), $app));
    $db = new PDO('mysql:host=127.0.0.1;port=13317;dbname='.$database, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE combined_orders (id BIGINT UNSIGNED PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,grand_total DECIMAL(19,2) NOT NULL) ENGINE=InnoDB');
    $db->exec("CREATE TABLE orders (id BIGINT UNSIGNED PRIMARY KEY,combined_order_id BIGINT UNSIGNED NULL,user_id BIGINT UNSIGNED NOT NULL,grand_total DECIMAL(19,2) NULL,coupon_discount DECIMAL(19,2) NOT NULL DEFAULT 0,payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid',delivery_status VARCHAR(20) NOT NULL DEFAULT 'pending',INDEX(user_id)) ENGINE=InnoDB STATS_PERSISTENT=1 STATS_AUTO_RECALC=0");
    $db->exec('CREATE TABLE order_details (id BIGINT UNSIGNED PRIMARY KEY,order_id BIGINT UNSIGNED NOT NULL,seller_id BIGINT UNSIGNED NOT NULL,quantity INT UNSIGNED NOT NULL DEFAULT 1,price DECIMAL(19,2),tax DECIMAL(19,2),shipping_cost DECIMAL(19,2) NOT NULL DEFAULT 0,INDEX(order_id)) ENGINE=InnoDB');
    (require $root.'/database/migrations/2026_10_25_130000_create_refund_requests_if_missing.php')->up();
    (require $root.'/database/migrations/2026_10_25_140000_create_refund_allowance_ledger.php')->up();
    (require $root.'/database/migrations/2026_10_26_100000_create_refund_policy_and_authority_tables.php')->up();
    (require $root.'/database/migrations/2026_10_26_120000_create_refund_provider_activation_tables.php')->up();
    $engines = $admin->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='$database'")->fetchAll(PDO::FETCH_KEY_PAIR);
    checkFixture(count($engines) === 16 && array_unique(array_values($engines)) === ['InnoDB'], 'All sixteen tables must use InnoDB.');
    $receipt['engines'] = $engines;
    $service = new App\Services\RefundAllowance();
    foreach ([
        'competing_partial_refunds' => [[['refund:700:a',11,5001],['refund:700:b',11,5001]], [1001], 1],
        'refund_chargeback_overlap' => [[['refund:700:a',11,5001],['chargeback:700:b',11,5001]], [1001], 1],
        'exact_partial_partition' => [[['refund:300:a',11,5001],['chargeback:700:b',11,5001]], [1001], 2],
        'idempotent_replay' => [[['refund:700:a',11,5001],['refund:700:a',11,5001]], [1001], 2],
        'different_sellers_same_order' => [[['refund:1000:a',11,5001],['refund:1000:b',11,5002]], [1001], 2],
        'independent_buyers' => [[['refund:1000:a',11,5001],['refund:1000:b',22,6001]], [1001,2001], 2],
        'buyer_intake_vs_dispute' => [[['claim',11,5001],['chargeback:700:b',11,5001]], [1001], null],
        'unknown_result_vs_new_refund' => [[['transition:a:outcome_unknown',11,5001],['refund:400:b',11,5001]], [1001], 1],
        'release_vs_new_refund' => [[['transition:a:released',11,5001],['refund:700:b',11,5001]], [1001], null],
        'funding_vs_new_refund' => [[['transition:a:funded',11,5001],['refund:400:b',11,5001]], [1001], 1],
        'confirmation_vs_new_refund' => [[['transition:a:confirmed',11,5001],['refund:400:b',11,5001]], [1001], 1],
    ] as $name => [$operations, $barriers, $expectedSuccesses]) {
        seedAllowance($db);
        if (in_array($name, ['unknown_result_vs_new_refund', 'release_vs_new_refund', 'funding_vs_new_refund', 'confirmation_vs_new_refund'], true)) {
            $operation = $service->reserve(5001, 'a', 'refund', '700');
            if ($name !== 'release_vs_new_refund') {
                $service->transition(5001, 'a', 'funding_pending', 'approval-a', 'approved-policy:a', 'finance:fixture');
                $db->exec("INSERT INTO refund_funding_evidence(refund_operation_id,seller_id,amount_minor,currency,reference,verified_at) VALUES ({$operation->id},33,700,'PKR','evidence-funded',UTC_TIMESTAMP())");
                if ($name !== 'funding_vs_new_refund') {
                    $service->transition(5001, 'a', 'funded', 'funded-a', 'evidence-funded');
                    $db->exec("INSERT INTO refund_submission_evidence(refund_operation_id,amount_minor,currency,provider_account_reference,provider_operation_reference,payment_reference,reference,authorized_at) VALUES ({$operation->id},700,'PKR','fixture-account','original-attempt','payment-1001','submission-a',UTC_TIMESTAMP())");
                    $service->transition(5001, 'a', 'submitted', 'submitted-a', 'submission-a');
                    if ($name === 'confirmation_vs_new_refund') {
                        $service->transition(5001, 'a', 'outcome_unknown', 'timeout-a', 'timeout:a');
                        $db->exec("INSERT INTO refund_execution_evidence(refund_operation_id,amount_minor,currency,provider_account_reference,provider_operation_reference,payment_reference,outcome,reference,verified_at) VALUES ({$operation->id},700,'PKR','fixture-account','original-attempt','payment-1001','confirmed','evidence-confirmed',UTC_TIMESTAMP())");
                    }
                }
            }
        }
        $case = runContenders($admin, $db, $operations, 'refund_allowance_worker.php', 'orders', $barriers);
        $successes = count(array_filter($case['results'], fn ($r) => $r['result'] === 'ok'));
        if ($expectedSuccesses !== null) { checkFixture($successes === $expectedSuccesses, 'Unexpected accepted operations in '.$name); }
        foreach ($case['results'] as $result) { checkFixture($result['result'] === 'ok' || ($result['result'] === 'denied' && $result['status'] === 409), 'Unexpected contender failure.'); }
        $balances = $db->query("SELECT e.order_detail_id,e.net_minor,COALESCE(SUM(CASE WHEN r.state<>'released' THEN r.amount_minor ELSE 0 END),0) AS consumed FROM refund_entitlements e LEFT JOIN refund_operations r ON r.refund_entitlement_id=e.id GROUP BY e.id")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($balances as $balance) { checkFixture(bccomp((string) $balance['consumed'], (string) $balance['net_minor'], 0) <= 0, 'Allowance overspent in '.$name); }
        if ($name === 'idempotent_replay') { checkFixture($case['results'][0]['id'] === $case['results'][1]['id'] && (int) $db->query('SELECT COUNT(*) FROM refund_operations')->fetchColumn() === 1, 'Idempotency created a duplicate.'); }
        if ($name === 'buyer_intake_vs_dispute') { checkFixture((int) $db->query('SELECT COUNT(*) FROM refund_requests')->fetchColumn() === 1, 'Buyer review intake was lost.'); }
        $case['balances'] = $balances; $case['status'] = 'PASS'; $receipt['cases'][$name] = $case;
    }
    seedAllowance($db);
    $db->exec("CREATE TRIGGER fail_event BEFORE INSERT ON refund_operation_events FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture event failure'");
    $failed = false;
    try { (new App\Services\RefundIntake())->submit((new App\Models\User())->setRawAttributes(['id'=>11,'banned'=>false]), 5001, 'Review'); }
    catch (Illuminate\Database\QueryException $e) { $failed = str_contains($e->getMessage(), 'fixture event failure'); }
    checkFixture($failed && (int) $db->query('SELECT COUNT(*) FROM refund_requests')->fetchColumn() === 0 && (int) $db->query('SELECT COUNT(*) FROM refund_operations')->fetchColumn() === 0 && $app->make('db')->connection()->transactionLevel() === 0, 'Claim/operation/event rollback was incomplete.');
    $db->exec('DROP TRIGGER fail_event'); $receipt['cases']['claim_operation_event_rollback'] = ['status'=>'PASS'];
    seedAllowance($db);
    $db->exec("INSERT INTO refund_requests(user_id,order_id,order_detail_id,seller_id,reason,refund_amount,refund_status) VALUES (11,1001,5001,33,'Historical paid case',10,1)");
    $denied = false;
    try { $service->reserve(5001, 'unreconciled-history', 'refund', '1000'); }
    catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { $denied = $e->getStatusCode() === 409; }
    checkFixture($denied && (int) $db->query('SELECT COUNT(*) FROM refund_operations')->fetchColumn() === 0, 'Untracked historical refunds permitted new spending.');
    $receipt['cases']['unreconciled_legacy_history_denial'] = ['status'=>'PASS'];

    seedAllowance($db);
    $db->exec('DELETE FROM refund_entitlements');
    $db->exec("INSERT INTO combined_orders(id,user_id,grand_total) VALUES (10,11,218.00)");
    $db->exec("UPDATE orders SET combined_order_id=10,grand_total=218.00,coupon_discount=2.00,payment_status='paid',delivery_status='delivered' WHERE id=1001");
    $db->exec("UPDATE order_details SET quantity=2,price=100.00,tax=10.00,shipping_cost=10.00 WHERE id=5001");
    $db->exec("UPDATE order_details SET quantity=1,price=100.00,tax=0.00,shipping_cost=0.00 WHERE id=5002");
    $case = runContenders($admin, $db, [['issue',11,1001],['issue',11,1001]], 'refund_allowance_worker.php', 'orders', [1001]);
    checkFixture(count(array_filter($case['results'], fn ($r) => $r['result'] === 'ok')) === 2, 'Concurrent entitlement replay did not converge.');
    checkFixture((int) $db->query('SELECT COUNT(*) FROM refund_allocation_snapshots')->fetchColumn() === 2 && (int) $db->query('SELECT COUNT(*) FROM refund_entitlements')->fetchColumn() === 2, 'Concurrent entitlement replay created missing or duplicate rows.');
    checkFixture((string) $db->query('SELECT SUM(net_minor) FROM refund_allocation_snapshots')->fetchColumn() === '21800', 'Concurrent allocations did not conserve the order total.');
    checkFixture($case['results'][0]['ids'] === $case['results'][1]['ids'], 'Concurrent issuer replay returned different snapshots.');
    $case['status'] = 'PASS'; $case['snapshot_count'] = 2; $case['net_minor'] = '21800';
    $receipt['cases']['concurrent_entitlement_snapshot_replay'] = $case;

    seedAllowance($db);
    $db->exec("INSERT INTO combined_orders(id,user_id,grand_total) VALUES (10,11,10.00)");
    $case = runContenders($admin, $db, [['bind',11,10],['bind',11,10]], 'refund_allowance_worker.php', 'combined_orders', [10]);
    checkFixture(count(array_filter($case['results'], fn ($r) => $r['result'] === 'ok')) === 2, 'Concurrent payment binding replay did not converge.');
    checkFixture((int) $db->query('SELECT COUNT(*) FROM refund_payment_bindings')->fetchColumn() === 1, 'Concurrent payment binding created a duplicate.');
    checkFixture($case['results'][0]['id'] === $case['results'][1]['id'], 'Concurrent payment binding returned different rows.');
    $case['status'] = 'PASS'; $case['binding_count'] = 1;
    $receipt['cases']['concurrent_payment_binding_replay'] = $case;
    $receipt['status'] = 'PASS';
} catch (Throwable $e) { $receipt['status'] = 'FAIL'; $receipt['error'] = $e->getMessage(); }
finally {
    if ($admin->inTransaction()) { $admin->rollBack(); }
    $admin->exec("DROP DATABASE IF EXISTS `$database`"); $admin->exec("DROP USER IF EXISTS '$username'@'localhost'");
    $receipt['fixture_database_and_user_removed'] = true; $receipt['finished_at_utc'] = gmdate('c');
    file_put_contents($root.'/docs/implementation/proof/08_innodb_refund_allowance_receipt.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    echo json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
}
exit($receipt['status'] === 'PASS' ? 0 : 1);
