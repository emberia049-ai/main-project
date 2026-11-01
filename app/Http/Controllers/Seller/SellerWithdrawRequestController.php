<?php

namespace App\Http\Controllers\Seller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use App\Notifications\PayoutNotification;
use App\Models\SellerWithdrawRequest;
use App\Models\User;
use App\Utility\EmailUtility;
use Auth;
use Inertia\Inertia;

class SellerWithdrawRequestController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $seller_withdraw_requests = SellerWithdrawRequest::where('user_id', Auth::user()->id)->latest()->paginate(9);
        $balance = Auth::user()->balance ?? 0;
        return Inertia::render('Seller/WithdrawRequests/Index', [
            'pageTitle' => translate('Withdraw Requests'),
            'balance' => single_price($balance),
            'requests' => $seller_withdraw_requests->through(static fn ($request): array => [
                'id' => $request->id, 'amount' => single_price($request->amount), 'message' => $request->message,
                'status' => $request->status == '1' ? 'approved' : ($request->status == '2' ? 'rejected' : 'pending'),
                'createdAt' => optional($request->created_at)->format('d M, Y h:i A'),
                'reciept' => $request->reciept ? uploaded_asset($request->reciept) : null,
            ]),
            'pagination' => ['links' => $seller_withdraw_requests->linkCollection()->map(static fn ($link): array => ['label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'url' => $link['url'], 'active' => (bool) $link['active']])->values()],
            'routes' => ['store' => route('seller.money_withdraw_requests.store')],
            'labels' => array_map(static fn ($v): string => translate($v), ['availableBalance' => 'Available Balance', 'requestWithdraw' => 'Request Withdraw', 'amount' => 'Amount', 'message' => 'Message', 'sendRequest' => 'Send Request', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'date' => 'Date', 'empty' => 'No withdraw requests found', 'pagination' => 'Withdraw request pages']),
        ]);
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $seller = auth()->user();
        $seller_withdraw_request = new SellerWithdrawRequest;
        $seller_withdraw_request->user_id = $seller->id;
        $seller_withdraw_request->amount = $request->amount;
        $seller_withdraw_request->message = $request->message;
        $seller_withdraw_request->status = '0';
        $seller_withdraw_request->viewed = '0';
        if ($seller_withdraw_request->save()) {

            // Seller payout request web notification to admin
            $users = User::findMany(User::where('user_type', 'admin')->first()->id);
            $data = array();
            $data['user'] = $seller;
            $data['amount'] = $request->amount;
            $data['status'] = 'pending';
            $data['notification_type_id'] = get_notification_type('seller_payout_request', 'type')->id;
            Notification::send($users, new PayoutNotification($data));

            // Seller payout request email to admin & seller
            $emailIdentifiers = ['seller_payout_request_email_to_admin','seller_payout_request_email_to_seller'];
            EmailUtility::seller_payout($emailIdentifiers, $seller, $request->amount,  null);

            flash(translate('Request has been sent successfully'))->success();
            return redirect()->route('seller.money_withdraw_requests.index');
        }
        else{
            flash(translate('Something went wrong'))->error();
            return back();
        }
    }
}
