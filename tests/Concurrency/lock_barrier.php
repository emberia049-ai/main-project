<?php

function checkFixture(bool $condition, string $message): void
{
    if (!$condition) { throw new RuntimeException($message); }
}

function runContenders(PDO $monitor, PDO $db, array $operations, string $worker = 'address_worker.php', string $barrier = 'users', ?array $barrierIds = null): array
{
    $children = [];
    checkFixture(in_array($barrier, ['users', 'orders', 'order_details', 'combined_orders', 'wallets', 'product_stocks'], true), 'Unknown barrier table.');
    checkFixture(in_array($worker, ['address_worker.php', 'refund_worker.php', 'refund_allowance_worker.php', 'wallet_worker.php', 'earning_worker.php', 'stock_worker.php'], true), 'Unknown worker.');
    $owners = array_unique(array_map('intval', $barrierIds ?? array_column($operations, 1)));
    $db->beginTransaction();
    $db->query('SELECT id FROM '.$barrier.' WHERE id IN ('.implode(',', $owners).') ORDER BY id FOR UPDATE')->fetchAll();
    try {
        foreach ($operations as [$operation, $owner, $target]) {
            $readyFile = dirname(__DIR__, 2).'/.runtime/address-innodb-20261025/ready-'.bin2hex(random_bytes(8)).'.json';
            $args = [PHP_BINARY, '-d', 'xdebug.mode=off', '-d', 'allow_url_fopen=0', '-d', 'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect', __DIR__.'/'.$worker, $operation, (string) $owner, (string) $target, $readyFile];
            $process = proc_open($args, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__, 2), null, ['bypass_shell' => true, 'create_no_window' => true]);
            checkFixture(is_resource($process), 'Could not start independent PHP contender.');
            fclose($pipes[0]); stream_set_blocking($pipes[1], false); stream_set_blocking($pipes[2], false);
            $children[] = ['process' => $process, 'out' => $pipes[1], 'err' => $pipes[2], 'buffer' => '', 'connection' => null, 'ready_file' => $readyFile];
        }
        $deadline = microtime(true) + 10;
        do {
            foreach ($children as &$child) {
                // Windows anonymous pipes can block despite nonblocking mode.
                if ($child['connection'] === null && is_file($child['ready_file'])) {
                    $first = json_decode(file_get_contents($child['ready_file']), true);
                    $child['connection'] = $first['connection_id'] ?? null;
                }
            }
            unset($child);
            $ids = array_filter(array_column($children, 'connection'));
            if (count($ids) === 2) {
                $waiting = (int) $monitor->query('SELECT COUNT(DISTINCT t.PROCESSLIST_ID) FROM performance_schema.data_locks l JOIN performance_schema.threads t ON t.THREAD_ID=l.THREAD_ID WHERE l.LOCK_STATUS=\'WAITING\' AND t.PROCESSLIST_ID IN ('.implode(',', $ids).')')->fetchColumn();
                if ($waiting === 2) { break; }
            }
            usleep(10000);
        } while (microtime(true) < $deadline);
        $diagnostics = [];
        foreach ($children as $child) {
            $diagnostics[] = ['connection' => $child['connection'], 'running' => proc_get_status($child['process'])['running']];
        }
        checkFixture(count($ids) === 2 && count(array_unique($ids)) === 2 && ($waiting ?? 0) === 2, 'Both independent contenders did not reach the InnoDB lock barrier: '.json_encode(['waiting' => $waiting ?? 0, 'workers' => $diagnostics, 'processes' => $monitor->query('SELECT ID,COMMAND,STATE,INFO FROM information_schema.PROCESSLIST')->fetchAll(PDO::FETCH_ASSOC), 'transactions' => $monitor->query('SELECT trx_mysql_thread_id,trx_state,trx_query FROM information_schema.INNODB_TRX')->fetchAll(PDO::FETCH_ASSOC)]));
        $db->commit();
        $results = [];
        foreach ($children as &$child) {
            $deadline = microtime(true) + 20;
            do {
                $status = proc_get_status($child['process']);
                if (!$status['running']) { break; }
                usleep(10000);
            } while (microtime(true) < $deadline);
            checkFixture(!$status['running'], 'Contender exceeded its bounded deadline.');
            $child['buffer'] .= stream_get_contents($child['out']);
            $stderr = stream_get_contents($child['err']);
            $lines = array_filter(explode("\n", trim($child['buffer'])));
            $last = json_decode(end($lines), true);
            checkFixture($status['exitcode'] === 0 && ($last['result'] ?? 'error') !== 'error', 'Contender failure: '.$stderr.' '.json_encode($last));
            $results[] = $last;
        }
        unset($child);

        return ['connection_ids' => $ids, 'simultaneous_innodb_waiters' => $waiting, 'results' => $results];
    } finally {
        if ($db->inTransaction()) { $db->rollBack(); }
        foreach ($children as $child) {
            if (proc_get_status($child['process'])['running']) { proc_terminate($child['process']); }
            fclose($child['out']); fclose($child['err']); proc_close($child['process']);
            if (is_file($child['ready_file'])) { unlink($child['ready_file']); }
        }
    }
}

