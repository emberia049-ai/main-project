<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\PreventDemoModeChanges;
use App\Models\Product;
use App\Models\OrderDetail;

class ProductSellerMap extends Model
{
    protected $fillable = ['product_id', 'seller_id', 'imported', 'source_seller_id', 'sku', 'encrypted_value', 'encrypted_hash', 'original_skin', 'parent_map_id', 'upstream_merchandise_paisa', 'store_merchandise_paisa'];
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
    }
}