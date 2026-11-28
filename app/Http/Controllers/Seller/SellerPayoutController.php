<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\SellerPayoutLedger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SellerPayoutController extends Controller
{
    public function index(SellerPayoutLedger $ledger)
    {
        $seller = $this->seller();

        return Inertia::render('Seller/Payouts/Index', [
            'pageTitle' => 'Seller payouts',
            'sellerContext' => [
                'name' => $seller->name,
                'email' => $seller->email,
                'logoUrl' => asset('assets/img/placeholder.jpg'),
                'type' => $seller->seller_type,
                'verified' => false,
                'businessDirectoryEnabled' => false,
            ],
            'view' => $ledger->present($seller->id),
            'notice' => session('success'),
            'routes' => [
                'dashboard' => route('seller.dashboard'),
                'logout' => route('logout'),
                'shop' => route('seller.shop.index'),
            ],
            'payoutRoutes' => [
                'ledger' => route('seller.payouts.ledger'),
                'pending' => route('seller.payouts.pending'),
                'store' => route('seller.payouts.store'),
            ],
            'labels' => [
                'dashboard' => 'Dashboard',
                'orders' => 'Orders',
                'shopSettings' => 'Shop Settings',
                'menuSearch' => 'Search in menu',
                'sellerNavigation' => 'Seller navigation',
                'skipToContent' => 'Skip to main content',
                'logout' => 'Log out',
                'marketplace' => 'Marketplace',
                'products' => 'Products',
                'imports' => 'My Imports',
                'businessDirectory' => 'Business Directory',
            ],
        ]);
    }

    public function store(Request $request, SellerPayoutLedger $ledger)
    {
        $seller = $this->seller();
        $amount = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01'],
        ])['amount'] ?? null;
        try {
            $ledger->request($seller->id, $amount !== null ? (string) $amount : null);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()->route('seller.payouts.pending')->with('success', 'Payout request created.');
    }

    private function seller()
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'seller' && !(bool) $user->banned, 404);

        return $user;
    }
}
