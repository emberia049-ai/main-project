<?php

namespace App\Services;

use App\Models\Tax;
use Illuminate\Support\Collection;

class AdminLegacyTaxList
{
    /**
     * @return list<array{id: int, name: string, active: bool, editUrl: string}>
     */
    public function all(): array
    {
        return $this->map(Tax::query()->orderByDesc('created_at')->get());
    }

    /**
     * @param  Collection<int, Tax>  $rows
     * @return list<array{id: int, name: string, active: bool, editUrl: string}>
     */
    private function map(Collection $rows): array
    {
        return $rows->map(fn (Tax $tax): array => [
            'id' => (int) $tax->id,
            'name' => (string) $tax->name,
            'active' => (int) $tax->tax_status === 1,
            'editUrl' => route('tax.edit', $tax->id),
        ])->all();
    }
}