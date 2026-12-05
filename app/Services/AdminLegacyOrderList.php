<?php

namespace App\Services;

use App\Models\CombinedOrder;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class AdminLegacyOrderList
{
    public function paginate(Request $request): LengthAwarePaginator
    {
        $query = CombinedOrder::query()->whereHas('orders')->orderByDesc('id');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->whereHas('orders', function ($inner) use ($search) {
                $inner->where('code', 'like', '%'.$search.'%');
            });
        }

        return $query->paginate(10)->withQueryString();
    }

    public function mapPage(LengthAwarePaginator $page): array
    {
        $canViewDetails = auth()->user()?->can('view_order_details');

        return [
            'data' => collect($page->items())->map(function (CombinedOrder $combined) use ($canViewDetails): array {
                $primary = Order::where('combined_order_id', $combined->id)->orderBy('id')->first();

                return [
                    'id' => $combined->id,
                    'code' => $primary?->code ?: 'Combined #'.$combined->id,
                    'grandTotal' => $combined->grand_total,
                    'showUrl' => $canViewDetails ? route('all_orders.show', encrypt($combined->id)) : null,
                ];
            })->all(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }
}
