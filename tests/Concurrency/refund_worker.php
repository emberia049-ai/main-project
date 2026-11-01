<?php

require __DIR__.'/address_bootstrap.php';
$app = addressFixtureApplication();
$app->instance(\Illuminate\Contracts\Validation\Factory::class, new \Illuminate\Validation\Factory(new \Illuminate\Translation\Translator(new \Illuminate\Translation\ArrayLoader(), 'en'), $app));
[$script, $operation, $owner, $target, $readyFile] = $argv;
$user = (new App\Models\User())->setRawAttributes(['id' => (int) $owner, 'banned' => false]);
$ready = ['connection_id' => (int) $app->make('db')->connection()->selectOne('SELECT CONNECTION_ID() AS id')->id];
file_put_contents($readyFile, json_encode($ready));
try {
    if ($operation !== 'submit') { throw new RuntimeException('Unknown refund fixture operation'); }
    $result = $app->make(App\Services\RefundIntake::class)->submit($user, (int) $target, 'Synthetic contender');
    echo json_encode(['result' => 'ok', 'claim_id' => $result['claim']->id, 'created' => $result['created'], 'amount' => $result['claim']->refund_amount])."\n";
} catch (Throwable $e) {
    echo json_encode(['result' => 'error', 'message' => $e->getMessage()])."\n";
    exit(1);
}
