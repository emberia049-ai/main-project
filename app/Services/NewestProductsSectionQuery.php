<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NewestProductsSectionQuery
{
    private const PER_PAGE = 12;

    public function paginate($page): LengthAwarePaginator
    {
        return Product::isApprovedPublished()
            ->with(['stocks', 'taxes', 'categories', 'user', 'thumbnail'])
            ->paginate(self::PER_PAGE, ['*'], 'page', $page);
    }
}
