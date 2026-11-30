<?php

namespace App\Services;

class AdminFulfillmentConfigSnapshot
{
    /**
     * @return array{shippingType: string, shippingTypeLabel: string, flatRateCost: string, adminProductCost: string}
     */
    public function shipping(): array
    {
        $type = (string) get_setting('shipping_type');

        return [
            'shippingType' => $type,
            'shippingTypeLabel' => $this->shippingLabel($type),
            'flatRateCost' => (string) get_setting('flat_rate_shipping_cost'),
            'adminProductCost' => (string) get_setting('shipping_cost_admin'),
        ];
    }

    /**
     * @return array{minimumCheck: bool, minimumAmount: string}
     */
    public function orders(): array
    {
        return [
            'minimumCheck' => (string) get_setting('minimum_order_amount_check') === '1',
            'minimumAmount' => (string) get_setting('minimum_order_amount'),
        ];
    }

    private function shippingLabel(string $type): string
    {
        return match ($type) {
            'product_wise_shipping' => 'Product wise shipping cost',
            'flat_rate' => 'Flat rate shipping cost',
            'seller_wise_shipping' => 'Seller wise flat shipping cost',
            'area_wise_shipping' => 'Area wise flat shipping cost',
            'carrier_wise_shipping' => 'Carrier wise shipping cost',
            '' => 'Not set',
            default => $type,
        };
    }
}
