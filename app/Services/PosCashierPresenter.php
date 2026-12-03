<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class PosCashierPresenter
{
    public function __construct(
        private PosCashierCatalog $catalog,
    ) {}

    /**
     * @return array{products: list<array>, cart: array, totals: array, customers: list<array>}
     */
    public function pageState(?string $keyword, ?int $customerId, string $tempUserId): array
    {
        $products = $this->catalog->search($keyword, 32)->map(fn ($row) => $this->catalog->mapProductRow($row))->all();
        $carts = get_pos_user_cart($customerId, $customerId ? null : $tempUserId);

        return [
            'products' => $products,
            'cart' => $this->mapCart($carts),
            'totals' => $this->totals($carts),
            'customers' => $this->recentCustomers(),
            'selectedAddress' => $this->addressForCustomer($customerId),
            'session' => [
                'customerId' => $customerId,
                'tempUserId' => $tempUserId,
            ],
        ];
    }

    /**
     * @param  Collection<int, Cart>  $carts
     */
    private function mapCart(Collection $carts): array
    {
        return $carts->map(function (Cart $cart): array {
            $product = $cart->product ?? Product::find($cart->product_id);
            $unit = $product ? (float) cart_product_price($cart, $product, false, false) : 0.0;
            $lineGrossMinor = $product ? PosCartPricing::lineGrossMinor($cart, $product) : 0;
            $lineDiscountMinor = $product ? PosCartPricing::lineDiscountMinor($cart, $product) : 0;

            return [
                'id' => (int) $cart->id,
                'name' => $product ? (string) $product->name : 'Product',
                'variant' => (string) $cart->variation,
                'quantity' => (int) $cart->quantity,
                'unitPrice' => single_price($unit),
                'lineTotal' => single_price(PosCartPricing::fromMinor(max(0, $lineGrossMinor - $lineDiscountMinor))),
                'discount' => PosCartPricing::fromMinor($lineDiscountMinor),
                'discountFormatted' => single_price(PosCartPricing::fromMinor($lineDiscountMinor)),
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, Cart>  $carts
     */
    private function totals(Collection $carts): array
    {
        $subtotalMinor = 0;
        $taxMinor = 0;
        $lineDiscountTotalMinor = 0;
        foreach ($carts as $cartItem) {
            $product = $cartItem->product ?? Product::find($cartItem->product_id);
            if (!$product) {
                continue;
            }
            $lineGrossMinor = PosCartPricing::lineGrossMinor($cartItem, $product);
            $lineDiscountMinor = PosCartPricing::lineDiscountMinor($cartItem, $product);
            $lineDiscountTotalMinor += $lineDiscountMinor;
            $subtotalMinor += $lineGrossMinor - $lineDiscountMinor;
            $taxMinor += PosCartPricing::lineTaxMinor($cartItem, $product);
        }
        $grandMinor = $subtotalMinor + $taxMinor;

        return [
            'subtotal' => single_price(PosCartPricing::fromMinor($subtotalMinor)),
            'tax' => single_price(PosCartPricing::fromMinor($taxMinor)),
            'lineDiscountTotal' => single_price(PosCartPricing::fromMinor($lineDiscountTotalMinor)),
            'lineDiscountTotalRaw' => PosCartPricing::fromMinor($lineDiscountTotalMinor),
            'grandTotal' => single_price(PosCartPricing::fromMinor($grandMinor)),
            'grandTotalRaw' => PosCartPricing::fromMinor($grandMinor),
        ];
    }

    /**
     * @return list<array{id: int, label: string}>
     */
    private function recentCustomers(): array
    {
        return User::query()
            ->where('user_type', 'customer')
            ->whereNotNull('email_verified_at')
            ->orderByDesc('created_at')
            ->limit(12)
            ->get()
            ->map(fn (User $user): array => [
                'id' => (int) $user->id,
                'label' => trim($user->name.' · '.($user->phone ?? $user->email)),
            ])
            ->all();
    }

    /**
     * @return array{address: string, city: string, postalCode: string}|null
     */
    private function addressForCustomer(?int $customerId): ?array
    {
        if (!$customerId) {
            return null;
        }

        $address = Address::query()
            ->where('user_id', $customerId)
            ->orderByDesc('set_default')
            ->orderByDesc('id')
            ->first();
        if (!$address) {
            return null;
        }

        $city = '';
        if ($address->city_id) {
            $city = (string) (DB::table('cities')->where('id', $address->city_id)->value('name') ?? '');
        }

        return [
            'address' => (string) ($address->address ?? ''),
            'city' => $city,
            'postalCode' => (string) ($address->postal_code ?? ''),
        ];
    }
}
