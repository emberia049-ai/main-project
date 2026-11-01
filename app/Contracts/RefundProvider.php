<?php

namespace App\Contracts;

interface RefundProvider
{
    /** Submit once with a durable idempotency key. Never call while holding database locks. */
    public function submit(array $instruction): array;

    /** Reconcile the exact original provider operation; never create a replacement operation here. */
    public function reconcile(array $instruction): array;
}
