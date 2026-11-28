<?php

namespace App\Http\Controllers;

use App\Services\CourierPayoutLedger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CourierPayoutController extends Controller
{
    public function index(CourierPayoutLedger $ledger)
    {
        $courier = $this->courier();

        return Inertia::render('Delivery/Payouts/Index', [
            'pageTitle' => 'Courier payouts',
            'view' => $ledger->present($courier->id),
            'notice' => session('success'),
            'routes' => [
                'dashboard' => route('dashboard'),
                'logout' => route('logout'),
                'ledger' => route('courier.payouts.ledger'),
                'pending' => route('courier.payouts.pending'),
                'store' => route('courier.payouts.store'),
            ],
        ]);
    }

    public function store(Request $request, CourierPayoutLedger $ledger)
    {
        $courier = $this->courier();
        $amount = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01'],
        ])['amount'] ?? null;
        try {
            $ledger->request($courier->id, $amount !== null ? (string) $amount : null);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()->route('courier.payouts.pending')->with('success', 'Payout request created.');
    }

    private function courier()
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'delivery_boy' && !(bool) $user->banned, 404);

        return $user;
    }
}
