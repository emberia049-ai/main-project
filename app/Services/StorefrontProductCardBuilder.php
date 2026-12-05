<?php

namespace App\Services;

use App\Models\Product;

/**
 * Builds the shared storefront product-card payload used by legacy and Inertia pages.
 */
class StorefrontProductCardBuilder
{
    public static function build(Product $product): array
    {
        return [
            ...self::identityFields($product),
            'discountPercent' => (int) discount_in_percentage($product),
            'basePrice' => self::basePrice($product),
            'price' => self::price($product),
            'rating' => (float) $product->rating,
        ];
    }

    public static function buildHomepage(Product $product): array
    {
        return [
            ...self::identityFields($product),
            'canCart' => show_global_cart(),
            'isWholesale' => (bool) $product->wholesale_product,
            'discountPercent' => (int) discount_in_percentage($product),
            'offerType' => $product->auction_product == 1 ? 'auction' : ($product->wholesale_product ? 'b2b_inquiry' : 'b2c'),
            'basePrice' => self::basePrice($product),
            'price' => self::price($product),
        ];
    }

    private static function identityFields(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->getTranslation('name'),
            'href' => $product->auction_product == 1 ? route('auction-product', $product->slug) : route('product', $product->slug),
            'imageUrl' => get_image($product->thumbnail),
            'isAuction' => (bool) $product->auction_product,
        ];
    }

    private static function basePrice(Product $product): ?string
    {
        return $product->auction_product == 1
            ? null
            : html_entity_decode(strip_tags((string) home_base_price($product)), ENT_QUOTES, 'UTF-8');
    }

    private static function price(Product $product): string
    {
        $price = $product->auction_product == 1
            ? single_price($product->starting_bid)
            : home_discounted_base_price($product);

        return html_entity_decode(strip_tags((string) $price), ENT_QUOTES, 'UTF-8');
    }
}
