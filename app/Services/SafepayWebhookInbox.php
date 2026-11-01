<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SafepayWebhookInbox
{
    public function __construct(private SafepayWebhookVerifier $verifier, private Encrypter $encrypter)
    {
    }

    public function accept(string $rawBody, array $headers, ?array $config = null): object
    {
        abort_unless(Schema::hasTable('safepay_webhook_events'), 503, 'Safepay webhook storage is not ready.');
        $verified = $this->verifier->verify($rawBody, $headers, $config ?? config('refunds.safepay.webhook', []));

        return DB::transaction(function () use ($verified, $rawBody) {
            $events = DB::table('safepay_webhook_events');
            $existing = $events->where('event_id', $verified['event_id'])->lockForUpdate()->first();
            if ($existing) {
                abort_unless($existing->event_type === $verified['event_type']
                    && $existing->aggregator_id === $verified['aggregator_id']
                    && hash_equals($existing->payload_sha256, $verified['payload_sha256']), 409, 'Safepay event id conflict.');
                return $existing;
            }
            $id = $events->insertGetId([
                'event_id' => $verified['event_id'], 'event_type' => $verified['event_type'],
                'aggregator_id' => $verified['aggregator_id'], 'payload_sha256' => $verified['payload_sha256'],
                'payload_ciphertext' => $this->encrypter->encryptString($rawBody),
                'signed_at' => $verified['signed_at'], 'received_at' => now(),
            ]);
            return $events->where('id', $id)->first();
        }, 3);
    }

    public function payload(object $event): array
    {
        try { $raw = $this->encrypter->decryptString($event->payload_ciphertext); }
        catch (\Throwable) { abort(409, 'Stored Safepay payload cannot be authenticated.'); }
        abort_unless(hash_equals($event->payload_sha256, hash('sha256', $raw)), 409, 'Stored Safepay payload integrity failure.');
        $payload = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        abort_unless(is_array($payload), 409);
        return $payload;
    }
}
