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

        return Inertia::render('Storefront/Checkout/Listing', [
            'pageTitle' => 'Cart and checkout',
            'notice' => session('success'),
            'items' => $items,
            'total' => number_format($total, 2, '.', ''),
            'totalLabel' => 'Cart total '.number_format($total, 2, '.', ''),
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
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'address' => 'required|string|max:500',
        ], [
            'name.required' => 'Enter the recipient name.',
            'phone.required' => 'Enter a phone number.',
            'address.required' => 'Enter a delivery address.',
        ]);

        $combined = $checkout->place($request->user(), [
            'name' => $data['name'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'email' => $request->user()->email,
        ]);

        return redirect()
            ->route('customerorders.index')
            ->with('success', 'Order '.$combined->id.' placed. Payment is unpaid.');
    }
}
