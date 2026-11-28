<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CourierPayoutLedger
{
    public function ensureTable(): void
    {
        if (!Schema::hasTable('courier_payout_requests')) {
            (require base_path('database/migrations/2026_11_24_200000_create_courier_payout_requests.php'))->up();
        }
    }

    public function commissionAmount(): string
    {
        $value = function_exists('get_setting') ? get_setting('delivery_boy_commission') : null;

        return number_format(is_numeric($value) ? (float) $value : 0, 2, '.', '');
    }

    public function present(int $courierId): array
    {
        $this->ensureTable();
        $commission = $this->commissionAmount();
        $orders = $this->deliveredOrders($courierId);
        $requests = $this->requests($courierId);
        $reserved = $this->reserved($requests);
        $earned = number_format(count($orders) * (float) $commission, 2, '.', '');
        $eligible = number_format(max(0, (float) $earned - $reserved), 2, '.', '');
        $open = $requests->first(fn ($row) => in_array($row->status, ['pending', 'approved'], true));

        return [
            'commission' => 'Courier commission '.$commission,
            'ledger' => $orders->map(fn ($order) => 'Commission order '.$order->code.' '.$commission)->all(),
            'eligible' => 'Eligible payout '.$eligible,
            'eligibleAmount' => $eligible,
            'pending' => $requests->filter(fn ($row) => in_array($row->status, ['pending', 'approved'], true))
                ->map(fn ($row) => 'Pending payout '.number_format((float) $row->amount, 2, '.', '').' '.$row->status)->values()->all(),
            'history' => $requests->map(fn ($row) => $this->historyLines($row))->flatten()->values()->all(),
            'canRequest' => $open === null && (float) $eligible > 0,
            'emptyLedger' => 'No commission entries.',
            'emptyPending' => 'No pending payouts.',
            'emptyHistory' => 'No payout history.',
        ];
    }

    public function request(int $courierId, ?string $requestedAmount = null): int
    {
        $this->ensureTable();
        $view = $this->present($courierId);
        if ($this->requests($courierId)->contains(fn ($row) => in_array($row->status, ['pending', 'approved'], true))) {
            throw ValidationException::withMessages(['payout' => 'A payout request is already open.']);
        }
        if ((float) $view['eligibleAmount'] <= 0) {
            throw ValidationException::withMessages(['payout' => 'There is no eligible payout amount.']);
        }

        $amount = $this->resolveRequestAmount((float) $view['eligibleAmount'], $requestedAmount);
        $now = now();

        return DB::table('courier_payout_requests')->insertGetId([
            'delivery_boy_id' => $courierId,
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
        $row = DB::table('courier_payout_requests')->where('id', $requestId)->first();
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
                (int) $row->delivery_boy_id,
                (string) $row->amount
            );
        }
        $history = json_decode($row->history, true) ?: [];
        $history[] = ['status' => $status, 'at' => now()->toDateTimeString()];
        DB::transaction(function () use ($row, $requestId, $status, $history) {
            DB::table('courier_payout_requests')->where('id', $requestId)->update([
                'status' => $status,
                'history' => json_encode($history),
                'updated_at' => now(),
            ]);
            if ($status === 'paid') {
                app(PayoutSettlement::class)->debitPaidPayout(
                    'courier_payout',
                    $requestId,
                    (int) $row->delivery_boy_id,
                    (string) $row->amount,
                    auth()->id()
                );
            }
        });
    }

    public function adminRows(?string $status, string $query): array
    {
        $this->ensureTable();

        return DB::table('courier_payout_requests')
            ->join('users', 'users.id', '=', 'courier_payout_requests.delivery_boy_id')
            ->when($status, fn ($builder) => $builder->where('courier_payout_requests.status', $status))
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('users.name', 'like', '%'.$query.'%')
                        ->orWhere('users.email', 'like', '%'.$query.'%');
                });
            })
            ->orderByDesc('courier_payout_requests.id')
            ->limit(30)
            ->get(['courier_payout_requests.id', 'courier_payout_requests.amount', 'courier_payout_requests.status', 'users.name'])
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'label' => 'Payout request '.$row->id.' '.$row->name.' '.number_format((float) $row->amount, 2, '.', '').' '.$row->status,
            ])
            ->all();
    }

    public function detail(int $requestId): array
    {
        $this->ensureTable();
        $row = DB::table('courier_payout_requests')
            ->join('users', 'users.id', '=', 'courier_payout_requests.delivery_boy_id')
            ->where('courier_payout_requests.id', $requestId)
            ->first(['courier_payout_requests.*', 'users.name', 'users.email']);
        abort_unless($row, 404);

        return [
            'id' => (int) $row->id,
            'summary' => 'Payout request '.$row->id,
            'courier' => 'Courier '.$row->name,
            'email' => $row->email,
            'amount' => 'Payout amount '.number_format((float) $row->amount, 2, '.', ''),
            'status' => 'Payout status '.$row->status,
            'state' => $row->status,
            'history' => $this->historyLines($row),
        ];
    }

    private function deliveredOrders(int $courierId)
    {
        return DB::table('orders')
            ->where('assign_delivery_boy', $courierId)
            ->where('delivery_status', 'delivered')
            ->orderBy('id')
            ->get(['id', 'code']);
    }

    private function requests(int $courierId)
    {
        return DB::table('courier_payout_requests')->where('delivery_boy_id', $courierId)->orderBy('id')->get();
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
