<?php

namespace App\Services;

use App\Models\Addon;

class AdminAddonList
{
    /**
     * @return list<array{id: int, name: string, version: string, imageUrl: string|null, activated: bool, purchaseCode: string|null}>
     */
    public function installed(): array
    {
        return Addon::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Addon $addon) => [
                'id' => (int) $addon->id,
                'name' => (string) $addon->name,
                'version' => (string) $addon->version,
                'imageUrl' => $addon->image ? static_asset($addon->image) : null,
                'activated' => (bool) $addon->activated,
                'purchaseCode' => env('DEMO_MODE') === 'On' ? null : (string) $addon->purchase_code,
            ])
            ->all();
    }
}