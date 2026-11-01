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

    public static function credit($obj = []) {
        $amount = (float) ($obj['amount'] ?? 0);
        $user_id = $obj['user_id'] ?? 0;
        $type = $obj['type'] ?? 'credit';
        $source = $obj['source'] ?? 'system';
        $description = $obj['description'] ?? '';
        $wallet_id = $obj['wallet_id'] ?? 0;
        $sourceUserId = $obj['sourceUserId'] ?? (auth()->check() ? auth()->id() : null);

        if ($amount <= 0 || !$wallet_id) {
            return false;
        }

        try {
            return DB::transaction(function () use ($wallet_id, $amount, $user_id, $source, $sourceUserId, $description) {
                $wallet = self::where('id', $wallet_id)->lockForUpdate()->first();

                if (!$wallet) {
                    return false;
                }

                $wallet->increment('amount', $amount);

                $wallet->transactions()->create([
                    'user_id' => $user_id ?: $wallet->user_id,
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
        $sourceUserId = $obj['sourceUserId'] ?? (auth()->check() ? auth()->id() : null);

        if ($amount <= 0 || !$wallet_id) {
            return false;
        }

        try {
            return DB::transaction(function () use ($wallet_id, $amount, $source, $sourceUserId, $description) {
                $wallet = self::where('id', $wallet_id)->lockForUpdate()->first();

                if (!$wallet || $wallet->amount < $amount) {
                    throw new \Exception("Insufficient balance or wallet not found.");
                }

                $wallet->decrement('amount', $amount);

                $wallet->transactions()->create([
                    'user_id' => $wallet->user_id,
                    'amount' => $amount,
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
