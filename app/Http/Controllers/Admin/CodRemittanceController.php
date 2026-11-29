<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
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
            'emptyLabel' => 'No COD remittances recorded.',
            'routes' => [
                'index' => route('admin.cod_remittances.index'),
                'list' => route('admin.cod_remittances.list'),
            ],
        ]));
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