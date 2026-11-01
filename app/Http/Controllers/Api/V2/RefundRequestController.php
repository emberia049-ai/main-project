<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\RefundRequestCollection;
use Illuminate\Http\Request;
use App\Services\RefundIntake;

class RefundRequestController extends Controller
{

    public function get_list()
    {
        $refunds = app(RefundIntake::class)->claims(request()->user())->latest()->paginate(10);

        return new RefundRequestCollection($refunds);
    }

    public function send(Request $request)
    {
        $result = app(RefundIntake::class)->submit($request->user(), $request->id, $request->reason, $request->quantity, $request->reason_code ?? 'other');

        return response()->json([
            'success' => true,
            'message' => translate($result['created'] ? 'Request Sent' : 'A request already exists for this order line.'),
            'refund_request_id' => $result['claim']->id,
            'created' => $result['created'],
            'requested_quantity' => (int) $result['claim']->requested_quantity,
            'reason_code' => $result['claim']->reason_code,
            'allowance' => app(\App\Services\RefundAllowance::class)->summary($result['claim']),
        ]);


    }
}
