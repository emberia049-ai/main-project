<?php

namespace App\Http\Controllers;

use App\Services\SellerRefundReview;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SellerRefundRequestController extends Controller
{
    public function vendor_index(SellerRefundReview $reviews)
    {
        $refunds = $reviews->claims(request()->user())->latest()->paginate(10);
        return Inertia::render('Seller/Refunds/Index', [
            'pageTitle' => translate('Refund Requests'),
            'refunds' => $refunds->through(static fn ($refund): array => [
                'id' => $refund->id,
                'showUrl' => route('seller.refund_reason_view', $refund->id),
                'orderCode' => 'BHP0000'.optional($refund->order)->id,
                'product' => optional($refund->orderDetail?->product)->getTranslation('name'),
                'customer' => optional($refund->user)->name,
                'amount' => single_price($refund->amount ?? 0),
                'status' => $refund->status,
                'statusLabel' => translate(ucfirst((string) $refund->status)),
                'reason' => $refund->reason,
                'createdAt' => optional($refund->created_at)->format('d M, Y h:i A'),
            ]),
            'pagination' => ['links' => $refunds->linkCollection()->map(static fn ($link): array => ['label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'url' => $link['url'], 'active' => (bool) $link['active']])->values()],
            'labels' => array_map(static fn ($v): string => translate($v), ['order' => 'Order', 'product' => 'Product', 'customer' => 'Customer', 'amount' => 'Amount', 'status' => 'Status', 'reason' => 'Reason', 'date' => 'Date', 'empty' => 'No refund requests found', 'pagination' => 'Refund pages']),
        ]);
    }

    public function reason_view($id, SellerRefundReview $reviews)
    {
        $refund = $reviews->owned(request()->user(), $id);
        return Inertia::render('Seller/Refunds/Show', [
            'pageTitle' => translate('Refund Request'),
            'refund' => [
                'id' => $refund->id, 'orderCode' => 'BHP0000'.optional($refund->order)->id,
                'product' => optional($refund->orderDetail?->product)->getTranslation('name'),
                'customer' => optional($refund->user)->name, 'amount' => single_price($refund->amount ?? 0),
                'status' => $refund->status, 'reason' => $refund->reason, 'rejectReason' => $refund->reject_reason,
                'claimState' => match ((int) $refund->refund_status) {
                    1 => translate('Approved'),
                    2 => translate('Rejected'),
                    default => translate('Pending review'),
                },
                'sellerReview' => match ((int) $refund->seller_approval) {
                    1 => translate('Seller review recorded. This does not fund or pay the refund.'),
                    2 => translate('Seller declined. The case stays open for review.'),
                    default => translate('Awaiting seller review. Approval does not fund or pay the refund.'),
                },
                'createdAt' => optional($refund->created_at)->format('d M, Y h:i A'),
            ],
            'routes' => ['index' => route('seller.vendor_refund_request'), 'approve' => route('seller.request_approval_vendor'), 'reject' => route('seller.reject_refund_request')],
            'labels' => array_map(static fn ($v): string => translate($v), ['back' => 'Back', 'order' => 'Order', 'product' => 'Product', 'customer' => 'Customer', 'amount' => 'Amount', 'status' => 'Status', 'claimState' => 'Claim state', 'reason' => 'Reason', 'rejectReason' => 'Reject Reason', 'date' => 'Date', 'approve' => 'Approve', 'reject' => 'Reject', 'rejectReasonPlaceholder' => 'Type reject reason']),
        ]);
    }

    public function reject_reason_view($id, SellerRefundReview $reviews)
    {
        return $this->reason_view($id, $reviews);
    }

    public function request_approval_vendor(Request $request, SellerRefundReview $reviews)
    {
        $reviews->decide($request->user(), $request->refund_id, 'approve');
        return redirect()->route('seller.vendor_refund_request')->with('success', 'Your review response was recorded. Final approval and payment are separate steps.');
    }

    public function reject_refund_request(Request $request, SellerRefundReview $reviews)
    {
        $reviews->decide($request->user(), $request->refund_id, 'reject', $request->reject_reason);
        return redirect()->route('seller.vendor_refund_request')->with('success', 'Your review response was recorded. The buyer case remains open for review.');
    }
}
