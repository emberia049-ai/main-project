<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class AdminLegacyStockReport
{
    public function paginate(Request $request): LengthAwarePaginator
    {
        $query = Product::query()->with('stocks')->orderByDesc('created_at');

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->category_id);
        }

        return $query->paginate(15)->withQueryString();
    }

    public function mapPage(LengthAwarePaginator $page): array
    {
        return [
            'data' => collect($page->items())->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->getTranslation('name') ?: 'Product '.$product->id,
                'stock' => (int) $product->stocks->sum('qty'),
            ])->all(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }
}