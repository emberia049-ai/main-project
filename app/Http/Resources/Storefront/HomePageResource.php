<?php

namespace App\Http\Resources\Storefront;

use Illuminate\Support\Collection;

class HomePageResource
{
    /**
     * @param  Collection<int, array<string, mixed>>  $featuredOffers
     * @param  Collection<int, array<string, mixed>>  $brands
     * @param  Collection<int, array<string, mixed>>  $categories
     */
    public static function make(
        Collection $featuredOffers,
        Collection $brands,
        Collection $categories,
    ): array {
        $config = config('bighouz_homepage');

        return [
            'hero' => $config['hero'] ?? [],
            'howItWorks' => $config['how_it_works'] ?? [],
            'trustStrip' => $config['trust_strip'] ?? [],
            'compareHint' => $config['compare_hint'] ?? [],
            'sections' => $config['sections'] ?? [],
            'benefits' => $config['benefits'] ?? [],
            'skin' => $config['skin'] ?? [],
            'partnerRoles' => self::partnerRolesWithUrls($config['partner_roles'] ?? []),
            'featureFlags' => $config['features'] ?? [],
            'featuredOffers' => $featuredOffers->values()->all(),
            'brands' => $brands->values()->all(),
            'categories' => $categories->values()->all(),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $roles
     * @return array<int, array<string, mixed>>
     */
    private static function partnerRolesWithUrls(array $roles): array
    {
        return array_map(static function (array $role): array {
            $base = match ($role['route_key'] ?? '') {
                'sellerJoin' => route('shops.create'),
                default => url('/shops/create'),
            };
            $query = $role['query'] ?? [];
            $href = $query ? $base.'?'.http_build_query($query) : $base;

            return array_merge($role, ['href' => $href]);
        }, $roles);
    }
}
