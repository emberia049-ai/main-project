<?php

namespace App\Services;

use App\Models\SellerWithdrawRequest;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SellerWithdrawRequestService
{
    public function availableAmount(int $sellerId): string
    {
        $shop = Shop::query()->where('user_id', $sellerId)->first();
        if (!$shop) {
            return '0.00';
        }

        $due = bcadd((string) ($shop->admin_to_pay ?? '0'), '0.00', 2);
        $pending = bcadd((string) SellerWithdrawRequest::query()
            ->where('user_id', $sellerId)
            ->where('status', '0')
            ->sum('amount'), '0.00', 2);
        $available = bcsub($due, $pending, 2);

        return bccomp($available, '0.00', 2) < 0 ? '0.00' : $available;
    }

    public function create(User $seller, array $input): SellerWithdrawRequest
    {
        $validated = Validator::make($input, [
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'message' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($seller, $validated): SellerWithdrawRequest {
            $shop = Shop::query()->where('user_id', $seller->getKey())->lockForUpdate()->first();
            if (!$shop) {
                throw ValidationException::withMessages(['amount' => __('A seller shop is required to request a payout.')]);
            }

            $amount = bcadd((string) $validated['amount'], '0.00', 2);
            $minimum = bcadd((string) (get_setting('minimum_seller_amount_withdraw') ?? '0'), '0.00', 2);
            $pending = bcadd((string) SellerWithdrawRequest::query()
                ->where('user_id', $seller->getKey())
                ->where('status', '0')
                ->lockForUpdate()
                ->sum('amount'), '0.00', 2);
            $due = bcadd((string) ($shop->admin_to_pay ?? '0'), '0.00', 2);
            $available = bcsub($due, $pending, 2);

            if (bccomp($amount, $minimum, 2) < 0) {
                throw ValidationException::withMessages(['amount' => __('The requested amount is below the minimum payout amount.')]);
            }
            if (bccomp($available, '0.00', 2) <= 0 || bccomp($amount, $available, 2) > 0) {
                throw ValidationException::withMessages(['amount' => __('The requested amount exceeds the available seller payout balance.')]);
            }

            return SellerWithdrawRequest::query()->create([
                'user_id' => $seller->getKey(),
                'amount' => $amount,
                'message' => $validated['message'] ?? null,
                'status' => '0',
                'viewed' => '0',
            ]);
        });
    }
}
