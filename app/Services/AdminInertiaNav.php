<?php

namespace App\Services;

class AdminInertiaNav
{
    /**
     * Commerce MVP admin navigation for Inertia chrome (parity with legacy sidenav for ops surfaces).
     *
     * @return list<array{title: string, items: list<array{label: string, href: string}>}>
     */
    public function sections(): array
    {
        $sections = [
            [
                'title' => 'Command & Telemetry',
                'items' => [
                    ['label' => 'Dashboard', 'href' => route('admin.dashboard')],
                    ['label' => 'Operational dashboard', 'href' => route('admin.operations.dashboard')],
                ],
            ],
            [
                'title' => 'Marketplace ops',
                'items' => [
                    ['label' => 'Seller approvals', 'href' => route('admin.moderation.sellers')],
                    ['label' => 'Seller KYC', 'href' => route('admin.seller_kyc.index')],
                    ['label' => 'Product moderation', 'href' => route('admin.moderation.products')],
                    ['label' => 'Brand partners', 'href' => route('admin.brand_partners.index')],
                    ['label' => 'Brand inquiries', 'href' => route('admin.brand_inquiries.index')],
                    ['label' => 'Order fulfillment', 'href' => route('admin.fulfillment.orders')],
                    ['label' => 'All products', 'href' => route('products.all')],
                    ['label' => 'Reports', 'href' => route('admin.reports.index')],
                ],
            ],
            [
                'title' => 'Finance',
                'items' => [
                    ['label' => 'Seller payouts', 'href' => route('admin.seller_payouts.index')],
                    ['label' => 'Courier payouts', 'href' => route('admin.courier_payouts.index')],
                    ['label' => 'COD remittances', 'href' => route('admin.cod_remittances.index')],
                    ['label' => 'Customer refunds', 'href' => route('admin.refund_requests.index')],
                    ['label' => 'Deposit requests', 'href' => route('admin.deposit_requests')],
                ],
            ],
            [
                'title' => 'Configuration',
                'items' => [
                    ['label' => 'Setup hub', 'href' => route('admin.settings.index')],
                    ['label' => 'General settings', 'href' => route('general_setting.index')],
                    ['label' => 'Addon manager', 'href' => route('addons.index')],
                    ['label' => 'Commission settings', 'href' => route('business_settings.vendor_commission')],
                    ['label' => 'Legacy admin index', 'href' => route('admin.legacy.hub')],
                    ['label' => 'All orders', 'href' => route('all_orders.index')],
                ],
            ],
        ];

        if (!auth()->user()?->can('view_seller_kyc')) {
            $sections[1]['items'] = array_values(array_filter(
                $sections[1]['items'],
                fn (array $item): bool => $item['label'] !== 'Seller KYC'
            ));
        }

        if (!auth()->user()?->can('view_customer_refunds')) {
            $sections[2]['items'] = array_values(array_filter(
                $sections[2]['items'],
                fn (array $item): bool => $item['label'] !== 'Customer refunds'
            ));
        }

        $user = auth()->user();
        if ($user?->user_type === 'admin' && $user->can('pos_manager') && addon_is_activated('pos_system')) {
            $sections[0]['items'][] = ['label' => 'POS cashier', 'href' => route('poin-of-sales.index')];
        }

        if ($user?->can('view_product_categories')) {
            $sections[1]['items'][] = ['label' => 'Categories', 'href' => route('categories.index')];
        }

        $hidden = [];
        if (!$user?->can('show_all_products')) {
            $hidden[] = 'All products';
        }
        if (!$user?->canAny(['view_all_orders', 'view_inhouse_orders', 'view_seller_orders', 'view_pickup_point_orders', 'view_all_offline_payment_orders'])) {
            $hidden[] = 'All orders';
            $hidden[] = 'Order fulfillment';
        }
        if ($user?->user_type !== 'admin') {
            $hidden[] = 'Legacy admin index';
        }
        foreach ($sections as &$section) {
            $section['items'] = array_values(array_filter(
                $section['items'],
                fn (array $item): bool => !in_array($item['label'], $hidden, true)
            ));
        }
        unset($section);

        return $sections;
    }

    /**
     * @return list<string>
     */
    public function hrefs(): array
    {
        $hrefs = [];
        foreach ($this->sections() as $section) {
            foreach ($section['items'] as $item) {
                $hrefs[] = $item['href'];
            }
        }

        return $hrefs;
    }
}
