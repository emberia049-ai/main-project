<?php

namespace App\Exceptions;

use RuntimeException;

class StockUnavailable extends RuntimeException
{
    public function __construct(public readonly string $productName = '')
    {
        parent::__construct($productName === '' ? 'A requested stock item is unavailable.' : "The requested quantity is not available for {$productName}");
    }
}
