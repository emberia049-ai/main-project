<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnlinePaymentController extends Controller
{
    public  function init(Request $request)
    {
        $directory = __NAMESPACE__ . '\\' . str_replace(' ', '', ucwords(str_replace('_payment', ' ', $request->payment_option))) . "Controller";
        
        return (new $directory)->pay($request);
    }
    public function paymentSuccess(Request $request): JsonResponse
    {
        // A browser redirect and its query string are not provider-authenticated
        // payment evidence. Legacy providers must confirm through their verified
        // adapter/callback before this endpoint can be used for a success page.
        return new JsonResponse([
            'result' => false,
            'message' => 'Payment confirmation is not available through this redirect.',
        ], 409);
    }

    public  function paymentFailed()
    {
        return $this->failed(session('errors'));
    }

    function paymentDone(){
        return $this->success("Payment Done");
    }
}
