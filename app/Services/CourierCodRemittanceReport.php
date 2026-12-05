<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CourierCodRemittanceReport
{
    public function ensureTables(): void
    {
        if (!Schema::hasTable('courier_cod_collections')) {
            (require base_path('database/migrations/2026_11_24_150100_create_courier_cod_collections.php'))->up();
        }
        if (!Schema::hasTable('courier_cod_remittances')) {
            (require base_path('database/migrations/2026_11_24_160000_create_courier_cod_remittances.php'))->up();
        }
    }

    public function rows(?string $query): array
    {
        $this->ensureTables();
        $trimmed = trim((string) $query);

        return DB::table('courier_cod_remittances')
            ->join('courier_cod_collections', 'courier_cod_collections.id', '=', 'courier_cod_remittances.collection_id')
            ->join('orders', 'orders.id', '=', 'courier_cod_collections.order_id')
            ->join('users as couriers', 'couriers.id', '=', 'courier_cod_collections.delivery_boy_id')
            ->join('users as admins', 'admins.id', '=', 'courier_cod_remittances.admin_user_id')
            ->when($trimmed !== '', function ($builder) use ($trimmed) {
                $builder->where(function ($inner) use ($trimmed) {
                    $inner->where('couriers.name', 'like', '%'.$trimmed.'%')
                        ->orWhere('couriers.email', 'like', '%'.$trimmed.'%')
                        ->orWhere('orders.code', 'like', '%'.$trimmed.'%')
                        ->orWhere('courier_cod_remittances.reference', 'like', '%'.$trimmed.'%');
                });
            })
            ->orderByDesc('courier_cod_remittances.id')
            ->limit(50)
            ->get([
                'courier_cod_remittances.id',
                'courier_cod_remittances.amount',
                'courier_cod_remittances.reference',
                'courier_cod_remittances.created_at',
                'orders.code as order_code',
                'couriers.name as courier_name',
                'admins.name as admin_name',
            ])
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'label' => 'COD remittance '.$row->reference.' '
                    .number_format((float) $row->amount, 2, '.', '')
                    .' order '.$row->order_code
                    .' courier '.$row->courier_name
                    .' admin '.$row->admin_name,
                'amount' => number_format((float) $row->amount, 2, '.', ''),
                'reference' => $row->reference,
                'orderCode' => $row->order_code,
                'courierName' => $row->courier_name,
                'adminName' => $row->admin_name,
                'remittedAt' => $row->created_at,
            ])
            ->all();
    }

    public function pendingRows(string $query): array
    {
        $this->ensureTables();

        return DB::table('courier_cod_collections as collections')
            ->join('orders', 'orders.id', '=', 'collections.order_id')
            ->join('users as couriers', 'couriers.id', '=', 'collections.delivery_boy_id')
            ->leftJoin('courier_cod_remittances as remittances', 'remittances.collection_id', '=', 'collections.id')
            ->whereNull('remittances.id')
            ->when($query !== '', function ($builder) use ($query) {
                $like = '%'.$query.'%';
                $builder->where(fn ($filter) => $filter->where('couriers.name', 'like', $like)
                    ->orWhere('couriers.email', 'like', $like)
                    ->orWhere('orders.code', 'like', $like)
                    ->orWhere('collections.reference', 'like', $like));
            })
            ->orderByDesc('collections.id')
            ->limit(50)
            ->get(['collections.id', 'collections.amount', 'collections.reference', 'orders.code as order_code', 'couriers.name as courier_name'])
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'label' => 'Order '.$row->order_code.' · '.$row->courier_name.' · '
                    .number_format((float) $row->amount, 2, '.', '').' · '.$row->reference,
                'confirmUrl' => route('admin.cod_remittances.confirm', $row->id),
            ])
            ->all();
    }
}
