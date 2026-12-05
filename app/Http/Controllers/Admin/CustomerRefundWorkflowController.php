<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\CustomerRefundWorkflow;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CustomerRefundWorkflowController extends Controller
{
    public function index(Request $request, CustomerRefundWorkflow $workflow)
    {
        $this->admin('view_customer_refunds');
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:pending,approved,rejected,processed'],
        ], [
            'status.in' => 'Choose a valid refund filter.',
            'q.max' => 'Choose a valid refund filter.',
        ]);

        $rows = collect($workflow->adminRows($filters['status'] ?? null, trim((string) ($filters['q'] ?? ''))))
            ->map(fn (array $row): array => array_merge($row, [
                'showUrl' => route('admin.refund_requests.show', $row['id']),
            ]))
            ->all();

        return Inertia::render('Admin/RefundRequests/Index', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Refund requests',
            'filters' => [
                'q' => (string) ($filters['q'] ?? ''),
                'status' => (string) ($filters['status'] ?? ''),
            ],
            'rows' => $rows,
            'emptyLabel' => 'No refund requests.',
            'routes' => ['index' => route('admin.refund_requests.index')],
        ]));
    }

    public function show(int $refund, CustomerRefundWorkflow $workflow)
    {
        $this->admin('view_customer_refunds');

        return Inertia::render('Admin/RefundRequests/Show', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Refund request',
            'refund' => $workflow->detail($refund),
            'notice' => session('success'),
            'canReview' => auth()->user()->can('review_customer_refunds'),
            'canProcess' => auth()->user()->can('process_customer_refunds'),
            'routes' => [
                'index' => route('admin.refund_requests.index'),
                'approve' => route('admin.refund_requests.approve', $refund),
                'reject' => route('admin.refund_requests.reject', $refund),
                'processed' => route('admin.refund_requests.processed', $refund),
            ],
        ]));
    }

    public function approve(int $refund, CustomerRefundWorkflow $workflow)
    {
        return $this->change($refund, 'approved', 'Refund request approved.', 'review_customer_refunds', $workflow);
    }

    public function reject(int $refund, CustomerRefundWorkflow $workflow)
    {
        return $this->change($refund, 'rejected', 'Refund request rejected.', 'review_customer_refunds', $workflow);
    }

    public function processed(int $refund, CustomerRefundWorkflow $workflow)
    {
        return $this->change($refund, 'processed', 'Refund request marked processed. No payment was sent.', 'process_customer_refunds', $workflow);
    }

    private function change(int $refund, string $status, string $notice, string $permission, CustomerRefundWorkflow $workflow)
    {
        $this->admin($permission);
        try {
            $workflow->transition($refund, $status);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', $notice);
    }

    private function admin(string $permission): void
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'admin' && $user->can($permission), 404);
    }
}
