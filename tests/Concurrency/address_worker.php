<?php

require __DIR__.'/address_bootstrap.php';
$app = addressFixtureApplication();
[$script, $operation, $owner, $target, $readyFile] = $argv;
$user = (new App\Models\User())->setRawAttributes(['id' => (int) $owner, 'user_type' => 'customer', 'banned' => false]);
$connection = $app->make('db')->connection();
$ready = ['ready' => true, 'connection_id' => (int) $connection->selectOne('SELECT CONNECTION_ID() AS id')->id];
file_put_contents($readyFile, json_encode($ready));
echo json_encode($ready)."\n";
flush();
try {
    match ($operation) {
        'default' => $app->make(App\Services\AddressAccess::class)->makeDefault($user, (int) $target),
        'bind' => $app->make(App\Services\CartAddressBinding::class)->bind($user, (int) $target),
        'delete' => $app->make(App\Services\AddressAccess::class)->deleteOwned($user, (int) $target),
        default => throw new RuntimeException('Unknown fixture operation.'),
    };
    echo json_encode(['result' => 'ok', 'operation' => $operation])."\n";
} catch (Illuminate\Database\Eloquent\ModelNotFoundException $e) {
    echo json_encode(['result' => 'denied', 'status' => 404, 'operation' => $operation])."\n";
} catch (Throwable $e) {
    echo json_encode(['result' => 'error', 'message' => $e->getMessage()])."\n";
    exit(1);
}
