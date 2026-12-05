<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\CourierPayoutLedger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class CourierPayoutController extends Controller
{
    public function index(Request $request, CourierPayoutLedger $ledger)
    {
        $this->admin();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:pending,approved,rejected,paid'],
        ], [
            'status.in' => 'Choose a valid payout filter.',
            'q.max' => 'Choose a valid payout filter.',
        ]);

        return Inertia::render('Admin/CourierPayouts/Index', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Courier payout requests',
            'filters' => [
                'q' => (string) ($filters['q'] ?? ''),
                'status' => (string) ($filters['status'] ?? ''),
            ],
            'rows' => $ledger->adminRows($filters['status'] ?? null, trim((string) ($filters['q'] ?? ''))),
            'emptyLabel' => 'No payout requests.',
            'routes' => ['index' => route('admin.courier_payouts.index')],
        ]));
    }

    public function show(int $payout, CourierPayoutLedger $ledger)
    {
        $this->admin();

        return Inertia::render('Admin/CourierPayouts/Show', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Courier payout request',
            'payout' => $ledger->detail($payout),
            'notice' => session('success'),
            'routes' => [
                'index' => route('admin.courier_payouts.index'),
                'approve' => route('admin.courier_payouts.approve', $payout),
                'reject' => route('admin.courier_payouts.reject', $payout),
                'paid' => route('admin.courier_payouts.paid', $payout),
            ],
        ]));
    }

    public function approve(int $payout, CourierPayoutLedger $ledger)
    {
        return $this->change($payout, 'approved', 'Payout request approved.', $ledger);
    }

    public function reject(int $payout, CourierPayoutLedger $ledger)
    {
        return $this->change($payout, 'rejected', 'Payout request rejected.', $ledger);
    }

    public function paid(int $payout, CourierPayoutLedger $ledger)
    {
        return $this->change($payout, 'paid', 'Payout request paid.', $ledger);
    }

    private function change(int $payout, string $status, string $notice, CourierPayoutLedger $ledger)
    {
        $this->admin();
        try {
            $ledger->transition($payout, $status);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }

            return back()->withErrors(['payout' => $exception->getMessage()]);
        }

        return back()->with('success', $notice);
    }

    private function admin(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'admin', 404);
    }
}
