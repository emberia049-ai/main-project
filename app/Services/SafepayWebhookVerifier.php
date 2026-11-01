<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class SafepayWebhookVerifier
{
    /** Verify the current Raast v1 delivery contract before decoding the body. */
    public function verify(string $rawBody, array $headers, array $config, ?CarbonImmutable $now = null): array
    {
        abort_unless(($config['enabled'] ?? false) === true, 503, 'Safepay webhook ingestion is not activated.');
        abort_unless(($config['contract'] ?? null) === 'raast_v1', 503, 'Merchant-confirmed Safepay webhook contract is required.');
        abort_unless($rawBody !== '' && strlen($rawBody) <= (int) ($config['max_body_bytes'] ?? 1048576), 413, 'Invalid webhook body size.');

        $headers = array_change_key_case($headers, CASE_LOWER);
        $eventId = $this->header($headers, 'x-sfpy-event-id');
        $eventType = $this->header($headers, 'x-sfpy-event-type');
        $aggregator = $this->header($headers, 'x-sfpy-aggregator-id');
        $signature = $this->header($headers, 'x-sfpy-signature');
        $timestamp = $this->header($headers, 'x-sfpy-timestamp');
        abort_unless(preg_match('/^[A-Za-z0-9_-]{1,191}$/D', $eventId) === 1, 400, 'Invalid Safepay event id.');
        abort_unless(preg_match('/^(?:payment|refund)\.[a-z_]{1,40}$/D', $eventType) === 1, 400, 'Unsupported Safepay event type.');
        abort_unless(hash_equals((string) ($config['aggregator_id'] ?? ''), $aggregator), 401, 'Safepay aggregator mismatch.');
        abort_unless(preg_match('/^sha256=[a-f0-9]{64}$/D', $signature) === 1, 401, 'Invalid Safepay signature format.');

        try { $signedAt = CarbonImmutable::parse($timestamp); }
        catch (\Throwable) { abort(401, 'Invalid Safepay timestamp.'); }
        $now ??= CarbonImmutable::now('UTC');
        $tolerance = min(900, max(1, (int) ($config['tolerance_seconds'] ?? 300)));
        abort_unless(abs($now->diffInSeconds($signedAt, false)) <= $tolerance, 401, 'Stale Safepay webhook.');

        $verified = false;
        foreach ([$config['secret'] ?? null, $config['previous_secret'] ?? null] as $encodedSecret) {
            if (!is_string($encodedSecret) || $encodedSecret === '') { continue; }
            $secret = base64_decode($encodedSecret, true);
            if ($secret === false || strlen($secret) < 16) { continue; }
            $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
            if (hash_equals($expected, $signature)) { $verified = true; break; }
        }
        abort_unless($verified, 401, 'Safepay signature mismatch.');

        try { $payload = json_decode($rawBody, true, 64, JSON_THROW_ON_ERROR); }
        catch (\Throwable) { abort(400, 'Invalid Safepay JSON.'); }
        abort_unless(is_array($payload)
            && ($payload['identifier'] ?? null) === $eventId
            && ($payload['webhook_event_type'] ?? null) === $eventType
            && ($payload['aggregator_id'] ?? null) === $aggregator, 409, 'Safepay header and body identity mismatch.');

        return ['event_id' => $eventId, 'event_type' => $eventType, 'aggregator_id' => $aggregator,
            'signed_at' => $signedAt, 'payload' => $payload, 'payload_sha256' => hash('sha256', $rawBody)];
    }

    private function header(array $headers, string $name): string
    {
        $value = $headers[$name] ?? '';
        if (is_array($value)) { $value = $value[0] ?? ''; }
        abort_unless(is_string($value) && trim($value) !== '' && strlen($value) <= 255, 400, "Missing $name header.");
        return trim($value);
    }
}
