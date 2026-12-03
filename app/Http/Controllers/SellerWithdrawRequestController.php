<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SellerWithdrawRequest;
use App\Models\User;
use Auth;

class SellerWithdrawRequestController extends Controller
{
    public function __construct()
    {
        // Staff Permission Check
        $this->middleware(['permission:view_seller_payout_requests'])->only('index', 'message_modal');
        $this->middleware(['permission:pay_to_seller'])->only('payment_modal', 'reject');
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index()
    {
        $seller_withdraw_requests = SellerWithdrawRequest::latest()->paginate(15);
        return view('backend.sellers.seller_withdraw_requests.index', compact('seller_withdraw_requests'));
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function payment_modal(Request $request)
    {
        $user = User::findOrFail($request->id);
        $seller_withdraw_request = SellerWithdrawRequest::query()
            ->whereKey($request->seller_withdraw_request_id)
            ->where('user_id', $user->id)
            ->where('status', '0')
            ->firstOrFail();
        abort_unless($user->shop, 404);
        return view('backend.sellers.seller_withdraw_requests.payment_modal', compact('user', 'seller_withdraw_request'));
    }

    public function reject(Request $request, int $id)
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($id): void {
            $withdrawal = SellerWithdrawRequest::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ((string) $withdrawal->status === '2') {
                return;
            }
            abort_unless((string) $withdrawal->status === '0', 409, translate('Only a pending payout request can be rejected.'));
            $withdrawal->status = '2';
            $withdrawal->viewed = '1';
            $withdrawal->save();
        });

        flash(translate('Payout request rejected'))->success();
        return redirect()->route('withdraw_requests_all');
    }

    public function message_modal(Request $request)
    {
        $seller_withdraw_request = SellerWithdrawRequest::findOrFail($request->id);
        if (Auth::user()->user_type == 'seller') {
            return view('frontend.partials.withdraw_message_modal', compact('seller_withdraw_request'));
        } elseif (Auth::user()->user_type == 'admin' || Auth::user()->user_type == 'staff') {
            return view('backend.sellers.seller_withdraw_requests.withdraw_message_modal', compact('seller_withdraw_request'));
        }
    }
}
