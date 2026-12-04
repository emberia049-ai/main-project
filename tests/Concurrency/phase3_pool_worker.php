<?php

require __DIR__.'/phase3_fixture_bootstrap.php';

$app = phase3FixtureApplication();
$app->make('config')->set('payments.stripe', ['type' => 'gateway', 'enabled' => true]);
[$script, $action, $customerId, $productId, $readyFile] = $argv;
$ready = ['connection_id' => (int) $app->make('db')->connection()->selectOne('SELECT CONNECTION_ID() AS id')->id];
file_put_contents($readyFile, json_encode($ready));
try {
    $customer = App\Models\User::findOrFail((int) $customerId);
    (new App\Services\CustomerCheckout())->place($customer, [
        'name' => 'Pool Buyer',
        'phone' => '03000000000',
        'address' => '1 Pool Road',
        'payment_method' => 'stripe',
    ]);
    echo json_encode(['result' => 'ok', 'customer' => (int) $customerId])."\n";
} catch (Illuminate\Validation\ValidationException $e) {
    echo json_encode(['result' => 'denied', 'errors' => $e->errors()])."\n";
} catch (Throwable $e) {
    echo json_encode(['result' => 'error', 'message' => $e->getMessage()])."\n";
    exit(1);
}
