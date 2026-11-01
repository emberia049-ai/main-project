<?php

namespace App\Services;

use App\Models\CombinedOrder;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Exact, subject-bound wallet payment boundary. No caller-provided amount is authoritative. */
class WalletCheckout
{
    public function pay(User $actor, string $idempotencyKey, ?string $clientAmount, callable $createOrder, callable $finalize): array
    {
        abort_unless($actor->exists && $actor->getAuthIdentifier() !== null && !$actor->banned, 403);
        abort_unless(Schema::hasTable('wallet_payment_attempts') && Schema::hasTable('wallet_transactions'), 503, 'Wallet payment storage is not ready.');
        abort_unless(preg_match('/^[A-Za-z0-9:_-]{16,120}$/D', $idempotencyKey) === 1, 422, 'A durable Idempotency-Key is required.');
        $clientMinor = $clientAmount === null ? null : $this->minor($clientAmount, 422, 'Invalid wallet amount.');

        return DB::transaction(function () use ($actor, $idempotencyKey, $clientMinor, $createOrder, $finalize) {
            $wallet = Wallet::where('user_id', $actor->getAuthIdentifier())->orderByDesc('id')->lockForUpdate()->first();
            abort_unless($wallet, 409, 'Wallet is not available.');

            $attempts = DB::table('wallet_payment_attempts');
            $existing = $attempts->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
            if ($existing) {
                abort_unless((int) $existing->user_id === (int) $actor->getAuthIdentifier()
                    && (int) $existing->wallet_id === (int) $wallet->id && $existing->state === 'committed'
                    && ($clientMinor === null || (string) $existing->amount_minor === $clientMinor), 409, 'Wallet idempotency key conflict.');
                $response = json_decode($existing->response_json, true, 32, JSON_THROW_ON_ERROR);
                abort_unless(is_array($response) && ($response['result'] ?? false) === true
                    && (int) ($response['combined_order_id'] ?? 0) === (int) $existing->combined_order_id, 409, 'Stored wallet receipt is invalid.');
                return ['response' => $response, 'replayed' => true];
            }

            $response = $createOrder();
            abort_unless(is_array($response), 500, 'Order writer returned an invalid result.');
            if (($response['result'] ?? false) !== true) {
                throw new HttpResponseException(response()->json($response));
            }
            $combinedId = filter_var($response['combined_order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            abort_unless($combinedId !== false, 409, 'Order writer did not return a combined order.');
            $combined = CombinedOrder::where('id', (int) $combinedId)->where('user_id', $actor->getAuthIdentifier())->lockForUpdate()->firstOrFail();
            $amountMinor = $this->minor((string) $combined->getRawOriginal('grand_total'), 409, 'Saved order total requires review.');
            abort_unless($clientMinor === null || $clientMinor === $amountMinor, 409, 'Wallet amount does not match the saved order total.');
            $balanceMinor = $this->minor((string) $wallet->getRawOriginal('amount'), 409, 'Wallet balance requires review.');
            abort_unless(bccomp($balanceMinor, $amountMinor, 0) >= 0, 409, 'Insufficient wallet balance.');

            $remaining = bcsub($balanceMinor, $amountMinor, 0);
            DB::table('wallets')->where('id', $wallet->id)->update(['amount' => $this->decimal($remaining), 'updated_at' => now()]);
            DB::table('wallet_transactions')->insert([
                'wallet_id' => $wallet->id, 'user_id' => $actor->getAuthIdentifier(), 'order_id' => $combined->id,
                'amount' => $this->decimal($amountMinor), 'type' => 'debit', 'source' => 'api_order_payment',
                'source_user_id' => $actor->getAuthIdentifier(), 'description' => 'Wallet payment for combined order '.$combined->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $finalize($combined);
            $canonical = ['combined_order_id' => (int) $combined->id, 'result' => true,
                'message' => (string) ($response['message'] ?? 'Order placed successfully')];
            $attempts->insert([
                'user_id' => $actor->getAuthIdentifier(), 'wallet_id' => $wallet->id, 'combined_order_id' => $combined->id,
                'idempotency_key' => $idempotencyKey, 'amount_minor' => $amountMinor, 'currency' => 'PKR',
                'state' => 'committed', 'response_json' => json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return ['response' => $canonical, 'replayed' => false];
        }, 3);
    }

    private function minor(string $decimal, int $status, string $message): string
    {
        abort_unless(preg_match('/^(?:0|[1-9][0-9]{0,15})(?:\.([0-9]{1,2}))?$/D', $decimal, $matches) === 1, $status, $message);
        $minor = ltrim(strtok($decimal, '.').str_pad($matches[1] ?? '', 2, '0'), '0') ?: '0';
        abort_unless(preg_match('/^[1-9][0-9]{0,17}$/D', $minor) === 1, $status, $message);
        return $minor;
    }

    private function decimal(string $minor): string
    {
        $minor = str_pad($minor, 3, '0', STR_PAD_LEFT);
        return substr($minor, 0, -2).'.'.substr($minor, -2);
    }
}
