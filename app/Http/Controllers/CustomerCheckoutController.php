<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductSellerMap;
use App\Services\CustomerCheckout;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CustomerCheckoutController extends Controller
{
    public function show(Request $request, CustomerCheckout $checkout)
    {
        $customer = $request->user();
        $items = Cart::query()->where('user_id', $customer->id)->get()->map(function ($item) use ($checkout) {
            $product = Product::query()->find($item->product_id);
            $map = ProductSellerMap::resolveByCartSkin($item->skin_code);
            $unit = $product ? $checkout->unitPrice($product, $map) : 0.0;

            return [
                'id' => $item->id,
                'name' => $product?->name ?: 'Product',
                'quantity' => (int) $item->quantity,
                'unitPrice' => number_format($unit, 2, '.', ''),
                'lineTotal' => number_format($unit * (int) $item->quantity, 2, '.', ''),
                'skin' => $item->skin_code,
            ];
        })->values();
        $total = $items->sum(fn ($item) => (float) $item['lineTotal']);

        $paymentMethods = $this->getPaymentMethods();

        return Inertia::render('Storefront/Checkout/Listing', [
            'pageTitle' => 'Cart and checkout',
            'notice' => session('success'),
            'items' => $items,
            'total' => number_format($total, 2, '.', ''),
            'totalLabel' => 'Cart total '.number_format($total, 2, '.', ''),
            'paymentMethods' => $paymentMethods,
            'routes' => [
                'update' => url('/cart/update'),
                'remove' => url('/cart/remove'),
                'place' => route('customer.checkout.store'),
                'orders' => route('customerorders.index'),
            ],
        ]);
    }

    public function store(Request $request, CustomerCheckout $checkout)
    {
        $paymentMethods = $this->getAllowedPaymentMethods();

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'address' => 'required|string|max:500',
            'payment_method' => 'nullable|in:'.implode(',', $paymentMethods),
        ], [
            'name.required' => 'Enter the recipient name.',
            'phone.required' => 'Enter a phone number.',
            'address.required' => 'Enter a delivery address.',
            'payment_method.in' => 'Choose a payment method.',
        ]);

        $method = $data['payment_method'] ?? 'cash_on_delivery';

        $combined = $checkout->place($request->user(), [
            'name' => $data['name'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'email' => $request->user()->email,
            'payment_method' => $method,
        ]);

        if (in_array($method, $this->enabledGatewayKeys(), true)) {
            $order = $combined->orders->first();
            if ($order) {
                return redirect()->route('customer.payment.gateway.start', $order->id);
            }
        }

        return redirect()
            ->route('customerorders.index')
            ->with('success', 'Order '.$combined->id.' placed. Payment is unpaid.');
    }

    /**
     * Payment methods shown on the checkout page.
     */
    public function getPaymentMethods(): array
    {
        $methods = [
            ['value' => 'cash_on_delivery', 'label' => 'Cash on delivery'],
            ['value' => 'manual', 'label' => 'Manual transfer'],
        ];

        foreach ($this->enabledGatewayConfigs() as $key => $config) {
            $methods[] = [
                'value' => $key,
                'label' => match ($key) {
                    'stripe' => 'Card (Stripe)',
                    'razorpay' => 'Card (Razorpay)',
                    default => 'Card (online)',
                },
            ];
        }

        return $methods;
    }

    /**
     * Allowed values for payment_method validation.
     */
    public function getAllowedPaymentMethods(): array
    {
        return array_merge(
            ['cash_on_delivery', 'manual'],
            array_keys($this->enabledGatewayConfigs())
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function enabledGatewayConfigs(): array
    {
        $enabled = [];
        foreach (config('payments', []) as $key => $config) {
            if (!is_array($config)) {
                continue;
            }
            if (($config['type'] ?? null) !== 'gateway') {
                continue;
            }
            if (!($config['enabled'] ?? false)) {
                continue;
            }
            $enabled[$key] = $config;
        }

        return $enabled;
    }

    /**
     * @return list<string>
     */
    private function enabledGatewayKeys(): array
    {
        return array_keys($this->enabledGatewayConfigs());
    }
}