<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $walletApprovalWasPresent = Schema::hasTable('wallets') && Schema::hasColumn('wallets', 'approval');
        if (Schema::hasTable('wallets')) {
            Schema::table('wallets', function (Blueprint $table): void {
                if (!Schema::hasColumn('wallets', 'approval')) $table->boolean('approval')->default(0);
                if (!Schema::hasColumn('wallets', 'offline_payment')) $table->boolean('offline_payment')->default(0);
                if (!Schema::hasColumn('wallets', 'reciept')) $table->string('reciept')->nullable();
            });
        }

        if (!Schema::hasTable('customer_wallet_deposit_requests')) {
            Schema::create('customer_wallet_deposit_requests', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id');
                $table->decimal('amount', 20, 2);
                $table->string('status', 20)->default('pending');
                $table->string('payment_method')->nullable();
                $table->string('payment_reference')->nullable();
                $table->string('request_hash', 64)->nullable();
                $table->unsignedBigInteger('source_wallet_id')->nullable()->unique('deposit_requests_source_wallet_uq');
                $table->string('payment_receipt')->nullable();
                $table->string('idempotency_key', 120)->nullable();
                $table->timestamps();
                $table->index(['user_id', 'status'], 'deposit_requests_user_status_idx');
                $table->unique(['user_id', 'idempotency_key'], 'deposit_requests_user_idempotency_uq');
            });
        } else {
            if (!Schema::hasColumn('customer_wallet_deposit_requests', 'idempotency_key')) {
                Schema::table('customer_wallet_deposit_requests', function (Blueprint $table): void {
                    $table->string('idempotency_key', 120)->nullable();
                    $table->unique(['user_id', 'idempotency_key'], 'deposit_requests_user_idempotency_uq');
                });
            }
            if (!Schema::hasColumn('customer_wallet_deposit_requests', 'payment_reference')) {
                Schema::table('customer_wallet_deposit_requests', function (Blueprint $table): void {
                    $table->string('payment_reference')->nullable();
                });
            }
            if (!Schema::hasColumn('customer_wallet_deposit_requests', 'request_hash')) {
                Schema::table('customer_wallet_deposit_requests', function (Blueprint $table): void {
                    $table->string('request_hash', 64)->nullable();
                });
            }
            if (!Schema::hasColumn('customer_wallet_deposit_requests', 'source_wallet_id')) {
                Schema::table('customer_wallet_deposit_requests', function (Blueprint $table): void {
                    $table->unsignedBigInteger('source_wallet_id')->nullable()->unique('deposit_requests_source_wallet_uq');
                });
            }
        }

        if (Schema::hasTable('wallets') && Schema::hasTable('customer_wallet_deposit_requests')
            && Schema::hasColumn('wallets', 'offline_payment')) {
            DB::table('wallets')->where('offline_payment', 1)->orderBy('id')->chunkById(500, function ($walletRows) use ($walletApprovalWasPresent): void {
                $now = now();
                $rows = $walletRows->map(static fn ($wallet): array => [
                    'user_id' => $wallet->user_id,
                    'amount' => $wallet->amount,
                    'status' => !$walletApprovalWasPresent || $wallet->approval === null
                        ? 'needs_review'
                        : ((int) $wallet->approval === 1 ? 'approved' : 'pending'),
                    'payment_method' => $wallet->payment_method ?? null,
                    'payment_reference' => $wallet->payment_details ?? null,
                    'payment_receipt' => $wallet->reciept ?? null,
                    'source_wallet_id' => $wallet->id,
                    'created_at' => $wallet->created_at ?? $now,
                    'updated_at' => $wallet->updated_at ?? $now,
                ])->all();
                if ($rows) DB::table('customer_wallet_deposit_requests')->insertOrIgnore($rows);
            });
        }
    }

    public function down(): void
    {
        // Keep additive compatibility fields and request idempotency data on rollback.
    }
};
