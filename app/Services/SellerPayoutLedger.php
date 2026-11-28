<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SellerPayoutLedger
{
    public function ensureTable(): void
    {
        if (!Schema::hasTable('seller_payout_requests')) {
            (require base_path('database/migrations/2026_11_24_210000_create_seller_payout_requests.php'))->up();
        }
    }

    public function present(int $sellerId): array
    {
        $this->ensureTable();
        $lines = $this->earningLines($sellerId);
        $requests = $this->requests($sellerId);
        $earned = number_format($lines->sum(fn ($line) => (float) $line->amount), 2, '.', '');
        $eligible = number_format(max(0, (float) $earned - $this->reserved($requests)), 2, '.', '');
        $open = $requests->first(fn ($row) => in_array($row->status, ['pending', 'approved'], true));

        return [
            'ledger' => $lines->map(fn ($line) => 'Earning order '.$line->code.' '.$line->amount)->all(),
            'eligible' => 'Eligible payout '.$eligible,
            'eligibleAmount' => $eligible,
            'pending' => $requests->filter(fn ($row) => in_array($row->status, ['pending', 'approved'], true))
                ->map(fn ($row) => 'Pending payout '.number_format((float) $row->amount, 2, '.', '').' '.$row->status)->values()->all(),
            'history' => $requests->map(fn ($row) => $this->historyLines($row))->flatten()->values()->all(),
            'canRequest' => $open === null && (float) $eligible > 0,
            'emptyLedger' => 'No earning entries.',
            'emptyPending' => 'No pending payouts.',
            'emptyHistory' => 'No payout history.',
        ];
    }

    public function request(int $sellerId, ?string $requestedAmount = null): int
    {
        $this->ensureTable();
        $view = $this->present($sellerId);
        if ($this->requests($sellerId)->contains(fn ($row) => in_array($row->status, ['pending', 'approved'], true))) {
            throw ValidationException::withMessages(['payout' => 'A payout request is already open.']);
        }
        if ((float) $view['eligibleAmount'] <= 0) {
            throw ValidationException::withMessages(['payout' => 'There is no eligible payout amount.']);
        }

        $amount = $this->resolveRequestAmount((float) $view['eligibleAmount'], $requestedAmount);
        $now = now();

        return DB::table('seller_payout_requests')->insertGetId([
            'seller_id' => $sellerId,
            'amount' => $amount,
            'status' => 'pending',
            'history' => json_encode([['status' => 'pending', 'at' => $now->toDateTimeString()]]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function transition(int $requestId, string $status): void
    {
        $this->ensureTable();
        $row = DB::table('seller_payout_requests')->where('id', $requestId)->first();
        abort_unless($row, 404);
        if ($row->status === 'paid' && $status === 'paid') {
            throw ValidationException::withMessages(['payout' => 'This payout is already paid.']);
        }
        $allowed = $row->status === 'pending' && in_array($status, ['approved', 'rejected'], true)
            || $row->status === 'approved' && $status === 'paid';
        if (!$allowed) {
            throw ValidationException::withMessages(['payout' => 'That payout status change is not allowed.']);
        }
        if ($status === 'paid') {
            app(PayoutSettlement::class)->ensureTable();
            app(PayoutSettlement::class)->ensureWalletCanCoverPaidPayout(
                (int) $row->seller_id,
                (string) $row->amount
            );
        }
        $history = json_decode($row->history, true) ?: [];
        $history[] = ['status' => $status, 'at' => now()->toDateTimeString()];
        DB::transaction(function () use ($row, $requestId, $status, $history) {
            DB::table('seller_payout_requests')->where('id', $requestId)->update([
                'status' => $status,
                'history' => json_encode($history),
                'updated_at' => now(),
            ]);
            if ($status === 'paid') {
                app(PayoutSettlement::class)->debitPaidPayout(
                    'seller_payout',
                    $requestId,
                    (int) $row->seller_id,
                    (string) $row->amount,
                    auth()->id()
                );
            }
        });
    }

    public function adminRows(?string $status, string $query): array
    {
        $this->ensureTable();

        return DB::table('seller_payout_requests')
            ->join('users', 'users.id', '=', 'seller_payout_requests.seller_id')
            ->when($status, fn ($builder) => $builder->where('seller_payout_requests.status', $status))
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('users.name', 'like', '%'.$query.'%')
                        ->orWhere('users.email', 'like', '%'.$query.'%');
                });
            })
            ->orderByDesc('seller_payout_requests.id')
            ->limit(30)
            ->get(['seller_payout_requests.id', 'seller_payout_requests.amount', 'seller_payout_requests.status', 'users.name'])
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'label' => 'Payout request '.$row->id.' '.$row->name.' '.number_format((float) $row->amount, 2, '.', '').' '.$row->status,
            ])
            ->all();
    }

    public function detail(int $requestId): array
    {
        $this->ensureTable();
        $row = DB::table('seller_payout_requests')
            ->join('users', 'users.id', '=', 'seller_payout_requests.seller_id')
            ->where('seller_payout_requests.id', $requestId)
            ->first(['seller_payout_requests.*', 'users.name', 'users.email']);
        abort_unless($row, 404);

        return [
            'id' => (int) $row->id,
            'summary' => 'Payout request '.$row->id,
            'seller' => 'Seller '.$row->name,
            'email' => $row->email,
            'amount' => 'Payout amount '.number_format((float) $row->amount, 2, '.', ''),
            'status' => 'Payout status '.$row->status,
            'state' => $row->status,
            'history' => $this->historyLines($row),
        ];
    }

    private function earningLines(int $sellerId)
    {
        return DB::table('order_details')
            ->join('orders', 'orders.id', '=', 'order_details.order_id')
            ->where('order_details.seller_id', $sellerId)
            ->where('order_details.delivery_status', 'delivered')
            ->orderBy('order_details.id')
            ->get(['orders.code', 'order_details.seller_profit_amount'])
            ->map(function ($row) {
                $row->amount = number_format((float) $row->seller_profit_amount, 2, '.', '');

                return $row;
            });
    }

    private function requests(int $sellerId)
    {
        return DB::table('seller_payout_requests')->where('seller_id', $sellerId)->orderBy('id')->get();
    }

    private function reserved($requests): float
    {
        return round((float) $requests->whereIn('status', ['pending', 'approved', 'paid'])->sum('amount'), 2);
    }

    private function historyLines(object $row): array
    {
        $history = json_decode($row->history, true) ?: [];

        return array_map(
            fn (array $entry) => 'Payout history '.$entry['status'].' '.$entry['at'],
            $history
        );
    }

    private function resolveRequestAmount(float $eligible, ?string $requestedAmount): string
    {
        if ($requestedAmount === null || trim($requestedAmount) === '') {
            return number_format($eligible, 2, '.', '');
        }

        $amount = round((float) $requestedAmount, 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter a payout amount greater than zero.']);
        }
        if ($amount > $eligible + 0.00001) {
            throw ValidationException::withMessages(['amount' => 'The payout amount cannot exceed your eligible balance.']);
        }

        return number_format($amount, 2, '.', '');
    }
}
