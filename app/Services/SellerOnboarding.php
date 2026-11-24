<?php

namespace App\Services;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SellerOnboarding
{
    public const SELLER_TYPES = ['brand_partner', 'seller_partner', 'store_partner'];

    public const FORBIDDEN_FIELDS = [
        'verification_status',
        'profile_rejection_reason',
        'approved',
        'commission_percentage',
        'commission_type',
    ];

    public function register(array $data): User
    {
        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        $user->user_type = 'seller';
        $user->seller_type = $data['seller_type'];
        $user->email_verified_at = now();
        $user->banned = 0;
        $user->save();

        return $user;
    }

    public function saveStore(User $seller, array $data): Shop
    {
        $shop = Shop::query()->where('user_id', $seller->id)->first() ?: new Shop();
        $shop->user_id = $seller->id;
        $shop->name = $data['name'];
        $shop->address = $data['address'];
        $shop->phone = $data['phone'];
        $shop->slug = $this->resolveSlug($data, $shop->exists ? (int) $shop->id : null);
        if (!$shop->exists) {
            $shop->verification_status = 0;
            $shop->profile_rejection_reason = null;
        }
        $shop->save();
        $seller->unsetRelation('shop');

        return $shop->fresh();
    }

    public function resolveSlug(array $data, ?int $ignoreId = null): string
    {
        if (filled($data['slug'] ?? null)) {
            $slug = (string) $data['slug'];
            if ($this->slugTaken($slug, $ignoreId)) {
                throw ValidationException::withMessages([
                    'slug' => 'That store URL is already in use.',
                ]);
            }

            return $slug;
        }

        return $this->uniqueSlug((string) $data['name'], $ignoreId);
    }

    public function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            throw ValidationException::withMessages([
                'name' => 'Store name must contain letters or numbers so a store URL can be created.',
            ]);
        }

        $slug = $base;
        $suffix = 2;
        while ($this->slugTaken($slug, $ignoreId)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public function missing(?Shop $shop): array
    {
        if (!$shop) {
            return ['Store name', 'Address', 'Phone', 'Store URL'];
        }

        $missing = [];
        if (!filled($shop->name)) {
            $missing[] = 'Store name';
        }
        if (!filled($shop->address)) {
            $missing[] = 'Address';
        }
        if (!filled($shop->phone)) {
            $missing[] = 'Phone';
        }
        if (!filled($shop->slug)) {
            $missing[] = 'Store URL';
        }

        return $missing;
    }

    public function status(?Shop $shop): array
    {
        $missing = $this->missing($shop);
        $moderation = app(CatalogModeration::class);
        $state = $shop ? $moderation->sellerState($shop) : 'pending';
        $labels = ['approved' => 'Approved', 'rejected' => 'Rejected', 'pending' => 'Pending'];
        $type = $shop?->commission_type ?: 'percentage';
        $rate = (float) ($shop?->commission_percentage ?? 0);
        $formattedRate = rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.');

        return [
            'complete' => $missing === [],
            'missing' => $missing,
            'heading' => $shop?->name ? 'Your store profile' : 'Complete your store setup',
            'completionLabel' => $missing === [] ? 'Profile complete' : 'Profile incomplete',
            'moderationState' => $state,
            'moderationLabel' => $labels[$state] ?? 'Pending',
            'rejectionReason' => $shop ? $moderation->sellerReason($shop) : null,
            'storeUrl' => $shop?->slug ? route('shop.visit', $shop->slug) : null,
            'slug' => $shop?->slug,
            'commission' => [
                'mode' => app(CommissionResolverService::class)->isProductWiseMode() ? 'Product-Wise' : 'Category/Seller Additive',
                'type' => $type,
                'rate' => $formattedRate,
                'display' => $type === 'flat' ? 'Flat '.$formattedRate : $formattedRate.'%',
                'readOnlyLabel' => 'This commission view is read-only.',
                'editable' => false,
            ],
        ];
    }

    private function slugTaken(string $slug, ?int $ignoreId): bool
    {
        return Shop::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }
}
