<?php

namespace App\Services;

use App\Contracts\RefundProvider;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\RequestOptions;

/** Contract-driven Safepay adapter. Disabled until merchant-specific endpoint contract is configured. */
class SafepayRefundProvider implements RefundProvider
{
    public function __construct(private ClientInterface $client, private array $config)
    {
    }

    public function submit(array $instruction): array
    {
        $instruction = $this->instruction($instruction, true);
        $response = $this->request('POST', $this->endpoint('submit_path', $instruction), [
            RequestOptions::JSON => ['currency' => $instruction['currency'], 'amount' => (int) $instruction['amount_minor']],
            'headers' => ['Idempotency-Key' => $instruction['idempotency_key']],
        ]);
        $reference = $this->stringAt($response, $this->config['operation_reference_path'] ?? 'data.action.request_id');
        abort_unless($reference !== null, 502, 'Safepay response did not identify the original refund operation.');
        return ['state' => 'submitted', 'provider' => 'safepay', 'provider_account_reference' => $this->account(),
            'provider_operation_reference' => $reference, 'payment_reference' => $instruction['payment_reference'],
            'amount_minor' => $instruction['amount_minor'], 'currency' => $instruction['currency'],
            'evidence_reference' => 'safepay-submit:sha256:'.hash('sha256', json_encode($response, JSON_THROW_ON_ERROR))];
    }

    public function reconcile(array $instruction): array
    {
        $instruction = $this->instruction($instruction, false);
        abort_unless(isset($instruction['provider_operation_reference']) && preg_match('/^[A-Za-z0-9_-]{1,255}$/D', $instruction['provider_operation_reference']), 422);
        $response = $this->request('GET', $this->endpoint('reconcile_path', $instruction));
        $reference = $this->stringAt($response, $this->config['operation_reference_path'] ?? 'data.action.request_id');
        abort_unless(hash_equals($instruction['provider_operation_reference'], (string) $reference), 409, 'Safepay reconciliation does not match the original refund operation.');
        $providerState = $this->stringAt($response, $this->config['state_path'] ?? 'data.refund.state');
        $outcome = match ($providerState) {
            'REFUND_COMPLETED', 'TRACKER_REFUNDED', 'TRACKER_PARTIAL_REFUND' => 'confirmed',
            'REFUND_FAILED', 'REFUND_CANCELED' => 'failed',
            default => 'outcome_unknown',
        };
        return ['state' => $outcome, 'provider' => 'safepay', 'provider_account_reference' => $this->account(),
            'provider_operation_reference' => $reference, 'payment_reference' => $instruction['payment_reference'],
            'amount_minor' => $instruction['amount_minor'], 'currency' => $instruction['currency'],
            'evidence_reference' => 'safepay-reconcile:sha256:'.hash('sha256', json_encode($response, JSON_THROW_ON_ERROR))];
    }

    private function instruction(array $instruction, bool $submission): array
    {
        $this->configuration();
        foreach (['payment_reference', 'amount_minor', 'currency'] as $field) {
            abort_unless(isset($instruction[$field]) && is_string($instruction[$field]) && $instruction[$field] !== '', 422);
        }
        abort_unless(preg_match('/^track_[A-Za-z0-9-]{1,240}$/D', $instruction['payment_reference']) === 1, 422, 'Safepay tracker required.');
        abort_unless(preg_match('/^[1-9][0-9]{0,17}$/D', $instruction['amount_minor']) === 1 && $instruction['currency'] === 'PKR', 422);
        if ($submission) {
            abort_unless(isset($instruction['idempotency_key']) && preg_match('/^[A-Za-z0-9:_-]{16,120}$/D', $instruction['idempotency_key']) === 1, 422, 'Durable idempotency key required.');
        }
        return $instruction;
    }

    private function configuration(): void
    {
        abort_unless(($this->config['enabled'] ?? false) === true, 503, 'Safepay refunds are not activated.');
        $base = rtrim((string) ($this->config['base_url'] ?? ''), '/');
        $allowed = ['https://sandbox.api.getsafepay.com', 'https://api.getsafepay.com'];
        abort_unless(in_array($base, $allowed, true), 503, 'Unapproved Safepay host.');
        abort_unless($base !== $allowed[1] || ($this->config['production_approved'] ?? false) === true, 503, 'Production Safepay onboarding is not approved.');
        abort_unless($this->account() !== '' && trim((string) ($this->config['secret'] ?? '')) !== '', 503, 'Safepay merchant credentials are not configured.');
    }

    private function endpoint(string $key, array $instruction): string
    {
        $template = (string) ($this->config[$key] ?? '');
        abort_unless(str_starts_with($template, '/') && !str_contains($template, '://') && str_contains($template, '{payment_reference}'), 503, 'Merchant-confirmed Safepay endpoint contract is required.');
        $path = str_replace(['{payment_reference}', '{provider_operation_reference}'], [rawurlencode($instruction['payment_reference']), rawurlencode($instruction['provider_operation_reference'] ?? '')], $template);
        abort_unless(!str_contains($path, '{'), 503, 'Safepay endpoint parameters are incomplete.');
        return rtrim((string) $this->config['base_url'], '/').$path;
    }

    private function request(string $method, string $url, array $options = []): array
    {
        $options['headers'] = array_merge($options['headers'] ?? [], ['Accept' => 'application/json', 'X-SFPY-MERCHANT-SECRET' => (string) $this->config['secret']]);
        $options[RequestOptions::TIMEOUT] = min(30, max(1, (int) ($this->config['timeout'] ?? 10)));
        $options[RequestOptions::CONNECT_TIMEOUT] = min(10, $options[RequestOptions::TIMEOUT]);
        $options[RequestOptions::HTTP_ERRORS] = true;
        $decoded = json_decode((string) $this->client->request($method, $url, $options)->getBody(), true, 64, JSON_THROW_ON_ERROR);
        abort_unless(is_array($decoded), 502, 'Invalid Safepay response.');
        return $decoded;
    }

    private function stringAt(array $payload, string $path): ?string
    {
        $value = $payload;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) { return null; }
            $value = $value[$segment];
        }
        return is_string($value) && $value !== '' ? $value : null;
    }

    private function account(): string
    {
        return trim((string) ($this->config['merchant_account_reference'] ?? ''));
    }
}
