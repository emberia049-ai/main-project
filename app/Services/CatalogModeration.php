<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CatalogModeration
{
    public function sellerState(Shop $shop): string
    {
        if ((int) $shop->verification_status === 1) {
            return 'approved';
        }

        return filled($shop->profile_rejection_reason ?? null) ? 'rejected' : 'pending';
    }

    public function productState(Product $product): string
    {
        if ((int) $product->approved === 1) {
            return 'approved';
        }

        return filled($product->catalog_rejection_reason ?? null) ? 'rejected' : 'pending';
    }

    public function sellerReason(Shop $shop): ?string
    {
        return $this->sellerState($shop) === 'rejected' ? (string) $shop->profile_rejection_reason : null;
    }

    public function productReason(Product $product): ?string
    {
        return $this->productState($product) === 'rejected' ? (string) $product->catalog_rejection_reason : null;
    }

    public function approveSeller(Shop $shop, User $admin): void
    {
        abort_unless(
            app(SellerKycWorkflow::class)->hasApprovedRequiredDocuments((int) $shop->user_id),
            422,
            'Both required KYC documents must be approved before seller verification.'
        );

        $shop->verification_status = 1;
        $shop->profile_rejection_reason = null;
        $shop->save();
        Cache::forget('verified_sellers_id');
        $this->record($admin, 'shop', (int) $shop->id, 'approved', null);
    }

    public function rejectSeller(Shop $shop, User $admin, string $reason): void
    {
        $reason = trim($reason);
        abort_unless($reason !== '', 422, 'A rejection reason is required.');
        $shop->verification_status = 0;
        $shop->profile_rejection_reason = $reason;
        $shop->save();
        Cache::forget('verified_sellers_id');
        $this->record($admin, 'shop', (int) $shop->id, 'rejected', $reason);
    }

    public function approveProduct(Product $product, User $admin): void
    {
        abort_unless(
            app(CommissionResolverService::class)->hasValidCommissionForApproval($product),
            422,
            'A product commission rate is required before approval.'
        );
        $product->approved = 1;
        $product->catalog_rejection_reason = null;
        $product->save();
        $this->record($admin, 'product', (int) $product->id, 'approved', null);
    }

    public function rejectProduct(Product $product, User $admin, string $reason): void
    {
        $reason = trim($reason);
        abort_unless($reason !== '', 422, 'A rejection reason is required.');
        $product->approved = 0;
        $product->published = 0;
        $product->catalog_rejection_reason = $reason;
        $product->save();
        $this->record($admin, 'product', (int) $product->id, 'rejected', $reason);
    }

    public function setPublished(Product $product, User $admin, bool $published): void
    {
        abort_unless((int) $product->approved === 1, 422, 'Only an approved product can be published.');
        $product->published = $published ? 1 : 0;
        $product->save();
        $this->record($admin, 'product', (int) $product->id, $published ? 'published' : 'unpublished', null);
    }

    private function record(User $admin, string $subjectType, int $subjectId, string $action, ?string $reason): void
    {
        if (!Schema::hasTable('moderation_actions')) {
            return;
        }

        DB::table('moderation_actions')->insert([
            'actor_user_id' => $admin->id,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'action' => $action,
            'reason' => $reason,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
