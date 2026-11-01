<?php

require __DIR__.'/address_bootstrap.php';
$app = addressFixtureApplication();
$app->bind('db.schema', fn () => $app->make('db')->connection()->getSchemaBuilder());
$app->instance(\Illuminate\Contracts\Validation\Factory::class, new \Illuminate\Validation\Factory(new \Illuminate\Translation\Translator(new \Illuminate\Translation\ArrayLoader(), 'en'), $app));
[$script, $action, $owner, $target, $readyFile] = $argv;
$ready = ['connection_id' => (int) $app->make('db')->connection()->selectOne('SELECT CONNECTION_ID() AS id')->id];
file_put_contents($readyFile, json_encode($ready));
try {
    $service = new App\Services\RefundAllowance();
    $parts = explode(':', $action);
    if ($parts[0] === 'bind') {
        $inbox = new App\Services\SafepayWebhookInbox(new App\Services\SafepayWebhookVerifier(), new Illuminate\Encryption\Encrypter(str_repeat('k', 32), 'AES-256-CBC'));
        $producer = new App\Services\RefundTrustedEvidence($inbox, new App\Services\RefundEntitlementIssuer(), $service);
        $binding = $producer->bindPayment((int) $target, ['provider_account_reference' => 'agg_fixture',
            'payment_reference' => 'pm_fixture_10', 'amount_minor' => '1000', 'currency' => 'PKR', 'binding_reference' => 'checkout:fixture:10']);
        echo json_encode(['result' => 'ok', 'id' => $binding->id])."\n";
        exit(0);
    } elseif ($parts[0] === 'issue') {
        $snapshots = (new App\Services\RefundEntitlementIssuer())->issueDeliveredOrder((int) $target, [
            'provider' => 'safepay', 'provider_account_reference' => 'merchant:fixture', 'payment_reference' => 'track_fixture_payment',
            'capture_reference' => 'capture:fixture', 'combined_order_id' => 10, 'total_minor' => '21800', 'currency' => 'PKR',
            'status' => 'captured', 'verified_at' => '2026-10-25 12:00:00',
        ], ['status' => 'delivered', 'reference' => 'delivery:fixture', 'verified_at' => '2026-10-25 13:00:00']);
        echo json_encode(['result' => 'ok', 'ids' => array_map(fn ($snapshot) => $snapshot->id, $snapshots)])."\n";
        exit(0);
    } elseif ($parts[0] === 'claim') {
        $user = (new App\Models\User())->setRawAttributes(['id' => (int) $owner, 'banned' => false]);
        $claim = (new App\Services\RefundIntake())->submit($user, (int) $target, 'Concurrent monetary review')['claim'];
        $operation = App\Models\RefundOperation::where('refund_request_id', $claim->id)->first();
    } elseif ($parts[0] === 'transition') {
        $operation = $service->transition((int) $target, $parts[1], $parts[2], 'event-'.$parts[2], 'evidence-'.$parts[2], 'finance:fixture');
    } else {
        [$kind, $amount, $key] = $parts;
        $operation = $service->reserve((int) $target, $key, $kind, $amount);
    }
    echo json_encode(['result' => 'ok', 'id' => $operation?->id, 'amount_minor' => $operation?->amount_minor, 'state' => $operation?->state])."\n";
} catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
    echo json_encode(['result' => 'denied', 'status' => $e->getStatusCode()])."\n";
} catch (Throwable $e) {
    echo json_encode(['result' => 'error', 'message' => $e->getMessage()])."\n";
    exit(1);
}
