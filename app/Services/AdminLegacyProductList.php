<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class AdminLegacyProductList
{
    public function paginate(Request $request): LengthAwarePaginator
    {
        $query = Product::query()
            ->where('auction_product', 0)
            ->where('wholesale_product', 0);

        if ((int) get_setting('vendor_system_activation') !== 1) {
            $query->where('added_by', 'admin');
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        return $query->orderByDesc('created_at')->paginate(15)->withQueryString();
    }

    public function mapPage(LengthAwarePaginator $page): array
    {
        return [
            'data' => collect($page->items())->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->getTranslation('name') ?: 'Product '.$product->id,
                'published' => (bool) $product->published,
                'approved' => (bool) $product->approved,
                'editUrl' => $product->added_by === 'admin'
                    ? route('products.admin.edit', $product->id)
                    : route('products.seller.edit', $product->id),
            ])->all(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }
}