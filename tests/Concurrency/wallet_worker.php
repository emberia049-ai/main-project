<?php

require __DIR__.'/address_bootstrap.php';
$app = addressFixtureApplication();
$app->bind('db.schema', fn () => $app->make('db')->connection()->getSchemaBuilder());
[$script, $action, $owner, $target, $readyFile] = $argv;
$ready = ['connection_id' => (int) $app->make('db')->connection()->selectOne('SELECT CONNECTION_ID() AS id')->id];
file_put_contents($readyFile, json_encode($ready));
try {
    [, $key, $combinedId, $amount] = explode('|', $action);
    $actor = (new App\Models\User())->setRawAttributes(['id' => (int) $owner, 'banned' => false]); $actor->exists = true;
    $result = (new App\Services\WalletCheckout())->pay($actor, $key, $amount,
        function () use ($app, $combinedId, $owner, $amount) {
            $app->make('db')->table('combined_orders')->insert(['id' => (int) $combinedId, 'user_id' => (int) $owner, 'grand_total' => $amount]);
            return ['result' => true, 'combined_order_id' => (int) $combinedId, 'message' => 'Placed'];
        }, fn () => null);
    echo json_encode(['result' => 'ok', 'combined_order_id' => $result['response']['combined_order_id'], 'replayed' => $result['replayed']])."\n";
} catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
    echo json_encode(['result' => 'denied', 'status' => $e->getStatusCode()])."\n";
} catch (Throwable $e) {
    echo json_encode(['result' => 'error', 'message' => $e->getMessage()])."\n"; exit(1);
}
