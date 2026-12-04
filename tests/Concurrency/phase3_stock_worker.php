<?php

require __DIR__.'/phase3_fixture_bootstrap.php';

$app = phase3FixtureApplication();
[$script, $action, $owner, $target, $readyFile] = $argv;
$ready = ['connection_id' => (int) $app->make('db')->connection()->selectOne('SELECT CONNECTION_ID() AS id')->id];
file_put_contents($readyFile, json_encode($ready));
try {
    [, $marker] = explode('|', $action);
    $cart = new App\Models\Cart();
    $cart->product_id = 1;
    $cart->variation = 'A';
    $cart->quantity = 1;
    $app->make('db')->transaction(function () use ($app, $cart, $marker) {
        (new App\Services\CheckoutStock())->reserve(collect([$cart]));
        $app->make('db')->table('order_markers')->insert(['id' => (int) $marker]);
    });
    echo json_encode(['result' => 'ok', 'marker' => (int) $marker])."\n";
} catch (App\Exceptions\StockUnavailable $e) {
    echo json_encode(['result' => 'denied', 'message' => $e->getMessage()])."\n";
} catch (Throwable $e) {
    echo json_encode(['result' => 'error', 'message' => $e->getMessage()])."\n";
    exit(1);
}
