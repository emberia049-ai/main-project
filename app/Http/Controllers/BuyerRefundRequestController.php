<?php

namespace App\Http\Controllers;

use App\Models\RefundEntitlement;
use App\Services\RefundIntake;
use App\Services\RefundAllowance;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class BuyerRefundRequestController extends Controller
{
    public function refund_request_send_page($id, RefundIntake $intake)
    {
        $line = $intake->ownedLine(request()->user(), $id);

        return Inertia::render('Customer/Refunds/Create', [
            'pageTitle' => translate('Request a refund review'),
            'line' => [
                'id' => $line->id,
                'quantity' => (int) $line->quantity,
                'orderCode' => $line->order->code ?? null,
                'productName' => $line->product->name ?? translate('Order item'),
            ],
            'routes' => [
                'store' => route('refund_request_send', $line->id),
                'index' => route('customer_refund_request'),
            ],
            'labels' => [
                'issueType' => translate('Issue type'),
                'quantity' => translate('Quantity'),
                'reason' => translate('Reason for your request'),
                'reasonHelp' => translate('Describe the issue with this order item.'),
                'submit' => translate('Submit for review'),
                'myRequests' => translate('My requests'),
                'order' => translate('Order'),
                'note' => translate('Submitting a request starts a review. Approval, funding and payment are separate steps.'),
                'reasonCodes' => [
                    'defective' => translate('Defective'),
                    'damaged' => translate('Damaged'),
                    'wrong_item' => translate('Wrong item'),
                    'incomplete' => translate('Missing parts'),
                    'not_as_described' => translate('Not as described'),
                    'non_delivery' => translate('Not delivered'),
                    'warranty' => translate('Warranty issue'),
                    'change_of_mind' => translate('Change of mind'),
                    'other' => translate('Other'),
                ],
            ],
        ]);
    }

    public function request_store(Request $request, $id, RefundIntake $intake, ?RefundAllowance $allowance = null)
    {
        $result = $intake->submit($request->user(), $id, $request->reason, $request->quantity, $request->input('reason_code', 'other'));
        $allowance ??= app(RefundAllowance::class);
        $claim = $result['claim'];
        if ($result['created']
            && Schema::hasTable('refund_entitlements')
            && RefundEntitlement::query()->where('order_detail_id', $claim->order_detail_id)->exists()) {
            $allowance->reserveClaim($claim);
        }

        return redirect()->route('customer_refund_request')->with('success', $result['created'] ? 'Refund review request submitted.' : 'A request already exists for this order line.');
    }

    public function customer_index(RefundIntake $intake)
    {
        $refunds = $intake->claims(request()->user())->latest()->paginate(10);

        $allowance = app(RefundAllowance::class);
        $progressLabels = [
            'review_required' => translate('Awaiting monetary eligibility review'),
            'reserved' => translate('Review allowance held'),
            'funding_pending' => translate('Approved; awaiting seller funds'),
            'funded' => translate('Seller funding verified'),
            'submitted' => translate('Refund sent; awaiting confirmation'),
            'outcome_unknown' => translate('Payment outcome under investigation'),
            'confirmed' => translate('Refund confirmed'),
            'released' => translate('Allowance released'),
        ];

        $items = collect($refunds->items())->map(function ($refund) use ($allowance, $progressLabels) {
            $progress = $allowance->summary($refund);
            return [
                'id' => $refund->id,
                'orderCode' => $refund->order->code ?? translate('Order unavailable'),
                'reason' => $refund->reason,
                'status' => (int) $refund->refund_status,
                'claimState' => $this->claimStateLabel((int) $refund->refund_status),
                'rejectReasonUrl' => (int) $refund->refund_status === 2 ? route('reject_reason_show', $refund->id) : null,
                'progressState' => $progress['state'] ?? null,
                'progressLabel' => $progressLabels[$progress['state'] ?? ''] ?? translate('Under investigation'),
            ];
        })->values()->all();

        return Inertia::render('Customer/Refunds/Index', [
            'pageTitle' => translate('My refund requests'),
            'refunds' => $items,
            'pagination' => [
                'links' => $this->links($refunds),
            ],
            'routes' => [
                'create' => url('refund-request'),
            ],
            'labels' => [
                'request' => translate('Request'),
                'order' => translate('Order'),
                'reason' => translate('Reason'),
                'reviewStatus' => translate('Review status'),
                'progress' => translate('Refund progress'),
                'viewRejection' => translate('View rejection reason'),
                'approvedLegacy' => translate('Approved in existing records'),
                'underReview' => translate('Under review'),
                'claimState' => translate('Claim state'),
                'empty' => translate('You have no refund requests.'),
                'pagination' => translate('Pagination'),
                'note' => translate('Requests are reviewed before any refund can be approved, funded or paid.'),
            ],
        ]);
    }

    public function reject_reason_view($id, RefundIntake $intake)
    {
        $refund = $intake->ownedClaim(request()->user(), $id);

        return Inertia::render('Customer/Refunds/Reason', [
            'pageTitle' => translate('Refund request #') . $refund->id,
            'refund' => [
                'id' => $refund->id,
                'rejectReason' => $refund->reject_reason ?: translate('No rejection reason has been recorded.'),
            ],
            'routes' => [
                'index' => route('customer_refund_request'),
            ],
            'labels' => [
                'back' => translate('Back to my requests'),
            ],
        ]);
    }

    private function claimStateLabel(int $status): string
    {
        return match ($status) {
            1 => translate('Approved'),
            2 => translate('Rejected'),
            default => translate('Pending review'),
        };
    }

    private function links($paginator): array
    {
        if (! $paginator->hasPages()) {
            return [];
        }

        $links = [];
        foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url) {
            $links[] = ['label' => (string) $page, 'url' => $url, 'active' => $page === $paginator->currentPage()];
        }

        return $links;
    }
}
