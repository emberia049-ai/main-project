<?php

namespace App\Services;

class AdminActivationSnapshot
{
    /**
     * @return list<array{section: string, items: list<array{key: string, label: string, active: bool}>}>
     */
    public function forPage(): array
    {
        return [
            [
                'section' => 'System',
                'items' => [
                    $this->toggle('FORCE_HTTPS', 'HTTPS activation', env('FORCE_HTTPS') === 'On'),
                    $this->toggle('maintenance_mode', 'Maintenance mode', $this->settingOn('maintenance_mode')),
                    $this->toggle('disable_image_optimization', 'Disable image encoding', $this->settingOn('disable_image_optimization')),
                ],
            ],
            [
                'section' => 'Business',
                'items' => [
                    $this->toggle('vendor_system_activation', 'Vendor system', $this->settingOn('vendor_system_activation')),
                    $this->toggle('classified_product', 'Classified products', $this->settingOn('classified_product')),
                    $this->toggle('wallet_system', 'Wallet system', $this->settingOn('wallet_system')),
                    $this->toggle('cash_payment', 'Cash payment', $this->settingOn('cash_payment')),
                ],
            ],
        ];
    }

    /**
     * @return array{key: string, label: string, active: bool}
     */
    private function toggle(string $key, string $label, bool $active): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'active' => $active,
        ];
    }

    private function settingOn(string $type): bool
    {
        return (string) get_setting($type) === '1';
    }
}