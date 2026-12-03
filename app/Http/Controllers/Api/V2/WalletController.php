<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\WalletCollection;
use App\Models\CombinedOrder;
use App\Models\User;
use App\Models\Wallet;
use App\Models\CustomerWalletDepositRequest;
use App\Services\WalletCheckout;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function balance()
    {
        $user = User::find(auth()->user()->id);
        $latest = Wallet::where('user_id', auth()->user()->id)->where('offline_payment', 0)->latest()->first();
        return response()->json([
            'balance' => single_price($user->balance),
            'last_recharged' => $latest == null ? "Not Available" : $latest->created_at->diffForHumans(),
        ]);
    }

    public function walletRechargeHistory()
    {
        return new WalletCollection(Wallet::where('user_id', auth()->user()->id)->where('offline_payment', 0)->latest()->paginate(10));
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
        $key = (string) $request->header('Idempotency-Key', '');
        abort_unless(preg_match('/^[A-Za-z0-9._:-]{16,120}$/', $key) === 1, 422, 'A valid Idempotency-Key header is required.');
        $data = $request->validate([
            'amount' => ['required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?$/', 'numeric', 'min:1', 'max:999999999999.99'],
            'payment_option' => ['required', 'string', 'max:100'],
            'trx_id' => ['nullable', 'string', 'max:191'],
            'payment_receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);
        $actor = $request->user();
        abort_unless($actor && !$actor->banned, 403);
        $receipt = $request->file('payment_receipt');
        $amount = (string) $data['amount'];
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $amount = $whole.'.'.str_pad($fraction, 2, '0');
        $requestHash = hash('sha256', json_encode([
            'amount' => $amount,
            'payment_option' => $data['payment_option'],
            'trx_id' => $data['trx_id'] ?? null,
            'receipt_sha256' => hash_file('sha256', $receipt->getRealPath()),
        ], JSON_THROW_ON_ERROR));
        $existing = CustomerWalletDepositRequest::query()->where('user_id', $actor->getAuthIdentifier())->where('idempotency_key', $key)->first();
        if ($existing) {
            abort_unless(hash_equals((string) $existing->request_hash, $requestHash), 409, 'Idempotency key was already used for a different deposit request.');
            return response()->json(['result' => true, 'request_id' => $existing->id, 'status' => $existing->status,
                'message' => translate('Offline Recharge has been done. Please wait for response.')])->header('Idempotent-Replay', 'true');
        }
        $extension = strtolower($receipt->getClientOriginalExtension());
        $privateReceipt = 'wallet_deposit_receipts/'.$actor->getAuthIdentifier().'/'.\Illuminate\Support\Str::uuid().'.'.$extension;
        $contents = file_get_contents($receipt->getRealPath());
        abort_unless($contents !== false, 422, 'Receipt file could not be read.');
        abort_unless(\Illuminate\Support\Facades\Storage::disk('support_private')->put($privateReceipt, $contents), 503, 'Receipt could not be stored securely.');
        $created = false;
        try {
            $deposit = \Illuminate\Support\Facades\DB::transaction(function () use ($actor, $data, $key, $privateReceipt, $amount, $requestHash, &$created) {
                $existing = CustomerWalletDepositRequest::query()->where('user_id', $actor->getAuthIdentifier())->where('idempotency_key', $key)->lockForUpdate()->first();
                if ($existing) {
                    abort_unless(hash_equals((string) $existing->request_hash, $requestHash), 409, 'Idempotency key was already used for a different deposit request.');
                    return $existing;
                }
                $created = true;
                return CustomerWalletDepositRequest::create([
                    'user_id' => $actor->getAuthIdentifier(), 'amount' => $amount,
                    'payment_method' => $data['payment_option'], 'payment_reference' => $data['trx_id'] ?? null,
                    'payment_receipt' => $privateReceipt, 'status' => 'pending',
                    'idempotency_key' => $key, 'request_hash' => $requestHash,
                ]);
            });
        } catch (\Illuminate\Database\QueryException $exception) {
            $deposit = CustomerWalletDepositRequest::query()->where('user_id', $actor->getAuthIdentifier())->where('idempotency_key', $key)->first();
            if (!$deposit) {
                \Illuminate\Support\Facades\Storage::disk('support_private')->delete($privateReceipt);
                throw $exception;
            }
            if (!hash_equals((string) $deposit->request_hash, $requestHash)) {
                \Illuminate\Support\Facades\Storage::disk('support_private')->delete($privateReceipt);
                abort(409, 'Idempotency key was already used for a different deposit request.');
            }
        } catch (\Throwable $exception) {
            \Illuminate\Support\Facades\Storage::disk('support_private')->delete($privateReceipt);
            throw $exception;
        }
        if (!$created) \Illuminate\Support\Facades\Storage::disk('support_private')->delete($privateReceipt);
        return response()->json([
            'result' => true,
            'request_id' => $deposit->id,
            'status' => $deposit->status,
            'message' => translate('Offline Recharge has been done. Please wait for response.')
        ], $created ? 201 : 200)->header('Idempotent-Replay', $created ? 'false' : 'true');
    }

}
