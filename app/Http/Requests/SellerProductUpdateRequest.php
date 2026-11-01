<?php

namespace App\Http\Requests;

use App\Models\Product;

class SellerProductUpdateRequest extends ProductRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product && $this->canUpdate($product);
    }

    public function canUpdate(Product $product): bool
    {
        $seller = $this->user();

        return $seller !== null
            && $seller->user_type === 'seller'
            && !$seller->banned
            && $seller->getAuthIdentifier() !== null
            && $product->exists
            && (string) $product->user_id === (string) $seller->getAuthIdentifier();
    }
}
