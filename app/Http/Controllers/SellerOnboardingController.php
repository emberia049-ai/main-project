<?php

namespace App\Http\Controllers;

use App\Services\SellerOnboarding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SellerOnboardingController extends Controller
{
    public function create()
    {
        $this->blockNonSeller();
        if (Auth::check() && Auth::user()->user_type === 'seller') {
            return redirect()->route('seller.onboarding.store');
        }

        return Inertia::render('Auth/SellerOnboarding', [
            'pageTitle' => 'Seller registration',
            'routes' => [
                'store' => route('seller.onboarding.register.store'),
                'login' => route('login'),
            ],
        ]);
    }

    public function store(Request $request, SellerOnboarding $onboarding)
    {
        $this->blockNonSeller();
        if (Auth::check()) {
            abort(404);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'seller_type' => 'required|in:'.implode(',', SellerOnboarding::SELLER_TYPES),
        ], [
            'seller_type.in' => 'Choose a valid seller type.',
            'password.confirmed' => 'Password confirmation does not match.',
        ]);

        $user = $onboarding->register($data);
        Auth::login($user);

        return redirect()
            ->route('seller.onboarding.store')
            ->with('success', 'Seller account created. Complete your store setup.');
    }

    private function blockNonSeller(): void
    {
        if (Auth::check() && Auth::user()->user_type !== 'seller') {
            abort(404);
        }
    }
}
