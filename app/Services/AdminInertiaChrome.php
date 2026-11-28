<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;

class AdminInertiaChrome
{
    public function sharedProps(): array
    {
        $user = Auth::user();
        $name = $user?->name ?? 'Admin';

        return [
            'adminContext' => [
                'name' => $name,
                'email' => $user?->email,
                'siteName' => (string) get_setting('site_name'),
                'logoUrl' => get_setting('system_logo_white') !== null
                    ? uploaded_asset(get_setting('system_logo_white'))
                    : static_asset('assets/img/logo.png'),
            ],
            'adminNav' => [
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
                        ['label' => 'Order fulfillment', 'href' => route('admin.fulfillment.orders')],
                    ],
                ],
                [
                    'title' => 'Finance',
                    'items' => [
                        ['label' => 'Seller payouts', 'href' => route('admin.seller_payouts.index')],
                        ['label' => 'Courier payouts', 'href' => route('admin.courier_payouts.index')],
                        ['label' => 'COD remittances', 'href' => route('admin.cod_remittances.index')],
                        ['label' => 'Customer refunds', 'href' => route('admin.refund_requests.index')],
                    ],
                ],
                [
                    'title' => 'Configuration',
                    'items' => [
                        ['label' => 'Commission settings', 'href' => route('business_settings.vendor_commission')],
                        ['label' => 'All orders (legacy)', 'href' => route('all_orders.index')],
                    ],
                ],
            ],
            'labels' => [
                'adminNavigation' => 'Admin navigation',
                'skipToContent' => 'Skip to main content',
                'menuSearch' => 'Search menu',
                'logout' => 'Log out',
                'viewStorefront' => 'View storefront',
            ],
            'adminRoutes' => [
                'logout' => route('logout'),
                'storefront' => route('home'),
            ],
        ];
    }
}