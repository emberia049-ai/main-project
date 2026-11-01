<?php

require __DIR__.'/address_bootstrap.php';
$app = addressFixtureApplication();
$app->make('config')->set('commerce.earning_admin_user_id', 1);
[$script, $action, $owner, $target, $readyFile] = $argv;
$ready = ['connection_id' => (int) $app->make('db')->connection()->selectOne('SELECT CONNECTION_ID() AS id')->id];
file_put_contents($readyFile, json_encode($ready));
try {
    $actor = (new App\Models\User())->setRawAttributes(['id' => (int) $owner, 'user_type' => 'seller']); $actor->exists = true;
    $order = (new App\Services\DeliveryEarning())->deliver((int) $target, $actor);
    echo json_encode(['result' => 'ok', 'order_id' => (int) $order->id, 'status' => $order->delivery_status])."\n";
} catch (Throwable $e) {
    echo json_encode(['result' => 'error', 'message' => $e->getMessage()])."\n"; exit(1);
}
