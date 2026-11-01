<?php

namespace App\Http\Controllers\Seller;

use App\Models\Payment;
use App\Models\WalletTransaction;
use Auth;
use Inertia\Inertia;

class PaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $payments = WalletTransaction::where('user_id', Auth::user()->id)->paginate(9);
        return Inertia::render('Seller/PaymentHistory/Index', [
            'pageTitle' => translate('Payment History'),
            'payments' => $payments->through(static fn ($payment): array => [
                'date' => optional($payment->created_at)->format('d-m-Y'),
                'amount' => single_price($payment->amount),
                'type' => $payment->type,
                'source' => $payment->source,
                'paymentMethod' => translate(ucfirst(str_replace('_', ' ', (string) $payment->payment_method))),
                'txnCode' => $payment->txn_code,
            ]),
            'pagination' => [
                'links' => $payments->linkCollection()->map(static fn ($link): array => [
                    'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'url' => $link['url'], 'active' => (bool) $link['active'],
                ])->values(),
            ],
            'labels' => array_map(static fn ($v): string => translate($v), ['date' => 'Date', 'amount' => 'Amount', 'transactionType' => 'Transaction Type', 'source' => 'Source', 'paymentMethod' => 'Payment Method', 'trxId' => 'TRX ID', 'empty' => 'No payment history found.', 'pagination' => 'Payment history pages']),
        ]);
    }
}
