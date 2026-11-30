<?php

namespace App\Services;

use App\Models\PaymentMethod;

class AdminPaymentMethodsSnapshot
{
    /**
     * @return array{cashPayment: bool, methods: list<array{name: string, label: string, active: bool}>}
     */
    public function forPage(): array
    {
        $methods = PaymentMethod::query()
            ->whereNull('addon_identifier')
            ->orderBy('name')
            ->get(['name', 'active'])
            ->map(function (PaymentMethod $method): array {
                $name = (string) $method->name;

                return [
                    'name' => $name,
                    'label' => ucfirst(str_replace('_', ' ', $name)),
                    'active' => (int) $method->active === 1,
                ];
            })
            ->values()
            ->all();

        return [
            'cashPayment' => (string) get_setting('cash_payment') === '1',
            'methods' => $methods,
        ];
    }
}
