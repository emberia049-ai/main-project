<?php

require __DIR__.'/phase3_fixture_bootstrap.php';

$app = phase3FixtureApplication();
[$script, $action, $orderId, $readyFile] = $argv;
$ready = ['connection_id' => (int) $app->make('db')->connection()->selectOne('SELECT CONNECTION_ID() AS id')->id];
file_put_contents($readyFile, json_encode($ready));
try {
    $cancelled = (new App\Services\OrderCancellationService())->cancel((int) $orderId);
    echo json_encode(['result' => $cancelled ? 'cancelled' : 'replay'])."\n";
} catch (Throwable $e) {
    echo json_encode(['result' => 'error', 'message' => $e->getMessage()])."\n";
    exit(1);
}
