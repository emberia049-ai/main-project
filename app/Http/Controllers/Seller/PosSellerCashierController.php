<?php

namespace App\Http\Controllers\Seller;

use App\Models\Cart;
use App\Services\PosCashierPresenter;
use App\Utility\PosUtility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

class PosSellerCashierController extends Controller
{
    public function index(Request $request, PosCashierPresenter $presenter)
    {
        $this->assertPosAddon();
        [$customerId, $tempUserId] = $this->sessionKeys($request);

        return Inertia::render('Seller/Pos/Cashier', array_merge([
            'pageTitle' => translate('POS terminal'),
            'checkoutNotice' => session('pos_checkout_success'),
            'filters' => ['search' => trim((string) $request->input('search', ''))],
            'routes' => [
                'index' => route('poin-of-sales.seller_index'),
                'dashboard' => route('seller.dashboard'),
                'add' => route('seller.pos.cashier.add'),
                'scan' => route('seller.pos.cashier.scan'),
                'update' => route('seller.pos.cashier.update'),
                'remove' => route('seller.pos.cashier.remove'),
                'discount' => route('seller.pos.cashier.discount'),
                'checkout' => route('seller.pos.cashier.checkout'),
                'customer' => route('seller.pos.cashier.customer'),
            ],
        ], $presenter->pageState(
            trim((string) $request->input('search', '')),
            $customerId,
            $tempUserId
        )));
    }

    public function add(Request $request)
    {
        $this->assertPosAddon();
        [$customerId, $tempUserId] = $this->sessionKeys($request);

        $stockId = (int) $request->input('stock_id');
        PosUtility::addToCart($stockId, $customerId, $customerId ? null : $tempUserId);

        return back();
    }

    public function scan(Request $request)
    {
        $this->assertPosAddon();
        [$customerId, $tempUserId] = $this->sessionKeys($request);

        $response = PosUtility::addToCartByScanCode(
            trim((string) $request->input('code', '')),
            $customerId,
            $customerId ? null : $tempUserId
        );
        if (!($response['success'] ?? false)) {
            return back()->withErrors(['scan' => $response['message'] ?? 'Scan failed']);
        }

        return back();
    }

    public function discount(Request $request)
    {
        $this->assertPosAddon();
        $cart = Cart::findOrFail((int) $request->input('cart_id'));
        $this->assertCartOwned($cart);
        $response = PosUtility::applyLineDiscount(
            $cart,
            (string) $request->input('discount_type', 'fixed'),
            (float) $request->input('discount_value')
        );
        if (!($response['success'] ?? false)) {
            return back()->withErrors(['discount' => $response['message'] ?? 'Discount failed']);
        }

        return back();
    }

    public function update(Request $request)
    {
        $this->assertPosAddon();
        $cart = Cart::findOrFail((int) $request->input('cart_id'));
        $this->assertCartOwned($cart);
        PosUtility::updateCartItemQuantity($cart, ['quantity' => (int) $request->input('quantity')]);

        return back();
    }

    public function remove(Request $request)
    {
        $this->assertPosAddon();
        $cart = Cart::where('id', (int) $request->input('cart_id'))->firstOrFail();
        $this->assertCartOwned($cart);
        $cart->delete();

        return back();
    }

    public function setCustomer(Request $request)
    {
        $this->assertPosAddon();
        [$customerId, $tempUserId] = $this->sessionKeys($request);
        $newCustomerId = $request->filled('customer_id') ? (int) $request->input('customer_id') : null;

        $carts = get_pos_user_cart($customerId, $tempUserId);
        if ($carts->isNotEmpty()) {
            PosUtility::updatePosUserCartData($carts, $newCustomerId, $newCustomerId ? null : $tempUserId);
        }

        if ($newCustomerId) {
            Session::put('pos.seller.user_id', $newCustomerId);
        } else {
            Session::forget('pos.seller.user_id');
        }

        return back();
    }

    public function checkout(Request $request)
    {
        $this->assertPosAddon();
        [$customerId, $tempUserId] = $this->sessionKeys($request);

        $response = PosUtility::orderStore([
            'user_id' => $customerId,
            'temp_user_id' => $customerId ? null : $tempUserId,
            'payment_option' => $request->input('payment_option') === 'cash' ? 'cash' : 'cash_on_delivery',
            'customer_name' => $request->input('customer_name'),
            'customer_phone' => $request->input('customer_phone'),
            'address' => $request->input('address'),
            'city' => $request->input('city'),
            'postal_code' => $request->input('postal_code'),
            'order_discount_type' => $request->input('order_discount_type'),
            'order_discount_value' => $request->input('order_discount_value'),
        ]);

        if (!($response['success'] ?? false)) {
            return back()->withErrors(['checkout' => $response['message'] ?? 'Checkout failed']);
        }

        Session::forget('pos.seller.user_id');
        Session::put('pos.seller.temp_user_id', bin2hex(random_bytes(10)));

        return redirect()
            ->route('poin-of-sales.seller_index')
            ->with('pos_checkout_success', $response['message'] ?? 'Order placed');
    }

    private function assertPosAddon(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'seller', 403);
        abort_unless(addon_is_activated('pos_system'), 404);
    }

    private function assertCartOwned(Cart $cart): void
    {
        abort_unless((int) $cart->owner_id === (int) auth()->id(), 403);
    }

    /**
     * @return array{0: ?int, 1: string}
     */
    private function sessionKeys(Request $request): array
    {
        $customerId = Session::get('pos.seller.user_id');
        $customerId = $customerId ? (int) $customerId : null;
        $tempUserId = Session::get('pos.seller.temp_user_id');
        if (!is_string($tempUserId) || $tempUserId === '') {
            $tempUserId = bin2hex(random_bytes(10));
            Session::put('pos.seller.temp_user_id', $tempUserId);
        }

        return [$customerId, $tempUserId];
    }
}