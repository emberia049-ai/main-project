<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Wallet extends Model {
    use HasFactory;

    protected $fillable = [
        'user_id',
        'amount',
        'payment_method',
        'payment_details',
        'source',
        'description',
        'wallet_id',
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function transactions() {
        return $this->hasMany(WalletTransaction::class);
    }

    public static function accountFor(int $userId, bool $create = true, bool $lock = false): ?self
    {
        $query = self::query()->where('user_id', $userId)->where('offline_payment', 0)->orderByDesc('id');
        if ($lock) $query->lockForUpdate();
        $account = $query->first();
        if ($account || !$create) return $account;

        $account = new self();
        $account->user_id = $userId;
        $openingBalance = 0.0;
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'balance')) {
            $openingBalance = (float) DB::table('users')->where('id', $userId)->value('balance');
        }
        $account->amount = number_format(max(0, $openingBalance), 2, '.', '');
        $account->offline_payment = 0;
        $account->approval = 1;
        $account->save();
        return $lock ? self::query()->whereKey($account->id)->lockForUpdate()->firstOrFail() : $account;
    }

    public static function credit($obj = []) {
        $amount = (float) ($obj['amount'] ?? 0);
        $user_id = (int) ($obj['user_id'] ?? 0);
        $type = $obj['type'] ?? 'credit';
        $source = $obj['source'] ?? 'system';
        $description = $obj['description'] ?? '';
        $wallet_id = $obj['wallet_id'] ?? 0;
        $sourceUserId = $obj['sourceUserId'] ?? (auth()->check() ? auth()->id() : null);

        if (!is_finite($amount) || $amount <= 0 || !$wallet_id) {
            return false;
        }

        try {
            $reference = self::find($wallet_id);
            if (!$reference || ($user_id && $user_id !== (int) $reference->user_id)) {
                return false;
            }
            $beneficiaryId = $user_id ?: (int) $reference->user_id;
            $amount = number_format($amount, 2, '.', '');

            return DB::transaction(function () use ($wallet_id, $amount, $beneficiaryId, $source, $sourceUserId, $description) {
                $user = User::query()->whereKey($beneficiaryId)->lockForUpdate()->first();
                if (!$user) {
                    return false;
                }

                if (str_starts_with((string) $source, 'manual_deposit:')
                    || str_starts_with((string) $source, 'order_cancel_refund:')) {
                    if (WalletTransaction::query()->where('user_id', $beneficiaryId)->where('source', $source)->exists()) return true;
                }

                $wallet = self::accountFor($beneficiaryId, true, true);
                if (!$wallet) return false;

                $wallet->increment('amount', $amount);

                $wallet->transactions()->create([
                    'user_id' => $beneficiaryId,
                    'amount' => $amount,
                    'type' => 'credit',
                    'source' => $source,
                    'source_user_id' => $sourceUserId,
                    'description' => $description,
                ]);

                return true;
            });
        } catch (\Throwable $e) {
            Log::error('Wallet::credit failed: ' . $e->getMessage(), ['wallet_id' => $wallet_id, 'amount' => $amount]);
            return false;
        }
    }

    public static function debit($obj = []) {
        $amount = (float) ($obj['amount'] ?? 0);
        $wallet_id = $obj['wallet_id'] ?? 0;
        $source = $obj['source'] ?? 'system';
        $description = $obj['description'] ?? '';
        $orderId = $obj['order_id'] ?? null;
        $sourceUserId = $obj['sourceUserId'] ?? (auth()->check() ? auth()->id() : null);

        if ($amount <= 0 || !$wallet_id) {
            return false;
        }

        try {
            return DB::transaction(function () use ($wallet_id, $amount, $source, $sourceUserId, $description, $orderId) {
                $reference = self::find($wallet_id);
                if (!$reference) throw new \Exception('Wallet not found.');
                $user = User::query()->whereKey($reference->user_id)->lockForUpdate()->first();
                $wallet = $user ? self::accountFor((int) $reference->user_id, false, true) : null;
                if ($user && (str_starts_with((string) $source, 'legacy_wallet_payment:')
                    || str_starts_with((string) $source, 'wallet_checkout:'))) {
                    if (WalletTransaction::query()->where('user_id', $user->id)->where('source', $source)->exists()) return true;
                }
                $amountString = number_format($amount, 2, '.', '');
                if (!$wallet || bccomp((string) $wallet->amount, $amountString, 2) < 0) {
                    throw new \Exception("Insufficient balance or wallet not found.");
                }

                $wallet->amount = bcsub((string) $wallet->amount, $amountString, 2);
                $wallet->save();

                $wallet->transactions()->create([
                    'user_id' => $wallet->user_id,
                    'order_id' => $orderId,
                    'amount' => $amountString,
                    'type' => 'debit',
                    'source' => $source,
                    'source_user_id' => $sourceUserId,
                    'description' => $description,
                ]);

                return true;
            });
        } catch (\Throwable $e) {
            Log::error('Wallet::debit failed: ' . $e->getMessage(), ['wallet_id' => $wallet_id, 'amount' => $amount]);
            return false;
        }
    }
}
