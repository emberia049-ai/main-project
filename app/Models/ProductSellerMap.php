<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\PreventDemoModeChanges;
use App\Models\Product;
use App\Models\OrderDetail;
use App\Models\User;

class ProductSellerMap extends Model
{
    protected $fillable = [
        'product_id', 'seller_id', 'imported', 'source_seller_id', 'sku', 'encrypted_value', 'encrypted_hash',
        'original_skin', 'parent_map_id', 'upstream_merchandise_paisa', 'store_merchandise_paisa',
        'commercial_stock', 'est_shipping_days', 'is_live', 'lineage_depth', 'store_partner_id',
        'margin_amount', 'margin_type', 'commercial_discount',
    ];

    protected $casts = [
        'is_live' => 'boolean',
    ];
    protected $table = 'product_seller_map';

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function applyCommercialSnapshot(OrderDetail $detail): void
    {
        $detail->seller_map_id = $this->id;
        $detail->parent_map_id = $this->parent_map_id;
        $detail->upstream_merchandise_paisa = $this->upstream_merchandise_paisa;
        $detail->store_merchandise_paisa = $this->store_merchandise_paisa;
        $detail->lineage_depth = $this->lineage_depth;
        $detail->store_partner_id = $this->store_partner_id;
    }

    /**
     * @return array{lineage_depth: int, store_partner_id: ?int}
     */
    public static function lineageFromImport(int $sellerId, ?int $parentMapId): array
    {
        $parent = $parentMapId ? static::query()->find($parentMapId) : null;
        $depth = $parent ? ((int) $parent->lineage_depth) + 1 : 1;
        $seller = User::find($sellerId);
        $storePartnerId = ($seller && $seller->seller_type === 'store_partner')
            ? $sellerId
            : ($parent?->store_partner_id);

        return [
            'lineage_depth' => $depth,
            'store_partner_id' => $storePartnerId,
        ];
    }

    public static function resolveByCartSkin(?string $token): ?self
    {
        if ($token === null || $token === '') {
            return null;
        }

        return static::query()
            ->where(function ($query) use ($token) {
                $query->where('original_skin', $token)->orWhere('encrypted_hash', $token);
            })
            ->first();
    }

    public function customerUnitPriceRupees(): ?float
    {
        if ($this->store_merchandise_paisa === null) {
            return null;
        }

        return ((int) $this->store_merchandise_paisa) / 100;
    }

    public function upstreamUnitPriceRupees(): ?float
    {
        if ($this->upstream_merchandise_paisa === null) {
            return null;
        }

        return ((int) $this->upstream_merchandise_paisa) / 100;
    }
}