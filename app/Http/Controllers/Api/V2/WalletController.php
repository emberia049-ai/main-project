<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\WalletCollection;
use App\Models\CombinedOrder;
use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletCheckout;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function balance()
    {
        $user = User::find(auth()->user()->id);
        $latest = Wallet::where('user_id', auth()->user()->id)->latest()->first();
        return response()->json([
            'balance' => single_price($user->balance),
            'last_recharged' => $latest == null ? "Not Available" : $latest->created_at->diffForHumans(),
        ]);
    }

    public function walletRechargeHistory()
    {
        return new WalletCollection(Wallet::where('user_id', auth()->user()->id)->latest()->paginate(10));
    }

    public function processPayment(Request $request, WalletCheckout $checkout)
    {
        $actor = $request->user();
        abort_unless($actor && !$actor->banned, 403);
        if ($request->filled('user_id')) {
            abort_unless(filter_var($request->input('user_id'), FILTER_VALIDATE_INT) !== false
                && (int) $request->input('user_id') === (int) $actor->getAuthIdentifier(), 403, 'Wallet subject mismatch.');
        }
        $request->merge(['payment_type' => 'wallet']);
        $result = $checkout->pay($actor, (string) $request->header('Idempotency-Key'),
            $request->filled('amount') ? (string) $request->input('amount') : null,
            function () use ($request) {
                $response = (new OrderController())->store($request, true);
                return (array) $response->getData(true);
            },
            function (CombinedOrder $combinedOrder) {
                foreach ($combinedOrder->orders as $order) {
                    calculateCommissionAffilationClubPoint($order);
                }
            });
        return response()->json($result['response'])->header('Idempotent-Replay', $result['replayed'] ? 'true' : 'false');
    }

    public function offline_recharge(Request $request)
    {
        $wallet = new Wallet;
        $wallet->user_id = auth()->user()->id;
        $wallet->amount = $request->amount;
        $wallet->payment_method = $request->payment_option;
        $wallet->payment_details = $request->trx_id;
        $wallet->approval = 0;
        $wallet->offline_payment = 1;
        $wallet->reciept = $request->photo;
        $wallet->save();
        return response()->json([
            'result' => true,
            'message' => translate('Offline Recharge has been done. Please wait for response.')
        ]);
    }

}
