<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\CourierCodCollection;
use App\Services\CourierCodRemittanceReport;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CodRemittanceController extends Controller
{
    public function index(Request $request, CourierCodRemittanceReport $report)
    {
        $this->admin();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $query = trim((string) ($filters['q'] ?? ''));
        $rows = $report->rows($query);

        if ($request->wantsJson()) {
            return response()->json([
                'filters' => ['q' => $query],
                'data' => $rows,
            ]);
        }

        return Inertia::render('Admin/CodRemittances/Index', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'COD remittances',
            'filters' => ['q' => $query],
            'rows' => $rows,
            'pending' => $request->user()->can('update_order_payment_status') ? $report->pendingRows($query) : [],
            'notice' => session('success'),
            'emptyLabel' => 'No COD remittances recorded.',
            'routes' => [
                'index' => route('admin.cod_remittances.index'),
                'list' => route('admin.cod_remittances.list'),
            ],
        ]));
    }

    public function confirm(Request $request, int $collection, CourierCodCollection $collections)
    {
        $this->admin();
        $remittance = $collections->remit($collection, $request->user());

        return back()->with('success', 'COD remittance '.$remittance->reference.' recorded.');
    }

    public function list(Request $request, CourierCodRemittanceReport $report)
    {
        $this->admin();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
        ]);
        $query = trim((string) ($filters['q'] ?? ''));

        return response()->json([
            'filters' => ['q' => $query],
            'data' => $report->rows($query),
        ]);
    }

    private function admin(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'admin', 404);
    }
}
