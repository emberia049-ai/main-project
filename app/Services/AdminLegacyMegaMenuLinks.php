<?php

namespace App\Services;

class AdminLegacyMegaMenuLinks
{
    /**
     * Deep links for long-tail Blade admin surfaces still on the legacy mega-menu.
     *
     * @return list<array{title: string, items: list<array{label: string, href: string}>}>
     */
    public function sections(): array
    {
        return [
            [
                'title' => 'Setup & configuration (Blade)',
                'items' => [
                    ['label' => 'Feature activation', 'href' => route('activation.index')],
                    ['label' => 'Payment methods', 'href' => route('payment_method.index')],
                    ['label' => 'Shipping configuration', 'href' => route('shipping_configuration.index')],
                    ['label' => 'Order configuration', 'href' => route('order_configuration.index')],
                    ['label' => 'Languages', 'href' => route('languages.index')],
                    ['label' => 'Currencies', 'href' => route('currency.index')],
                ],
            ],
            [
                'title' => 'Website & marketing (Blade)',
                'items' => [
                    ['label' => 'Newsletters', 'href' => route('newsletters.index')],
                    ['label' => 'Dynamic popups', 'href' => route('dynamic-popups.index')],
                    ['label' => 'Custom alerts', 'href' => route('custom-alerts.index')],
                ],
            ],
            [
                'title' => 'Catalog long-tail (Blade)',
                'items' => [
                    ['label' => 'Categories', 'href' => route('categories.index')],
                    ['label' => 'Brands', 'href' => route('brands.index')],
                    ['label' => 'Customers', 'href' => route('customers.index')],
                    ['label' => 'Sellers', 'href' => route('sellers.index')],
                ],
            ],
        ];
    }
}