<?php

namespace App\Http\Controllers\Api\V2\Seller;

use App\Http\Resources\V2\RefundRequestCollection;
use Illuminate\Http\Request;

use App\Models\RefundRequest;
use App\Services\SellerRefundReview;


class RefundController extends Controller
{
    public function index(){
        $refunds = app(SellerRefundReview::class)->claims(request()->user())->latest()->paginate(10);
        return new RefundRequestCollection($refunds);
    }
    
    public function request_approval_vendor(Request $request)
    {
        app(SellerRefundReview::class)->decide($request->user(), $request->refund_id, 'approve');
        return $this->success(translate('Refund Status has been change successfully'));
    }

    public function reject_refund_request(Request $request){
        app(SellerRefundReview::class)->decide($request->user(), $request->refund_id, 'reject', $request->reject_reason);
        return $this->success(translate('Refund Status has been change successfully'));
    }

}
