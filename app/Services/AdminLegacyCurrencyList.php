<?php

namespace App\Services;

use App\Models\Currency;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class AdminLegacyCurrencyList
{
    public function paginate(Request $request): LengthAwarePaginator
    {
        $query = Currency::query()->orderByDesc('created_at');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%');
            });
        }

        return $query->paginate(15)->withQueryString();
    }

    public function mapPage(LengthAwarePaginator $page, int $defaultCurrencyId): array
    {
        return [
            'data' => collect($page->items())->map(fn (Currency $currency): array => [
                'id' => $currency->id,
                'name' => (string) $currency->name,
                'code' => (string) $currency->code,
                'symbol' => (string) $currency->symbol,
                'exchangeRate' => (string) $currency->exchange_rate,
                'status' => (bool) $currency->status,
                'isSystemDefault' => $defaultCurrencyId === (int) $currency->id,
            ])->all(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }
}