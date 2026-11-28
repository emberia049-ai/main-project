<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PayoutSettlement
{
    public function ensureTable(): void
    {
        if (!Schema::hasTable('settlement_entries')) {
            (require base_path('database/migrations/2026_11_25_110000_create_settlement_entries.php'))->up();
        }
    }

    public function ensureWalletCanCoverPaidPayout(int $userId, string $amount): void
    {
        $payout = number_format((float) $amount, 2, '.', '');
        if (bccomp($payout, '0', 2) !== 1) {
            throw new HttpException(409, 'A paid payout must have a positive amount.');
        }

        if (!User::query()->whereKey($userId)->exists()) {
            throw new HttpException(409, 'The payout beneficiary no longer exists.');
        }

        $wallet = Wallet::query()->where('user_id', $userId)->latest('id')->first();
        $available = number_format((float) ($wallet->amount ?? 0), 2, '.', '');
        if (!$wallet || bccomp($available, $payout, 2) === -1) {
            throw new HttpException(409, 'The wallet balance is not enough for this payout.');
        }
    }

    public function debitPaidPayout(string $kind, int $requestId, int $userId, string $amount, ?int $actorId): void
    {
        $this->ensureTable();
        $payout = number_format((float) $amount, 2, '.', '');
        if (bccomp($payout, '0', 2) !== 1) {
            throw new HttpException(409, 'A paid payout must have a positive amount.');
        }

        $reference = $kind.':'.$requestId;
        $record = function () use ($kind, $requestId, $userId, $payout, $actorId, $reference) {
            if (DB::table('settlement_entries')->where('reference', $reference)->lockForUpdate()->exists()) {
                return;
            }

            $user = User::query()->whereKey($userId)->lockForUpdate()->first();
            if (!$user) {
                throw new HttpException(409, 'The payout beneficiary no longer exists.');
            }

            $wallet = Wallet::query()->where('user_id', $userId)->latest('id')->lockForUpdate()->first();
            $available = number_format((float) ($wallet->amount ?? 0), 2, '.', '');
            if (!$wallet || bccomp($available, $payout, 2) === -1) {
                throw new HttpException(409, 'The wallet balance is not enough for this payout.');
            }

            $wallet->amount = bcsub($available, $payout, 2);
            $wallet->save();

            $transactionId = DB::table('wallet_transactions')->insertGetId([
                'wallet_id' => $wallet->id,
                'user_id' => $userId,
                'order_id' => null,
                'amount' => $payout,
                'type' => 'debit',
                'source' => $reference,
                'source_user_id' => $actorId,
                'description' => str_replace('_', ' ', $kind).' request #'.$requestId.' paid',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('settlement_entries')->insert([
                'reference' => $reference,
                'kind' => $kind,
                'payout_request_id' => $requestId,
                'user_id' => $userId,
                'wallet_id' => $wallet->id,
                'wallet_transaction_id' => $transactionId,
                'amount' => $payout,
                'entry_type' => 'debit',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        };

        if (DB::transactionLevel() > 0) {
            $record();

            return;
        }

        DB::transaction($record);
    }
}
