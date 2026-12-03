<?php

namespace App\Utility;

use App\Models\Cart;
use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutStock;
use App\Services\PosCashierCatalog;
use App\Services\PosCartPricing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PosUtility
{
    /**
     * @param  array{category?: mixed, brand?: mixed, keyword?: string}  $filters
     */
    public static function product_search(array $filters): Collection
    {
        return app(PosCashierCatalog::class)->search($filters['keyword'] ?? null, 48);
    }

    /**
     * @param  Collection<int, Cart>|iterable<int, Cart>  $carts
     */
    public static function updatePosUserCartData(iterable $carts, ?int $userId, ?string $tempUserId): void
    {
        foreach ($carts as $cart) {
            $cart->user_id = $userId;
            $cart->temp_user_id = $tempUserId;
            $cart->save();
        }
    }

  public static function addToCart(int $stockId, ?int $userId, ?string $tempUserId): array
    {
        $stock = app(PosCashierCatalog::class)->stockForSale($stockId);
        if (!$stock) {
            return ['success' => false, 'message' => translate('Product not available')];
        }

        $ownerId = self::ownerId();
        $product = Product::with(['stocks', 'taxes'])->find($stock->product_id);
        if (!$product) {
            return ['success' => false, 'message' => translate('Product not available')];
        }
        $variation = $stock->variant ?? '';

        $cart = Cart::query()
            ->where('owner_id', $ownerId)
            ->where('product_id', $product->id)
            ->where('variation', $variation)
            ->when($userId, fn ($q) => $q->where('user_id', $userId)->whereNull('temp_user_id'))
            ->when(!$userId, fn ($q) => $q->where('temp_user_id', $tempUserId)->whereNull('user_id'))
            ->first();

        if ($cart) {
            if ($cart->quantity + 1 > (int) $stock->qty) {
                return ['success' => false, 'message' => translate('Limited stock available')];
            }
            $cart->quantity += 1;
            $cart->save();
        } else {
            $cart = new Cart;
            $cart->owner_id = $ownerId;
            $cart->user_id = $userId;
            $cart->temp_user_id = $userId ? null : $tempUserId;
            $cart->product_id = $product->id;
            $cart->variation = $variation;
            $cart->quantity = 1;
            $cart->price = cart_product_price($cart, $product, false, false);
            $cart->tax = cart_product_tax($cart, $product, false);
            $cart->shipping_cost = 0;
            $cart->discount = 0;
            $cart->save();
        }

        return ['success' => true, 'message' => translate('Product added to cart'), 'cart_id' => $cart->id];
    }

    public static function addToCartByScanCode(string $code, ?int $userId, ?string $tempUserId): array
    {
        $stockId = app(PosCashierCatalog::class)->findStockIdByScanCode($code);
        if (!$stockId) {
            return ['success' => false, 'message' => translate('Product not found for this barcode or SKU')];
        }

        return self::addToCart($stockId, $userId, $tempUserId);
    }

    public static function applyLineDiscount(Cart $cart, string $type, float $value): array
    {
        if ((int) $cart->owner_id !== self::ownerId()) {
            return ['success' => false, 'message' => translate('Unauthorized')];
        }

        $product = Product::with('stocks')->find($cart->product_id);
        if (!$product) {
            return ['success' => false, 'message' => translate('Product not available')];
        }

        $lineGrossMinor = PosCartPricing::lineGrossMinor($cart, $product);
        $computed = PosCartPricing::computeLineDiscountMinor($lineGrossMinor, $type, $value);
        if (isset($computed['message'])) {
            return ['success' => false, 'message' => $computed['message']];
        }

        $cart->discount = PosCartPricing::fromMinor($computed['minor']);
        $cart->save();

        return ['success' => true, 'message' => translate('Discount applied')];
    }

    public static function updateCartItemQuantity(Cart $cart, array $input): array
    {
        $quantity = (int) ($input['quantity'] ?? 0);
        if ($quantity < 1) {
            $cart->delete();

            return ['success' => true, 'message' => translate('Cart updated')];
        }

        $product = Product::with('stocks')->find($cart->product_id);
        $max = self::maxQtyForCart($product, $cart->variation);
        if ($max !== null && $quantity > $max) {
            return ['success' => false, 'message' => translate('Limited stock available')];
        }

        $cart->quantity = $quantity;
        $cart->save();

        return ['success' => true, 'message' => translate('Cart updated')];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function orderStore(array $payload): array
    {
        $userId = isset($payload['user_id']) ? (int) $payload['user_id'] : null;
        $tempUserId = $payload['temp_user_id'] ?? $payload['temUserId'] ?? null;
        if (!$userId && !$tempUserId) {
            return ['success' => false, 'message' => translate('Cart session is invalid')];
        }

        $paymentOption = (string) ($payload['payment_option'] ?? 'cash');
        $markPaid = $paymentOption === 'cash';

        try {
            $orderId = DB::transaction(function () use ($payload, $markPaid, $paymentOption, $userId, $tempUserId) {
                $carts = Cart::query()
                    ->where('owner_id', self::ownerId())
                    ->where('user_id', $userId)
                    ->where('temp_user_id', $userId ? null : $tempUserId)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                if ($carts->isEmpty()) {
                    throw new \RuntimeException(translate('Your cart is empty'));
                }

                app(CheckoutStock::class)->reserve($carts);

                $customer = self::resolveCustomer($userId, $payload);
                if (!$customer) {
                    throw new \RuntimeException(translate('Select or enter a customer'));
                }

                $shippingAddress = json_encode([
                    'name' => (string) ($payload['customer_name'] ?? $customer->name),
                    'phone' => (string) ($payload['customer_phone'] ?? $customer->phone ?? ''),
                    'address' => (string) ($payload['address'] ?? 'POS walk-in'),
                    'city' => (string) ($payload['city'] ?? ''),
                    'postal_code' => (string) ($payload['postal_code'] ?? ''),
                ]);

                $combined = new CombinedOrder;
                $combined->user_id = $customer->id;
                $combined->shipping_address = $shippingAddress;
                $combined->payment_method = $markPaid ? 'cash' : 'cash_on_delivery';
                $combined->order_type = 'personal';
                $combined->status = 'pending';
                $combined->grand_total = 0;
                $combined->save();

                $order = new Order;
                $order->combined_order_id = $combined->id;
                $order->user_id = $customer->id;
                $order->seller_id = self::ownerId();
                $order->shipping_address = $shippingAddress;
                $order->payment_type = $markPaid ? 'cash' : 'cash_on_delivery';
                $order->payment_status = $markPaid ? 'paid' : 'unpaid';
                $order->delivery_status = 'pending';
                $order->order_from = 'pos';
                $order->delivery_viewed = '0';
                $order->payment_status_viewed = '0';
                $order->code = date('Ymd-His').random_int(10, 99);
                $order->date = time();
                $order->save();

                $subtotalMinor = 0;
                $taxMinor = 0;

                foreach ($carts as $cartItem) {
                    $product = Product::with(['stocks', 'taxes'])->find($cartItem->product_id);
                    if (!$product) {
                        continue;
                    }
                    $lineGrossMinor = PosCartPricing::lineGrossMinor($cartItem, $product);
                    $lineDiscountMinor = PosCartPricing::lineDiscountMinor($cartItem, $product);
                    $lineSubtotalMinor = $lineGrossMinor - $lineDiscountMinor;
                    $lineTaxMinor = PosCartPricing::lineTaxMinor($cartItem, $product);
                    $subtotalMinor += $lineSubtotalMinor;
                    $taxMinor += $lineTaxMinor;

                    $detail = new OrderDetail;
                    $detail->order_id = $order->id;
                    $detail->seller_id = $product->user_id;
                    $detail->product_id = $product->id;
                    $detail->variation = $cartItem->variation;
                    $detail->price = PosCartPricing::fromMinor($lineSubtotalMinor);
                    $detail->tax = PosCartPricing::fromMinor($lineTaxMinor);
                    $detail->shipping_cost = 0;
                    $detail->shipping_type = 'home_delivery';
                    $detail->quantity = (int) $cartItem->quantity;
                    $detail->save();

                }

                $orderDiscountMinor = PosCartPricing::computeOrderDiscountMinor(
                    $subtotalMinor + $taxMinor,
                    (string) ($payload['order_discount_type'] ?? ''),
                    (float) ($payload['order_discount_value'] ?? 0)
                );
                $grandTotalMinor = max(0, $subtotalMinor + $taxMinor - $orderDiscountMinor);
                $orderDiscount = PosCartPricing::fromMinor($orderDiscountMinor);
                $grandTotal = PosCartPricing::fromMinor($grandTotalMinor);
                $order->grand_total = $grandTotal;
                $order->coupon_discount = round($orderDiscount, 2);
                $order->save();
                $combined->grand_total = $grandTotal;
                $combined->save();

                Cart::query()->where('owner_id', self::ownerId())->whereIn('id', $carts->pluck('id'))->delete();

                return $order->id;
            }, 3);
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }

        return ['success' => true, 'message' => translate('Order placed successfully'), 'order_id' => $orderId];
    }

    private static function ownerId(): int
    {
        $user = auth()->user();
        if ($user && in_array($user->user_type, ['admin', 'staff'], true)) {
            return (int) get_admin()->id;
        }

        return (int) $user->id;
    }

    private static function maxQtyForCart(?Product $product, string $variation): ?int
    {
        if (!$product) {
            return null;
        }
        foreach ($product->stocks as $stock) {
            if ((string) $stock->variant === $variation) {
                return (int) $stock->qty;
            }
        }

        return $product->stocks->first()?->qty;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function resolveCustomer(?int $userId, array $payload): ?User
    {
        if ($userId) {
            return User::query()->where('id', $userId)->where('user_type', 'customer')->first();
        }

        $phone = trim((string) ($payload['customer_phone'] ?? ''));
        $name = trim((string) ($payload['customer_name'] ?? ''));
        if ($phone === '' && $name === '') {
            return null;
        }

        if ($phone !== '') {
            $existing = User::query()->where('phone', $phone)->where('user_type', 'customer')->first();
            if ($existing) {
                return $existing;
            }
        }

        $customer = new User;
        $customer->name = $name !== '' ? $name : 'POS Walk-in';
        $customer->email = 'pos-'.bin2hex(random_bytes(6)).'@walkin.bighouz.local';
        $customer->phone = $phone !== '' ? $phone : null;
        $customer->user_type = 'customer';
        $customer->email_verified_at = now();
        $customer->password = bcrypt(bin2hex(random_bytes(12)));
        $customer->save();

        return $customer;
    }
}
