<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerWalletDepositRequest;
use App\Models\User;
use App\Models\Wallet;
use App\Services\AdminInertiaChrome;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class DepositRequestController extends Controller
{
    public function index(Request $request)
    {
        $this->reviewer($request, false);
        $mayApprove = $request->user()->can('approve_offline_wallet_recharges');

        $rows = CustomerWalletDepositRequest::query()
            ->with('user:id,name,email')
            ->whereIn('status', ['pending', 'needs_review'])
            ->latest('id')
            ->paginate(20)
            ->through(fn (CustomerWalletDepositRequest $row) => [
                'id' => $row->id,
                'label' => 'Deposit request '.$row->id.' '.optional($row->user)->name.' '.number_format((float) $row->amount, 2, '.', ''),
                'amount' => number_format((float) $row->amount, 2, '.', ''),
                'customer' => optional($row->user)->name,
                'email' => optional($row->user)->email,
                'paymentReference' => $row->payment_reference,
                'status' => $row->status,
                'canReview' => $mayApprove && $row->status === 'pending',
                'receiptUrl' => route('admin.deposit_request.receipt', ['id' => $row->id]),
            ]);

        return Inertia::render('Admin/Deposits/Index', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Wallet deposit requests',
            'rows' => $rows->items(),
            'emptyLabel' => 'No pending deposit requests.',
            'notice' => session('success'),
            'pagination' => [
                'current' => $rows->currentPage(),
                'last' => $rows->lastPage(),
            ],
            'routes' => [
                'index' => route('admin.deposit_requests'),
                'approve' => route('admin.deposit_request.approve', ['id' => '__ID__']),
                'reject' => route('admin.deposit_request.reject', ['id' => '__ID__']),
            ],
        ]));
    }

    public function approve(Request $request, int $id)
    {
        $actor = $this->reviewer($request, true);
        DB::transaction(function () use ($id, $actor) {
            $deposit = CustomerWalletDepositRequest::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($deposit->status === 'approved') return;
            abort_if($deposit->status !== 'pending', 409, 'Only pending deposit requests can be approved.');

            User::query()->whereKey($deposit->user_id)->lockForUpdate()->firstOrFail();
            $wallet = Wallet::accountFor((int) $deposit->user_id, true, true);
            abort_unless($wallet && Wallet::credit([
                'wallet_id' => $wallet->id,
                'user_id' => $deposit->user_id,
                'amount' => $deposit->amount,
                'source' => 'manual_deposit:'.$deposit->id,
                'sourceUserId' => (int) $actor->getAuthIdentifier(),
                'description' => 'Approved wallet deposit request #'.$deposit->id,
            ]), 503, 'Deposit could not be credited.');

            $deposit->status = 'approved';
            $deposit->save();
        }, 3);

        return back()->with('success', 'Deposit request approved.');
    }

    public function reject(Request $request, int $id)
    {
        $this->reviewer($request, true);
        DB::transaction(function () use ($id) {
            $deposit = CustomerWalletDepositRequest::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($deposit->status === 'rejected') return;
            abort_if($deposit->status !== 'pending', 409, 'Only pending deposit requests can be rejected.');
            $deposit->status = 'rejected';
            $deposit->save();
        }, 3);

        return back()->with('success', 'Deposit request rejected.');
    }

    private function reviewer(Request $request, bool $approvalRequired): User
    {
        $user = $request->user();
        abort_unless($user && in_array($user->user_type, ['admin', 'staff'], true)
            && (!$approvalRequired || $user->can('approve_offline_wallet_recharges'))
            && ($approvalRequired || $user->user_type === 'admin' || $user->can('view_all_offline_wallet_recharges')), 403);
        return $user;
    }
}
