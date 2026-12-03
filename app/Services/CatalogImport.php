<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CatalogImport
{
    public const SELLER_TYPES = ['seller_partner', 'store_partner'];

    public const CANONICAL_FIELDS = [
        'name',
        'description',
        'unit_price',
        'sku',
        'category_id',
        'slug',
        'photos',
        'tags',
    ];

    public function ensureSeller(User $user): void
    {
        if ($user->user_type !== 'seller' || !in_array($user->seller_type, self::SELLER_TYPES, true)) {
            abort(403);
        }

        $shop = Shop::query()->where('user_id', $user->id)->first();
        if (!$shop || (int) $shop->verification_status !== 1) {
            abort(403);
        }
    }

    public function importPolicyForSeller(User $seller): array
    {
        $resolver = app(CommissionResolverService::class);
        $kyc = app(SellerKycWorkflow::class)->statusPayload($seller->id);
        $requiresKyc = (bool) config('commerce.import_requires_kyc_approved', false);
        $blocked = $requiresKyc && $kyc['status'] !== 'approved';

        return [
            'commissionMode' => $resolver->isProductWiseMode() ? 'product_wise' : 'category_seller',
            'commissionLabel' => $resolver->isProductWiseMode()
                ? 'Product-wise commission rates apply when products are approved.'
                : 'Category and seller commission rates apply to imported listings.',
            'kycStatus' => $kyc['status'],
            'kycSummary' => $kyc['summary'],
            'kycRoute' => route('seller.kyc.index'),
            'importBlocked' => $blocked,
            'importBlockReason' => $blocked
                ? 'Complete KYC approval before importing new listings.'
                : null,
        ];
    }

    public function importListing(User $seller, int $productId, array $commercial): ProductSellerMap
    {
        return DB::transaction(function () use ($seller, $productId, $commercial): ProductSellerMap {
            $this->assertKycImportPolicy($seller);
            $product = Product::query()->whereKey($productId)->lockForUpdate()->first();
            $product?->load('stocks');
            $this->assertImportableProduct($seller, $product, 'product_id');
            $this->assertNotDuplicate($seller, $product, 'product_id');

            return $this->createMap($seller, $product, null, $commercial);
        }, 3);
    }

    public function importToken(User $seller, string $token, array $commercial): ProductSellerMap
    {
        return DB::transaction(function () use ($seller, $token, $commercial): ProductSellerMap {
            $this->assertKycImportPolicy($seller);
            $parentRef = ProductSellerMap::query()
                ->where(function ($query) use ($token) {
                    $query->where('original_skin', $token)->orWhere('encrypted_hash', $token);
                })
                ->first();

            if (!$parentRef) {
                throw ValidationException::withMessages([
                    'token' => 'That SKIN or D-SKIN was not found.',
                ]);
            }

            $product = Product::query()->whereKey($parentRef->product_id)->lockForUpdate()->first();
            $parent = ProductSellerMap::query()->whereKey($parentRef->id)->lockForUpdate()->first();
            if (!$parent || ($parent->original_skin !== $token && $parent->encrypted_hash !== $token)) {
                throw ValidationException::withMessages([
                    'token' => 'That SKIN or D-SKIN was not found.',
                ]);
            }
            if ((int) $parent->seller_id === (int) $seller->id) {
                throw ValidationException::withMessages([
                    'token' => 'You cannot import your own SKIN.',
                ]);
            }

            $product?->load('stocks');
            $this->assertImportableProduct($seller, $product, 'token');
            $this->assertNotDuplicate($seller, $product, 'token');

            return $this->createMap($seller, $product, (int) $parent->id, $commercial);
        }, 3);
    }

    public function applyCommercial(ProductSellerMap $map, array $commercial): void
    {
        DB::transaction(function () use ($map, $commercial): void {
            if ($map->product_id) {
                Product::query()->whereKey($map->product_id)->lockForUpdate()->firstOrFail();
            }
            if ($map->exists) {
                $map = ProductSellerMap::query()->whereKey($map->id)->lockForUpdate()->firstOrFail();
            }

            if (array_key_exists('commercial_price', $commercial) && $commercial['commercial_price'] !== null) {
                $map->store_merchandise_paisa = $this->paisa($commercial['commercial_price']);
            }
            if (array_key_exists('upstream', $commercial) && $commercial['upstream'] !== null) {
                $map->upstream_merchandise_paisa = $this->paisa($commercial['upstream']);
            }
            if (array_key_exists('store', $commercial) && $commercial['store'] !== null) {
                $map->store_merchandise_paisa = $this->paisa($commercial['store']);
            }
            if (array_key_exists('margin_amount', $commercial)) {
                $map->margin_amount = $commercial['margin_amount'];
            }
            if (array_key_exists('margin_type', $commercial)) {
                $map->margin_type = $commercial['margin_type'];
            }
            if (array_key_exists('commercial_stock', $commercial)) {
                $map->commercial_stock = $commercial['commercial_stock'];
            }
            if (array_key_exists('est_shipping_days', $commercial)) {
                $map->est_shipping_days = $commercial['est_shipping_days'];
            }
            if (array_key_exists('discount', $commercial)) {
                $map->commercial_discount = $commercial['discount'];
            }
            if (array_key_exists('is_live', $commercial)) {
                $map->is_live = (bool) $commercial['is_live'];
            }
            $map->save();
        }, 3);
    }

    public function present(ProductSellerMap $map): array
    {
        return [
            'id' => $map->id,
            'commercial_price' => $map->customerUnitPriceRupees(),
            'upstream' => $map->upstreamUnitPriceRupees(),
            'store' => $map->customerUnitPriceRupees(),
            'margin_amount' => $map->margin_amount,
            'margin_type' => $map->margin_type,
            'commercial_stock' => $map->commercial_stock,
            'est_shipping_days' => $map->est_shipping_days,
            'discount' => $map->commercial_discount,
            'is_live' => (bool) $map->is_live,
            'parent_map_id' => $map->parent_map_id,
            'lineage_depth' => (int) $map->lineage_depth,
            'derivative_token' => $map->original_skin,
            'read_only' => 'Canonical catalog details are read-only.',
        ];
    }

    private function assertKycImportPolicy(User $seller): void
    {
        if (! config('commerce.import_requires_kyc_approved')) {
            return;
        }

        $kyc = app(SellerKycWorkflow::class)->statusPayload($seller->id);
        if ($kyc['status'] !== 'approved') {
            throw ValidationException::withMessages([
                'catalog' => 'Complete KYC approval before importing new listings.',
            ]);
        }
    }

    private function assertImportableProduct(User $seller, ?Product $product, string $field): void
    {
        if (!$product || (int) $product->auction_product === 1) {
            throw ValidationException::withMessages([
                $field => 'That product is not available to import.',
            ]);
        }
        if ((int) $product->user_id === (int) $seller->id) {
            throw ValidationException::withMessages([
                $field => 'You cannot import your own product.',
            ]);
        }
        if ((int) $product->approved !== 1) {
            throw ValidationException::withMessages([
                $field => 'That product is not approved.',
            ]);
        }
        if ((int) $product->published !== 1) {
            throw ValidationException::withMessages([
                $field => 'That product is not published.',
            ]);
        }
    }

    private function assertNotDuplicate(User $seller, Product $product, string $field): void
    {
        $exists = ProductSellerMap::query()
            ->where('seller_id', $seller->id)
            ->where('product_id', $product->id)
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages([
                $field => 'You already imported this product.',
            ]);
        }
    }

    private function createMap(User $seller, Product $product, ?int $parentMapId, array $commercial): ProductSellerMap
    {
        $skin = get_product_full_skin_no($seller, $product);
        if (!$skin) {
            throw ValidationException::withMessages([
                'product_id' => 'This product is missing a seller SKU.',
            ]);
        }

        $encrypted = Crypt::encryptString($skin);
        $lineage = ProductSellerMap::lineageFromImport($seller->id, $parentMapId);
        $map = new ProductSellerMap();
        $map->product_id = $product->id;
        $map->seller_id = $seller->id;
        $map->source_seller_id = $product->user_id;
        $map->parent_map_id = $parentMapId;
        $map->lineage_depth = $lineage['lineage_depth'];
        $map->store_partner_id = $lineage['store_partner_id'];
        $map->is_live = true;
        $map->original_skin = $skin;
        $map->encrypted_hash = Str::limit(base64_encode(hash('sha256', $encrypted)), 10, '');
        $map->encrypted_value = $encrypted;
        $map->sku = $product->stocks->first()?->sku;
        $map->imported = 1;
        $this->applyCommercial($map, $commercial);

        return $map->fresh();
    }

    private function paisa($rupees): ?int
    {
        $text = trim((string) $rupees);
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $text)) {
            return null;
        }
        [$whole, $frac] = array_pad(explode('.', $text, 2), 2, '00');

        return ((int) $whole) * 100 + (int) str_pad($frac, 2, '0');
    }
}
