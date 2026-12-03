<?php

namespace App\Http\Controllers\Api\V2;

use Illuminate\Http\Request;


class OfflinePaymentController extends Controller
{
    public function submit(Request $request)
    {
        return response()->json([
            'result' => false,
            'message' => translate('Manual transfer is unavailable until an approved payment method is configured.'),
        ], 503);
    }
}
