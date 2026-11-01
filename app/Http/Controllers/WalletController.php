<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Wallet;
use Auth;
use Session;
use Inertia\Inertia;

class WalletController extends Controller
{
    public function __construct()
    {
        // Staff Permission Check
        $this->middleware(['permission:view_all_offline_wallet_recharges'])->only('offline_recharge_request');
    }

    public function index()
    {
        $user = Auth::user();
        $transactions = \App\Models\WalletTransaction::where('user_id', $user->id)
            ->latest()
            ->paginate(10);

        $transferMethods = class_exists(\App\Models\TransferPaymentMethod::class)
            ? \App\Models\TransferPaymentMethod::where('status', 1)->get()->map(static fn ($m) => [
                'id' => $m->id,
                'slug' => $m->slug,
                'title' => $m->title,
                'accountTitle' => $m->account_title,
                'accountNo' => $m->account_no,
                'iban' => $m->iban,
            ])->values()->all()
            : [];

        $manualMethods = [];
        if (function_exists('addon_is_activated') && addon_is_activated('offline_payment') && function_exists('get_all_manual_payment_methods')) {
            $manualMethods = collect(get_all_manual_payment_methods())->map(static fn ($m) => [
                'id' => $m->id,
                'heading' => $m->heading,
                'photo' => function_exists('uploaded_asset') ? uploaded_asset($m->photo) : null,
            ])->values()->all();
        }

        return Inertia::render('Customer/Wallet/Index', [
            'pageTitle' => translate('My Wallet'),
            'balance' => function_exists('single_price') ? single_price($user->balance ?? 0) : '$' . number_format($user->balance ?? 0, 2),
            'rawBalance' => (float) ($user->balance ?? 0),
            'transactions' => $transactions->through(static fn ($t): array => [
                'id' => $t->id,
                'amount' => (float) $t->amount,
                'formattedAmount' => (function_exists('single_price') ? ($t->type === 'credit' ? '+' : '-') . single_price($t->amount) : ($t->type === 'credit' ? '+' : '-') . '$' . number_format($t->amount, 2)),
                'type' => $t->type,
                'source' => $t->source,
                'description' => $t->description,
                'date' => optional($t->created_at)->format('F j, Y'),
            ])->values()->all(),
            'pagination' => [
                'links' => $transactions->linkCollection()->map(static fn ($link): array => [
                    'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'url' => $link['url'],
                    'active' => (bool) $link['active'],
                ])->values()->all(),
            ],
            'transferPaymentMethods' => $transferMethods,
            'manualPaymentMethods' => $manualMethods,
            'offlinePaymentActive' => function_exists('addon_is_activated') && addon_is_activated('offline_payment'),
            'routes' => [
                'recharge' => route('wallet.recharge'),
                'depositStore' => route('wallet.deposit.store'),
                'depositRequests' => route('customer.deposit-requests'),
            ],
            'labels' => $this->walletLabels(),
        ]);

    }

    public function recharge(Request $request)
    {
        $data['amount'] = $request->amount;
        $data['payment_method'] = $request->payment_option;

        $request->session()->put('payment_type', 'wallet_payment');
        $request->session()->put('payment_data', $data);

        $decorator = __NAMESPACE__ . '\\Payment\\' . str_replace(' ', '', ucwords(str_replace('_', ' ', $request->payment_option))) . "Controller";
        if (class_exists($decorator)) {
            return (new $decorator)->pay($request);
        }
    }

    public function wallet_payment_done($payment_data, $payment_details)
    {
        $user = Auth::user();
        $user->balance = $user->balance + $payment_data['amount'];
        $user->save();

        $wallet = new Wallet;
        $wallet->user_id = $user->id;
        $wallet->amount = $payment_data['amount'];
        $wallet->payment_method = $payment_data['payment_method'];
        $wallet->payment_details = $payment_details;
        $wallet->save();

        Session::forget('payment_data');
        Session::forget('payment_type');

        flash(translate('Recharge completed'))->success();
        return redirect()->route('wallet.index');
    }

    public function offline_recharge(Request $request)
    {
        $wallet = new Wallet;
        $wallet->user_id = Auth::user()->id;
        $wallet->amount = $request->amount;
        $wallet->payment_method = $request->payment_option;
        $wallet->payment_details = $request->trx_id;
        $wallet->approval = 0;
        $wallet->offline_payment = 1;
        $wallet->reciept = $request->photo;
        $wallet->save();
        flash(translate('Offline Recharge has been done. Please wait for response.'))->success();
        return redirect()->route('wallet.index');
    }

    public function offline_recharge_request(Request $request)
    {
        $wallets = Wallet::where('offline_payment', 1);
        $type = null;
        if ($request->type != null) {
            $wallets = $wallets->where('approval', $request->type);
            $type = $request->type;
        }
        $wallets = $wallets->orderBy('id','desc')->paginate(10);
        return view('manual_payment_methods.wallet_request', compact('wallets', 'type'));
    }

    public function updateApproved(Request $request)
    {
        $wallet = Wallet::findOrFail($request->id);
        $wallet->approval = $request->status;
        if ($request->status == 1) {
            $user = $wallet->user;
            $user->balance = $user->balance + $wallet->amount;
            $user->save();
        } else {
            $user = $wallet->user;
            $user->balance = $user->balance - $wallet->amount;
            $user->save();
        }
        if ($wallet->save()) {
            return 1;
        }
        return 0;
    }
    public function submitDepositRequest(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_receipt' => 'required|file|mimes:jpg,jpeg,png,pdf',
        ]);

        $path = $request->file('payment_receipt')->store('wallet_deposit_receipts', 'public');

        \App\Models\CustomerWalletDepositRequest::create([
            'user_id' => auth()->id(),
            'amount' => $request->amount,
            'payment_receipt' => $path,
            'status' => 'pending',
            'payment_method' => $request->payment_method ?? ''
        ]);

        return redirect('/deposit-requests');
    }
    public function approveDeposit($id)
    {
        $request = \App\Models\CustomerWalletDepositRequest::findOrFail($id);

        if ($request->status !== 'pending') {
            return back()->with('error', 'Request already processed.');
        }

        // Add to wallet
        $credit_status = \App\Models\Wallet::credit([
            'wallet_id' =>auth()->user()->wallets->first()->id,
            'user_id' => $request->user_id,
            'amount' => $request->amount,
            'type' => 'credit',
            'source' => 'manual_deposit',
            'description' => `PKR $request->amount successfully deposited.`,
        ]);
        if($credit_status){
            $request->update(['status' => 'approved']);

            return back()->with('success', 'Deposit approved and wallet updated.');
        } else {
            
            return back()->with('error', 'Deposit failed');
        }
        
    }
    public function customer_deposit_requests(Request $request){

        $user = Auth::user();
        $requests = \App\Models\CustomerWalletDepositRequest::where('user_id', $user->id)
            ->orderBy('created_at', 'DESC')
            ->paginate(10);

        return Inertia::render('Customer/Wallet/DepositRequests', [
            'pageTitle' => translate('Deposit Requests'),
            'requests' => $requests->through(static fn ($r): array => [
                'id' => $r->id,
                'amount' => (float) $r->amount,
                'formattedAmount' => function_exists('single_price') ? single_price($r->amount) : 'PKR ' . number_format($r->amount, 2),
                'paymentReceiptUrl' => !empty($r->payment_receipt) ? asset('storage/' . $r->payment_receipt) : null,
                'status' => $r->status,
                'paymentMethod' => $r->payment_method ?: 'DEPOSIT',
                'date' => optional($r->created_at)->format('F j, Y'),
            ])->values()->all(),
            'pagination' => [
                'links' => $requests->linkCollection()->map(static fn ($link): array => [
                    'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'url' => $link['url'],
                    'active' => (bool) $link['active'],
                ])->values()->all(),
            ],
            'routes' => [
                'walletIndex' => route('wallet.index'),
                'depositStore' => route('wallet.deposit.store'),
            ],
            'labels' => $this->depositRequestLabels(),
        ]);



        
    }

    private function walletLabels(): array
    {
        $keys = [
            'customerWorkspace' => 'CUSTOMER ACCOUNT / WALLET',
            'myWallet' => 'My Wallet',
            'walletBalance' => 'Wallet Balance',
            'rechargeWallet' => 'Recharge Wallet',
            'offlineRecharge' => 'Offline Recharge Wallet',
            'depositRequests' => 'Deposit Requests',
            'depositHelp' => 'Submit a manual deposit slip or bank transfer receipt.',
            'walletHistory' => 'Wallet history',
            'amount' => 'Amount',
            'type' => 'Type',
            'source' => 'Source',
            'description' => 'Description',
            'date' => 'Date',
            'empty' => 'No wallet transactions found.',
            'pagination' => 'Wallet history pages',
            'submitDeposit' => 'Submit Deposit Request',
            'paymentMethod' => 'Payment Method',
            'selectMethod' => 'Select a payment method',
            'uploadReceipt' => 'Upload Receipt',
            'receiptHelp' => 'Accepted files: JPG, PNG, PDF up to 10 MB.',
            'cancel' => 'Cancel',
            'submit' => 'Submit',
        ];
        return array_map(static fn (string $val): string => translate($val), $keys);
    }

    private function depositRequestLabels(): array
    {
        $keys = [
            'customerWorkspace' => 'CUSTOMER ACCOUNT / DEPOSITS',
            'depositRequests' => 'Deposit Requests',
            'backToWallet' => 'Back to Wallet',
            'sr' => 'Sr #',
            'amount' => 'Amount',
            'paymentMethod' => 'Payment Method',
            'receipt' => 'Payment Receipt',
            'viewReceipt' => 'View Receipt',
            'status' => 'Status',
            'date' => 'Date',
            'empty' => 'No deposit requests submitted yet.',
            'pagination' => 'Deposit request pages',
        ];
        return array_map(static fn (string $val): string => translate($val), $keys);

    }
}
