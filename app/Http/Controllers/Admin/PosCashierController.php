<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\PosCashierPresenter;
use App\Utility\PosUtility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

class PosCashierController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:pos_manager']);
    }

    public function index(Request $request, PosCashierPresenter $presenter)
    {
        $this->assertPosAddon();

        [$customerId, $tempUserId] = $this->sessionKeys($request);

        return Inertia::render('Admin/Pos/Cashier', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'POS cashier',
            'checkoutNotice' => session('pos_checkout_success'),
            'filters' => ['search' => trim((string) $request->input('search', ''))],
            'routes' => [
                'index' => route('poin-of-sales.index'),
                'configuration' => route('poin-of-sales.activation'),
                'add' => route('admin.pos.cashier.add'),
                'scan' => route('admin.pos.cashier.scan'),
                'update' => route('admin.pos.cashier.update'),
                'remove' => route('admin.pos.cashier.remove'),
                'discount' => route('admin.pos.cashier.discount'),
                'checkout' => route('admin.pos.cashier.checkout'),
                'customer' => route('admin.pos.cashier.customer'),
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
        $cart = \App\Models\Cart::findOrFail((int) $request->input('cart_id'));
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
        $cart = \App\Models\Cart::findOrFail((int) $request->input('cart_id'));
        PosUtility::updateCartItemQuantity($cart, ['quantity' => (int) $request->input('quantity')]);

        return back();
    }

    public function remove(Request $request)
    {
        $this->assertPosAddon();
        \App\Models\Cart::where('id', (int) $request->input('cart_id'))->delete();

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
            Session::put('pos.user_id', $newCustomerId);
        } else {
            Session::forget('pos.user_id');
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

        Session::forget('pos.user_id');
        Session::put('pos.temp_user_id', bin2hex(random_bytes(10)));

        return redirect()
            ->route('poin-of-sales.index')
            ->with('pos_checkout_success', $response['message'] ?? 'Order placed');
    }

    private function assertPosAddon(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'admin', 403);
        abort_unless(addon_is_activated('pos_system'), 404);
    }

    /**
     * @return array{0: ?int, 1: string}
     */
    private function sessionKeys(Request $request): array
    {
        $customerId = Session::get('pos.user_id');
        $customerId = $customerId ? (int) $customerId : null;
        $tempUserId = Session::get('pos.temp_user_id');
        if (!is_string($tempUserId) || $tempUserId === '') {
            $tempUserId = bin2hex(random_bytes(10));
            Session::put('pos.temp_user_id', $tempUserId);
        }

        return [$customerId, $tempUserId];
    }
}