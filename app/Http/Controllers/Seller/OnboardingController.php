<?php

namespace App\Http\Controllers\Seller;

use App\Services\SellerOnboarding;
use Auth;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OnboardingController extends Controller
{
    public function show(SellerOnboarding $onboarding)
    {
        $user = Auth::user();
        $user->unsetRelation('shop');
        $shop = $user->shop;

        return Inertia::render('Seller/Onboarding/Store', [
            'pageTitle' => 'Store setup',
            'notice' => session('success'),
            'sellerContext' => $this->sellerContext($shop, $onboarding),
            'routes' => $this->routes($shop),
            'labels' => $this->labels(),
            'shop' => [
                'id' => $shop?->id,
                'name' => $shop?->name,
                'address' => $shop?->address,
                'phone' => $shop?->phone,
                'slug' => $shop?->slug,
            ],
            'status' => $onboarding->status($shop),
        ]);
    }

    public function update(Request $request, SellerOnboarding $onboarding)
    {
        if ($request->hasAny(SellerOnboarding::FORBIDDEN_FIELDS)) {
            abort(403);
        }

        $seller = Auth::user();
        $seller->unsetRelation('shop');
        if ($request->filled('shop_id') && (!$seller->shop || (int) $request->shop_id !== (int) $seller->shop->id)) {
            abort(404);
        }

        $data = $request->validate([
            'name' => 'required|string|max:200',
            'address' => 'required|string|max:500',
            'phone' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
        ], [
            'slug.regex' => 'Store URL may contain only lowercase letters, numbers, and hyphens.',
        ]);

        $onboarding->saveStore($seller, $data);

        return redirect()
            ->route('seller.onboarding.store')
            ->with('success', 'Store profile saved.');
    }

    private function sellerContext($shop, SellerOnboarding $onboarding): array
    {
        $user = Auth::user();
        $status = $onboarding->status($shop);

        return [
            'name' => $shop?->name ?: $user->name,
            'email' => $user->email,
            'logoUrl' => static_asset('assets/img/placeholder.jpg'),
            'type' => $user->seller_type,
            'verified' => (int) ($shop?->verification_status ?? 0) === 1,
            'profileState' => $status['moderationState'],
            'profileRejectionReason' => $status['rejectionReason'],
            'businessDirectoryEnabled' => false,
        ];
    }

    private function routes($shop): array
    {
        return [
            'dashboard' => route('seller.dashboard'),
            'shop' => route('seller.onboarding.store'),
            'update' => route('seller.onboarding.store.update'),
            'logout' => route('logout'),
            'adminCommission' => route('business_settings.vendor_commission'),
            'visit' => $shop?->slug ? route('shop.visit', $shop->slug) : null,
        ];
    }

    private function labels(): array
    {
        return [
            'dashboard' => 'Dashboard',
            'shopSettings' => 'Store setup',
            'menuSearch' => 'Search in menu',
            'sellerNavigation' => 'Seller navigation',
            'skipToContent' => 'Skip to main content',
            'logout' => 'Log out',
            'orders' => 'Orders',
        ];
    }
}
