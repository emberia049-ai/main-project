<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PosCashierCatalog
{
    /**
     * @return Collection<int, object>
     */
    public function search(?string $keyword = null, int $limit = 24): Collection
    {
        $query = DB::table('product_stocks')
            ->join('products', 'products.id', '=', 'product_stocks.product_id')
            ->where('products.approved', 1)
            ->where('products.published', 1)
            ->where('product_stocks.qty', '>', 0)
            ->select([
                'products.id',
                'products.name',
                'products.thumbnail_img',
                'products.digital',
                'product_stocks.id as stock_id',
                'product_stocks.qty as stock_qty',
                'product_stocks.variant',
                'product_stocks.image as stock_image',
            ])
            ->orderByDesc('products.created_at')
            ->limit($limit);

        $this->applyCatalogScope($query);

        $keyword = trim((string) $keyword);
        if ($keyword !== '') {
            $query->where(function ($builder) use ($keyword): void {
                $builder->where('products.name', 'like', '%'.$keyword.'%')
                    ->orWhere('product_stocks.sku', 'like', '%'.$keyword.'%')
                    ->orWhere('products.barcode', 'like', '%'.$keyword.'%');
            });
        }

        return $query->get();
    }

    public function findStockIdByScanCode(string $code): ?int
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        $query = DB::table('product_stocks')
            ->join('products', 'products.id', '=', 'product_stocks.product_id')
            ->where('products.approved', 1)
            ->where('products.published', 1)
            ->where('product_stocks.qty', '>', 0)
            ->where(function ($builder) use ($code): void {
                $builder->where('product_stocks.sku', $code)
                    ->orWhere('products.barcode', $code);
            })
            ->select('product_stocks.id as stock_id')
            ->orderByDesc('product_stocks.id');

        $this->applyCatalogScope($query);

        $row = $query->first();

        return $row ? (int) $row->stock_id : null;
    }

    public function mapProductRow(object $row): array
    {
        return [
            'productId' => (int) $row->id,
            'stockId' => (int) $row->stock_id,
            'name' => (string) $row->name,
            'variant' => (string) ($row->variant ?? ''),
            'qty' => (int) $row->stock_qty,
            'price' => home_discounted_base_price_by_stock_id($row->stock_id),
            'thumbnail' => ($row->stock_image ? uploaded_asset($row->stock_image) : uploaded_asset($row->thumbnail_img)),
        ];
    }

    public function stockForSale(int $stockId): ?ProductStock
    {
        $stock = ProductStock::with('product')->find($stockId);
        if (!$stock || !$stock->product) {
            return null;
        }
        $product = $stock->product;
        if ((int) $product->approved !== 1 || (int) $product->published !== 1) {
            return null;
        }
        if (!$this->productMatchesCatalogScope($product)) {
            return null;
        }
        if ((int) $stock->qty < 1) {
            return null;
        }

        return $stock;
    }

    private function applyCatalogScope($query): void
    {
        $sellerId = $this->resolveSellerScopeId();
        if ($sellerId !== null) {
            $query->where('products.user_id', $sellerId)->where('products.added_by', 'seller');
        } else {
            $query->where('products.added_by', 'admin');
        }
    }

    private function productMatchesCatalogScope(Product $product): bool
    {
        $sellerId = $this->resolveSellerScopeId();
        if ($sellerId !== null) {
            return $product->added_by === 'seller' && (int) $product->user_id === $sellerId;
        }

        return $product->added_by === 'admin';
    }

    private function resolveSellerScopeId(): ?int
    {
        $user = auth()->user();
        if ($user && $user->user_type === 'seller') {
            return (int) $user->id;
        }

        return null;
    }
}