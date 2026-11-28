<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Models\Shop;
use App\Models\User;

class CommissionResolverService
{
    /**
     * Determines whether the platform is in Product-to-Product Manual Commission mode
     * or Category + Seller Additive Commission mode.
     */
    public function isProductWiseMode(): bool
    {
        return (int) get_setting('vendor_commission_activation') === 0
            || get_setting('seller_commission_type') === 'product_based';
    }

    /**
     * Traverses up the 3-level category tree (Product Category -> Sub-Category -> Main Category)
     * and returns the first Category node where commision_rate > 0.
     */
    public function resolveCategoryCommissionNode(?int $categoryId): ?Category
    {
        $currentId = $categoryId;
        $visited = [];

        while ($currentId && !in_array($currentId, $visited, true)) {
            $visited[] = $currentId;
            $cat = Category::find($currentId);

            if (!$cat) {
                break;
            }

            if ((float) $cat->commision_rate > 0) {
                return $cat;
            }

            $currentId = $cat->parent_id ? (int) $cat->parent_id : null;
        }

        return null;
    }

    /**
     * Checks if a product has valid commission configuration to unlock the Admin Publish/Approval gate.
     * In Category/Seller mode, returns true so Admin is never blocked.
     * In Product-Wise mode, requires admin_commission_rate > 0 on the product.
     */
    public function hasValidCommissionForApproval(Product $product): bool
    {
        if ($this->isProductWiseMode()) {
            return !empty($product->admin_commission_rate) && (float) $product->admin_commission_rate > 0;
        }

        return true;
    }

    /**
     * Calculates the exact multi-tier profit split for an order item.
     *
     * @param Product $product
     * @param ProductSellerMap|null $map
     * @param float $itemPrice Unit price of the product
     * @param int $qty Quantity ordered
     * @return array
     */
    public function calculateOrderDetailSplit(Product $product, ?ProductSellerMap $map, float $itemPrice, int $qty): array
    {
        $qty = max(1, $qty);
        $lineMinor = $this->toMinor($itemPrice) * $qty;

        $source_seller_id = $map ? ($map->source_seller_id ?? $product->user_id) : $product->user_id;
        $seller_id = $map ? ($map->seller_id ?? $product->user_id) : $product->user_id;

        $seller_commission_type = 'percentage';
        $seller_commission_rate = 0.0;
        $grossMinor = 0;
        $admin_profit_per = null;
        $unconfigured = false;

        if ($this->isProductWiseMode()) {
            if ((float) $product->admin_commission_rate > 0) {
                $type = $product->admin_commission_type ?: 'percentage';
                $grossMinor = $this->amountForRate($lineMinor, $product->admin_commission_rate, $type, $qty);
                $admin_profit_per = $type === 'percentage' ? (string) $product->admin_commission_rate : null;
                $seller_commission_type = $product->seller_commission_type ?: 'percentage';
                $seller_commission_rate = (float) $product->seller_commission_rate;
            } else {
                $unconfigured = true;
            }
        } else {
            $catMinor = 0;
            $catNode = $this->resolveCategoryCommissionNode($product->category_id);

            if ($catNode && (float) $catNode->commision_rate > 0) {
                $catType = $catNode->commission_rate_type ?: 'percentage';
                $catMinor = $this->amountForRate($lineMinor, $catNode->commision_rate, $catType, $qty);
                $seller_commission_type = $catNode->seller_commission_rate_type ?: 'percentage';
                $seller_commission_rate = (float) $catNode->seller_commission_rate;
            }

            $shopMinor = 0;
            $sourceShop = User::find($source_seller_id)?->shop;
            if ($sourceShop && (float) $sourceShop->commission_percentage > 0) {
                $shopType = $sourceShop->commission_type ?: 'percentage';
                $shopMinor = $this->amountForRate($lineMinor, $sourceShop->commission_percentage, $shopType, $qty);
            }

            $grossMinor = $catMinor + $shopMinor;

            if ($grossMinor === 0 && (float) $product->admin_commission_rate > 0) {
                $type = $product->admin_commission_type ?: 'percentage';
                $grossMinor = $this->amountForRate($lineMinor, $product->admin_commission_rate, $type, $qty);
                $admin_profit_per = $type === 'percentage' ? (string) $product->admin_commission_rate : null;
                $seller_commission_type = $product->seller_commission_type ?: 'percentage';
                $seller_commission_rate = (float) $product->seller_commission_rate;
            } elseif ($grossMinor === 0) {
                $fallback = (float) get_setting('vendor_commission');
                if ($fallback > 0) {
                    $grossMinor = $this->percentMinor($lineMinor, $fallback);
                    $admin_profit_per = (string) $fallback;
                } else {
                    $unconfigured = true;
                }
            }

            if ($admin_profit_per === null && $lineMinor > 0 && $grossMinor > 0) {
                $admin_profit_per = (string) round(($grossMinor / $lineMinor) * 100, 2);
            }
        }

        $resellerMinor = 0;
        $seller_profit_per = null;
        if ($source_seller_id && $seller_id && (int) $source_seller_id !== (int) $seller_id && $seller_commission_rate > 0) {
            if ($seller_commission_type === 'percentage') {
                $resellerMinor = $this->percentMinor($grossMinor, $seller_commission_rate);
                $seller_profit_per = (string) $seller_commission_rate;
            } else {
                $resellerMinor = $this->flatMinor($seller_commission_rate, $qty);
                $seller_profit_per = (string) $seller_commission_rate;
            }
            $resellerMinor = min($resellerMinor, $grossMinor);
        }

        $adminMinor = max(0, $grossMinor - $resellerMinor);
        $sourceMinor = max(0, $lineMinor - $grossMinor);

        return [
            'admin_profit_per' => $admin_profit_per,
            'admin_profit_amount' => $this->fromMinor($adminMinor),
            'seller_profit_per' => $seller_profit_per,
            'seller_profit_amount' => $this->fromMinor($resellerMinor),
            'source_seller_profit_amount' => $this->fromMinor($sourceMinor),
            'source_seller_id' => $source_seller_id,
            'seller_id' => $seller_id,
            'commission_unconfigured' => $unconfigured,
        ];
    }

    private function toMinor(float|string|null $rupees): int
    {
        return (int) round(((float) $rupees) * 100);
    }

    private function fromMinor(int $minor): string
    {
        $sign = $minor < 0 ? '-' : '';
        $minor = abs($minor);
        $rupees = intdiv($minor, 100);
        $paisa = $minor % 100;
        if ($paisa === 0) {
            return $sign . $rupees;
        }

        return $sign . $rupees . '.' . str_pad((string) $paisa, 2, '0', STR_PAD_LEFT);
    }

    private function percentMinor(int $baseMinor, float|string|null $rate): int
    {
        $hundredths = (int) round(((float) $rate) * 100);
        if ($hundredths <= 0 || $baseMinor <= 0) {
            return 0;
        }

        return intdiv(($baseMinor * $hundredths) + 5000, 10000);
    }

    private function flatMinor(float|string|null $rate, int $qty): int
    {
        return $this->toMinor($rate) * max(1, $qty);
    }

    private function amountForRate(int $lineMinor, float|string|null $rate, ?string $type, int $qty): int
    {
        if (in_array($type, ['flat', 'amount'], true)) {
            return $this->flatMinor($rate, $qty);
        }

        return $this->percentMinor($lineMinor, $rate);
    }

    /**
     * Platform fee for settlement. The base is upstream merchandise, not the store price and not the store margin.
     */
    public function platformFeeMinor(Product $product, ?int $sourceSellerId, int $upstreamLineMinor, int $qty): int
    {
        $qty = max(1, $qty);
        $base = max(0, $upstreamLineMinor);

        if ($this->isProductWiseMode()) {
            if ((float) $product->admin_commission_rate > 0) {
                return $this->amountForRate($base, $product->admin_commission_rate, $product->admin_commission_type ?: 'percentage', $qty);
            }

            return 0;
        }

        $gross = 0;
        $catNode = $this->resolveCategoryCommissionNode($product->category_id);
        if ($catNode && (float) $catNode->commision_rate > 0) {
            $gross += $this->amountForRate($base, $catNode->commision_rate, $catNode->commission_rate_type ?: 'percentage', $qty);
        }

        $sourceShop = $sourceSellerId ? User::find($sourceSellerId)?->shop : null;
        if ($sourceShop && (float) $sourceShop->commission_percentage > 0) {
            $gross += $this->amountForRate($base, $sourceShop->commission_percentage, $sourceShop->commission_type ?: 'percentage', $qty);
        }

        if ($gross === 0 && (float) $product->admin_commission_rate > 0) {
            return $this->amountForRate($base, $product->admin_commission_rate, $product->admin_commission_type ?: 'percentage', $qty);
        }

        if ($gross === 0) {
            $fallback = (float) get_setting('vendor_commission');
            if ($fallback > 0) {
                return $this->percentMinor($base, $fallback);
            }
        }

        return $gross;
    }

    /**
     * Seller portal list: platform fee, owner net, and optional reseller cut using order-time rules.
     */
    public function sellerListingEconomics(Product $product, ?ProductSellerMap $map, float $unitPrice): array
    {
        $split = $this->calculateOrderDetailSplit($product, $map, $unitPrice, 1);

        return [
            'platform_fee' => (float) $split['admin_profit_amount'],
            'seller_payout' => (float) $split['source_seller_profit_amount'],
            'reseller_commission' => (float) ($split['seller_profit_amount'] ?? 0),
        ];
    }

    /**
     * In category/seller additive mode, persist an effective commission snapshot on the product row
     * so legacy reports and fallbacks stay aligned with CommissionResolverService.
     */
    public function applyResolvedCommissionSnapshot(Product $product, float $unitPrice): void
    {
        if ($this->isProductWiseMode()) {
            return;
        }

        $unitPrice = max(0.0, $unitPrice);
        if ($unitPrice <= 0) {
            $unitPrice = (float) $product->unit_price;
        }
        if ($unitPrice <= 0) {
            return;
        }

        $split = $this->calculateOrderDetailSplit($product, null, $unitPrice, 1);
        $gross = (float) $split['admin_profit_amount'];

        if ($gross <= 0 && !empty($split['commission_unconfigured'])) {
            $product->commission = 0;
            $product->save();

            return;
        }

        $product->commission = 1;

        if (!empty($split['admin_profit_per'])) {
            $product->admin_commission_type = 'percentage';
            $product->admin_commission_rate = number_format((float) $split['admin_profit_per'], 2, '.', '');
        } else {
            $product->admin_commission_type = 'flat';
            $product->admin_commission_rate = (string) $gross;
        }

        $catNode = $this->resolveCategoryCommissionNode($product->category_id);
        if ($catNode && (float) $catNode->seller_commission_rate > 0) {
            $product->seller_commission_type = $catNode->seller_commission_rate_type ?: 'percentage';
            $product->seller_commission_rate = (string) $catNode->seller_commission_rate;
        }

        $product->save();
    }
}

