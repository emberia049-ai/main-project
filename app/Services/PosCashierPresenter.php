<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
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
            $lineGross = $product ? PosCartPricing::lineGross($cart, $product) : 0.0;
            $lineDisc = $product ? PosCartPricing::lineDiscountAmount($cart, $product) : 0.0;

            return [
                'id' => (int) $cart->id,
                'name' => $product ? (string) $product->name : 'Product',
                'variant' => (string) $cart->variation,
                'quantity' => (int) $cart->quantity,
                'unitPrice' => single_price($unit),
                'lineTotal' => single_price(max(0, $lineGross - $lineDisc)),
                'discount' => round($lineDisc, 2),
                'discountFormatted' => single_price($lineDisc),
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, Cart>  $carts
     */
    private function totals(Collection $carts): array
    {
        $subtotal = 0.0;
        $tax = 0.0;
        $lineDiscountTotal = 0.0;
        foreach ($carts as $cartItem) {
            $product = $cartItem->product ?? Product::find($cartItem->product_id);
            if (!$product) {
                continue;
            }
            $lineGross = PosCartPricing::lineGross($cartItem, $product);
            $lineDisc = PosCartPricing::lineDiscountAmount($cartItem, $product);
            $lineDiscountTotal += $lineDisc;
            $subtotal += $lineGross - $lineDisc;
            $tax += PosCartPricing::lineTax($cartItem, $product);
        }
        $grand = $subtotal + $tax;

        return [
            'subtotal' => single_price($subtotal),
            'tax' => single_price($tax),
            'lineDiscountTotal' => single_price($lineDiscountTotal),
            'lineDiscountTotalRaw' => round($lineDiscountTotal, 2),
            'grandTotal' => single_price($grand),
            'grandTotalRaw' => round($grand, 2),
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
}