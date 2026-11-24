<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CourierCodCollection
{
    public function record(Order $order, User $courier): void
    {
        if ($order->payment_status === 'paid' || $order->payment_type !== 'cash_on_delivery') {
            return;
        }
        if ((int) $order->assign_delivery_boy !== (int) $courier->id) {
            return;
        }
        if (!Schema::hasTable('courier_cod_collections')) {
            return;
        }

        $reference = 'cod:'.$order->id.':'.$courier->id;
        if (DB::table('courier_cod_collections')->where('reference', $reference)->exists()) {
            return;
        }

        try {
            DB::table('courier_cod_collections')->insert([
                'order_id' => $order->id,
                'delivery_boy_id' => $courier->id,
                'amount' => $order->grand_total,
                'reference' => $reference,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            if (!$this->duplicate($exception)) {
                throw $exception;
            }
        }
    }

    public function remit(int $collectionId, User $admin): object
    {
        abort_unless(in_array($admin->user_type, ['admin', 'staff'], true), 403);
        abort_unless(Schema::hasTable('courier_cod_collections') && Schema::hasTable('courier_cod_remittances'), 503);
        abort_unless($collectionId > 0, 422);

        $collection = DB::table('courier_cod_collections')->where('id', $collectionId)->first();
        abort_unless($collection, 404);

        $existing = DB::table('courier_cod_remittances')->where('collection_id', $collection->id)->first();
        if ($existing) {
            return $existing;
        }

        try {
            DB::table('courier_cod_remittances')->insert([
                'collection_id' => $collection->id,
                'admin_user_id' => $admin->id,
                'amount' => $collection->amount,
                'reference' => 'remit:'.$collection->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            if (!$this->duplicate($exception)) {
                throw $exception;
            }
        }

        return DB::table('courier_cod_remittances')->where('collection_id', $collection->id)->first();
    }

    public function stateLabel(Order $order): ?string
    {
        if ($order->payment_type !== 'cash_on_delivery' || !Schema::hasTable('courier_cod_collections')) {
            return null;
        }

        $recorded = DB::table('courier_cod_collections')
            ->where('order_id', $order->id)
            ->where('delivery_boy_id', $order->assign_delivery_boy)
            ->exists();

        return $recorded
            ? translate('Cash collected. Payment remains unpaid until the seller or admin marks it paid.')
            : translate('Cash not collected yet.');
    }

    private function duplicate(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? '';

        return $sqlState === '23000' || $sqlState === '23505';
    }
}
