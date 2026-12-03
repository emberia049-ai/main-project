<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerRefundWorkflow
{
    public function ensureTable(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('customer_refund_requests')) {
            (require database_path('migrations/2026_11_24_220000_create_customer_refund_requests.php'))->up();
        }
    }

    public function history(User $customer): array
    {
        $this->ensureTable();

        return DB::table('customer_refund_requests')
            ->join('orders', 'orders.id', '=', 'customer_refund_requests.order_id')
            ->where('customer_refund_requests.user_id', $customer->id)
            ->orderByDesc('customer_refund_requests.id')
            ->get(['customer_refund_requests.*', 'orders.code'])
            ->map(fn ($row) => $this->customerRow($row))
            ->all();
    }

    public function request(User $customer, int $orderId, string $reason, ?string $note): int
    {
        $this->ensureTable();
        $order = $this->ownedDelivered($customer, $orderId);
        $reason = trim($reason);
        $note = trim((string) $note);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Enter a refund reason.']);
        }
        if (strlen($reason) > 500 || strlen($note) > 1000) {
            throw ValidationException::withMessages(['reason' => 'Enter a refund reason.']);
        }
        $open = DB::table('customer_refund_requests')
            ->where('order_id', $order->id)
            ->where('user_id', $customer->id)
            ->whereIn('status', ['pending', 'approved', 'processed'])
            ->exists();
        if ($open) {
            throw ValidationException::withMessages(['refund' => 'A refund request is already open.']);
        }

        return DB::table('customer_refund_requests')->insertGetId([
            'user_id' => $customer->id,
            'order_id' => $order->id,
            'reason' => $reason,
            'note' => $note === '' ? null : $note,
            'status' => 'pending',
            'history' => json_encode([$this->entry('pending')]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function owned(User $customer, int $refundId): array
    {
        $this->ensureTable();
        $row = DB::table('customer_refund_requests')
            ->join('orders', 'orders.id', '=', 'customer_refund_requests.order_id')
            ->where('customer_refund_requests.id', $refundId)
            ->where('customer_refund_requests.user_id', $customer->id)
            ->where('orders.user_id', $customer->id)
            ->first(['customer_refund_requests.*', 'orders.code']);
        abort_unless($row, 404);

        return $this->customerRow($row);
    }

    public function transition(int $refundId, string $status): void
    {
        $this->ensureTable();
        DB::transaction(function () use ($refundId, $status): void {
            $row = DB::table('customer_refund_requests')->where('id', $refundId)->lockForUpdate()->first();
            abort_unless($row, 404);
            $allowed = [
                'pending' => ['approved', 'rejected'],
                'approved' => ['processed'],
            ];
            if (! in_array($status, $allowed[$row->status] ?? [], true)) {
                throw ValidationException::withMessages(['refund' => 'That refund status change is not allowed.']);
            }
            $history = json_decode($row->history, true) ?: [];
            $history[] = $this->entry($status);
            DB::table('customer_refund_requests')->where('id', $refundId)->update([
                'status' => $status,
                'history' => json_encode($history),
                'updated_at' => now(),
            ]);
        }, 3);
    }

    public function adminRows(?string $status, string $search): array
    {
        $this->ensureTable();
        $query = DB::table('customer_refund_requests')
            ->join('users', 'users.id', '=', 'customer_refund_requests.user_id')
            ->join('orders', 'orders.id', '=', 'customer_refund_requests.order_id')
            ->select('customer_refund_requests.id', 'users.name', 'orders.code', 'customer_refund_requests.status', 'customer_refund_requests.reason')
            ->orderByDesc('customer_refund_requests.id');
        if ($status) {
            $query->where('customer_refund_requests.status', $status);
        }
        if ($search !== '') {
            $query->where(function ($inner) use ($search) {
                $inner->where('users.name', 'like', '%'.$search.'%')
                    ->orWhere('orders.code', 'like', '%'.$search.'%');
            });
        }

        return $query->get()->map(fn ($row) => [
            'id' => (int) $row->id,
            'label' => 'Refund request '.$row->id.' '.$row->name.' '.$row->code.' '.$row->status,
        ])->all();
    }

    public function detail(int $refundId): array
    {
        $this->ensureTable();
        $row = DB::table('customer_refund_requests')
            ->join('users', 'users.id', '=', 'customer_refund_requests.user_id')
            ->join('orders', 'orders.id', '=', 'customer_refund_requests.order_id')
            ->where('customer_refund_requests.id', $refundId)
            ->first(['customer_refund_requests.*', 'users.name', 'users.email', 'orders.code']);
        abort_unless($row, 404);
        $history = collect(json_decode($row->history, true) ?: [])
            ->map(fn ($entry) => 'Refund history '.$entry['status'].' '.$entry['at'])
            ->all();

        return [
            'id' => (int) $row->id,
            'customer' => 'Customer '.$row->name,
            'email' => $row->email,
            'order' => 'Order '.$row->code,
            'reason' => 'Refund reason '.$row->reason,
            'note' => $row->note ? 'Refund note '.$row->note : 'No refund note.',
            'status' => 'Refund status '.$row->status,
            'state' => $row->status,
            'history' => $history,
        ];
    }

    private function ownedDelivered(User $customer, int $orderId): Order
    {
        $order = Order::where('user_id', $customer->id)->find($orderId);
        abort_unless($order, 404);
        if ($order->delivery_status !== 'delivered') {
            throw ValidationException::withMessages(['refund' => 'This order is not eligible for a refund.']);
        }

        return $order;
    }

    private function customerRow(object $row): array
    {
        $history = collect(json_decode($row->history, true) ?: [])
            ->map(fn ($entry) => 'Refund history '.$entry['status'].' '.$entry['at'])
            ->all();

        return [
            'id' => (int) $row->id,
            'label' => 'Refund request '.$row->id.' '.$row->code.' '.$row->status,
            'reason' => 'Refund reason '.$row->reason,
            'note' => $row->note ? 'Refund note '.$row->note : 'No refund note.',
            'status' => 'Refund status '.$row->status,
            'history' => $history,
        ];
    }

    private function entry(string $status): array
    {
        return ['status' => $status, 'at' => now()->format('Y-m-d H:i:s')];
    }
}
