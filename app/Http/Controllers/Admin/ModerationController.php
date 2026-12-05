<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Shop;
use App\Services\AdminInertiaChrome;
use App\Services\CatalogModeration;
use App\Services\CommissionResolverService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ModerationController extends Controller
{
    public function sellers(CatalogModeration $moderation)
    {
        $shops = Shop::query()->with('user')->latest('id')->paginate(20);

        return Inertia::render('Admin/Sellers/Moderation', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => translate('Seller approvals'),
            'sellers' => $shops->through(fn (Shop $shop): array => [
                'id' => $shop->id,
                'name' => $shop->name,
                'owner' => optional($shop->user)->name,
                'email' => optional($shop->user)->email,
                'state' => $moderation->sellerState($shop),
                'rejectionReason' => $moderation->sellerReason($shop),
                'decideUrl' => route('admin.moderation.sellers.decide', $shop),
            ]),
            'labels' => $this->labels(),
        ]));
    }

    public function decideSeller(Request $request, Shop $shop, CatalogModeration $moderation)
    {
        try {
            $this->decide($request, function (string $action, ?string $reason) use ($request, $shop, $moderation) {
                if ($action === 'approve') {
                    $moderation->approveSeller($shop, $request->user());
                    return;
                }
                $moderation->rejectSeller($shop, $request->user(), (string) $reason);
            });
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() !== 422) {
                throw $exception;
            }

            return back()->withErrors(['decision' => $exception->getMessage()]);
        }

        return back();
    }

    public function products(CatalogModeration $moderation, CommissionResolverService $commissions)
    {
        $productWise = $commissions->isProductWiseMode();
        $map = function (Product $product) use ($moderation, $commissions, $productWise): array {
            return [
                'id' => $product->id,
                'name' => $product->getTranslation('name'),
                'state' => $moderation->productState($product),
                'published' => (int) $product->published === 1,
                'rejectionReason' => $moderation->productReason($product),
                'canApprove' => $commissions->hasValidCommissionForApproval($product),
                'commissionRequired' => $productWise && !$commissions->hasValidCommissionForApproval($product),
                'decideUrl' => route('admin.moderation.products.decide', $product),
                'visibilityUrl' => route('admin.moderation.products.visibility', $product),
            ];
        };

        return Inertia::render('Admin/Products/Moderation', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => translate('Product moderation'),
            'commissionMode' => $productWise ? 'product_wise' : 'category_seller',
            'pending' => Product::query()->where('approved', 0)->latest('id')->limit(20)->get()->map($map)->values(),
            'approved' => Product::query()->where('approved', 1)->latest('id')->limit(20)->get()->map($map)->values(),
            'labels' => $this->labels(),
        ]));
    }

    public function decideProduct(Request $request, Product $product, CatalogModeration $moderation)
    {
        $this->decide($request, function (string $action, ?string $reason) use ($request, $product, $moderation) {
            if ($action === 'approve') {
                $moderation->approveProduct($product, $request->user());
                return;
            }
            $moderation->rejectProduct($product, $request->user(), (string) $reason);
        });

        return back();
    }

    public function visibility(Request $request, Product $product, CatalogModeration $moderation)
    {
        $request->validate(['published' => 'required|boolean']);
        $moderation->setPublished($product, $request->user(), $request->boolean('published'));

        return back();
    }

    private function decide(Request $request, callable $apply): void
    {
        $data = $request->validate([
            'action' => 'required|in:approve,reject',
            'reason' => 'required_if:action,reject|nullable|string|max:2000',
        ]);
        $apply($data['action'], $data['reason'] ?? null);
    }

    private function labels(): array
    {
        return [
            'pending' => translate('Pending'),
            'approved' => translate('Approved'),
            'rejected' => translate('Rejected'),
            'approve' => translate('Approve'),
            'reject' => translate('Reject'),
            'reason' => translate('Rejection reason'),
            'reasonRequired' => translate('A rejection reason is required.'),
            'publish' => translate('Publish'),
            'unpublish' => translate('Unpublish'),
            'commissionRequired' => translate('A product commission rate is required before approval.'),
            'empty' => translate('Nothing is waiting for review.'),
            'sellers' => translate('Seller approvals'),
            'products' => translate('Product moderation'),
        ];
    }
}
