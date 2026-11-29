<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerWalletDepositRequest;
use App\Services\AdminInertiaChrome;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DepositRequestController extends Controller
{
    public function index(Request $request)
    {
        $this->admin();

        $rows = CustomerWalletDepositRequest::query()
            ->with('user:id,name,email')
            ->where('status', 'pending')
            ->latest('id')
            ->paginate(20)
            ->through(fn (CustomerWalletDepositRequest $row) => [
                'id' => $row->id,
                'label' => 'Deposit request '.$row->id.' '.optional($row->user)->name.' '.number_format((float) $row->amount, 2, '.', ''),
                'amount' => number_format((float) $row->amount, 2, '.', ''),
                'customer' => optional($row->user)->name,
                'email' => optional($row->user)->email,
            ]);

        return Inertia::render('Admin/Deposits/Index', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Wallet deposit requests',
            'rows' => $rows->items(),
            'emptyLabel' => 'No pending deposit requests.',
            'pagination' => [
                'current' => $rows->currentPage(),
                'last' => $rows->lastPage(),
            ],
            'routes' => ['index' => route('admin.deposit_requests')],
        ]));
    }

    private function admin(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'admin', 404);
    }
}