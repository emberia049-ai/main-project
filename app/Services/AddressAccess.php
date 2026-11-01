<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use App\Models\Cart;
use Illuminate\Support\Facades\DB;

class AddressAccess
{
    public function user(?User $user): User
    {
        abort_unless($user && $user->getAuthIdentifier() !== null && !$user->banned, 403);

        return $user;
    }

    public function owned(?User $user, $id, bool $lock = false): Address
    {
        $user = $this->user($user);
        abort_unless(
            (is_int($id) || is_string($id))
                && filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false,
            404
        );

        $query = Address::where('user_id', $user->getAuthIdentifier());
        if ($lock) { $query->lockForUpdate(); }

        return $query->findOrFail($id);
    }

    public function deleteOwned(?User $user, $id, bool $protectDefault = false): bool
    {
        $this->owned($user, $id);

        return DB::transaction(function () use ($user, $id, $protectDefault) {
            User::whereKey($user->getAuthIdentifier())->lockForUpdate()->firstOrFail();
            $address = $this->owned($user, $id, true);
            if ($protectDefault && $address->set_default) { return false; }
            Cart::where('user_id', $user->getAuthIdentifier())->where('address_id', $address->id)->update(['address_id' => null]);

            return (bool) $address->delete();
        });
    }

    public function makeDefault(?User $user, $id): Address
    {
        // Validate ownership before clearing any existing default.
        $this->owned($user, $id);

        return DB::transaction(function () use ($user, $id) {
            // A stable per-owner row serializes default changes on InnoDB.
            User::whereKey($user->getAuthIdentifier())->lockForUpdate()->firstOrFail();
            $address = $this->owned($user, $id);
            Address::where('user_id', $user->getAuthIdentifier())->update(['set_default' => 0]);
            // Reload after the bulk reset, including when this was already default.
            $address = $this->owned($user, $address->id);
            $address->set_default = 1;
            $address->save();

            return $address;
        });
    }
}
