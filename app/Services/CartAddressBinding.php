<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Cart;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartAddressBinding
{
    public function __construct(private AddressAccess $addresses)
    {
    }

    public function optionalUser(Request $request): ?User
    {
        $user = $request->user();
        if (!$user && $request->bearerToken()) {
            $user = auth('sanctum')->user();
            abort_unless($user, 401);
            auth()->shouldUse('sanctum');
            $request->setUserResolver(fn () => $user);
        }
        if ($user) {
            $user = $this->addresses->user($user);
            if ($request->filled('user_id')) {
                abort_unless(is_scalar($request->user_id) && (string) $request->user_id === (string) $user->getAuthIdentifier(), 403);
            }
        } else {
            abort_if($request->filled('user_id'), 403);
        }

        return $user;
    }

    public function bind(User $user, $addressId, bool $activeOnly = true): Address
    {
        $this->addresses->owned($user, $addressId);

        return DB::transaction(function () use ($user, $addressId, $activeOnly) {
            User::whereKey($user->getAuthIdentifier())->lockForUpdate()->firstOrFail();
            $address = $this->addresses->owned($user, $addressId, true);
            $query = Cart::where('user_id', $user->getAuthIdentifier());
            if ($activeOnly) { $query->active(); }
            $query->update(['address_id' => $address->id]);

            return $address;
        });
    }

    public function inCart(User $user): ?Address
    {
        $user = $this->addresses->user($user);
        $cart = Cart::where('user_id', $user->getAuthIdentifier())->active()->orderBy('id')->first();
        if (!$cart || !$cart->address_id) { return null; }

        return $this->addresses->owned($user, $cart->address_id);
    }

    public function withShippingCarts(Request $request, callable $operation)
    {
        $user = $this->optionalUser($request);
        $guestId = null;
        if (!$user) {
            abort_unless(get_setting('guest_checkout_activation') == 1, 403);
            $guestId = $request->hasSession() ? $request->session()->get('temp_user_id') : null;
            abort_unless(is_string($guestId) && $guestId !== '', 403);
            if ($request->filled('temp_user_id')) {
                abort_unless(is_string($request->temp_user_id) && hash_equals($guestId, $request->temp_user_id), 403);
            }
        }

        return DB::transaction(function () use ($user, $guestId, $operation) {
            if ($user) { User::whereKey($user->getAuthIdentifier())->lockForUpdate()->firstOrFail(); }
            $query = $user ? Cart::where('user_id', $user->getAuthIdentifier()) : Cart::whereNull('user_id')->where('temp_user_id', $guestId);
            $carts = $query->active()->orderBy('id')->lockForUpdate()->get();
            abort_if($carts->isEmpty(), 404);
            // Validate every saved reference before any shipping mutation.
            foreach ($carts as $cart) {
                if ($cart->address_id) {
                    abort_unless($user, 403);
                    $this->addresses->owned($user, $cart->address_id, true);
                }
            }

            return $operation($carts, $user);
        });
    }
}
