<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\SellerKycWorkflow;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SellerKycController extends Controller
{
    public function index(SellerKycWorkflow $workflow)
    {
        $seller = $this->seller();

        $shop = $seller->shop;

        return Inertia::render('Seller/Kyc/Index', [
            'pageTitle' => 'Seller KYC',
            'sellerContext' => [
                'name' => $shop?->name ?: $seller->name,
                'email' => $seller->email,
                'logoUrl' => asset('assets/img/placeholder.jpg'),
                'type' => $seller->seller_type,
                'verified' => $shop ? (int) $shop->verification_status === 1 : false,
                'businessDirectoryEnabled' => false,
            ],
            'view' => $workflow->presentForSeller($seller->id),
            'notice' => session('success'),
            'routes' => [
                'dashboard' => route('seller.dashboard'),
                'logout' => route('logout'),
                'shop' => $shop ? route('seller.shop.index') : route('seller.onboarding.store'),
                'orders' => route('seller.orders.index'),
                'store' => route('seller.kyc.documents.store'),
                'status' => route('seller.kyc.status'),
            ],
            'labels' => [
                'dashboard' => 'Dashboard',
                'orders' => 'Orders',
                'kycDocuments' => 'KYC documents',
                'payouts' => 'Payouts',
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

    public function store(Request $request, SellerKycWorkflow $workflow)
    {
        $seller = $this->seller();
        $data = $request->validate([
            'document_type' => ['required', 'in:'.implode(',', array_keys(SellerKycWorkflow::DOCUMENT_TYPES))],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        try {
            $workflow->upload($seller->id, $data['document_type'], $data['document']);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()->route('seller.kyc.index')->with('success', 'KYC document uploaded.');
    }

    public function status(SellerKycWorkflow $workflow)
    {
        $seller = $this->seller();

        return response()->json($workflow->statusPayload($seller->id));
    }

    private function seller()
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'seller' && !(bool) $user->banned, 404);

        return $user;
    }
}