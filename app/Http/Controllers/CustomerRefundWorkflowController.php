<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CustomerRefundWorkflow;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CustomerRefundWorkflowController extends Controller
{
    public function index(Request $request, CustomerRefundWorkflow $workflow)
    {
        $customer = $this->customer($request);

        return Inertia::render('Customer/Refunds/Workflow', [
            'pageTitle' => 'Refund requests',
            'view' => 'history',
            'notice' => session('success'),
            'requests' => $workflow->history($customer),
            'emptyLabel' => 'No refund requests.',
            'order' => null,
            'routes' => [
                'history' => route('customer.refunds.index'),
                'store' => null,
            ],
        ]);
    }

    public function create(Request $request, int $order, CustomerRefundWorkflow $workflow)
    {
        $customer = $this->customer($request);
        $owned = Order::where('user_id', $customer->id)->find($order);
        abort_unless($owned, 404);

        return Inertia::render('Customer/Refunds/Workflow', [
            'pageTitle' => 'Request a refund',
            'view' => 'create',
            'notice' => session('success'),
            'requests' => [],
            'emptyLabel' => 'No refund requests.',
            'order' => [
                'code' => 'Order '.$owned->code,
                'eligible' => $owned->delivery_status === 'delivered' ? 'Eligible refund order' : 'This order is not eligible for a refund.',
            ],
            'routes' => [
                'history' => route('customer.refunds.index'),
                'store' => route('customer.refunds.store', $owned->id),
            ],
        ]);
    }

    public function store(Request $request, int $order, CustomerRefundWorkflow $workflow)
    {
        $customer = $this->customer($request);
        $data = $request->validate([
            'reason' => 'required|string|max:500',
            'note' => 'nullable|string|max:1000',
        ], [
            'reason.required' => 'Enter a refund reason.',
            'reason.max' => 'Enter a refund reason.',
            'note.max' => 'Enter a refund reason.',
        ]);
        try {
            $workflow->request($customer, $order, $data['reason'], $data['note'] ?? null);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        return redirect()->route('customer.refunds.index')->with('success', 'Refund request created.');
    }

    public function show(Request $request, int $refund, CustomerRefundWorkflow $workflow)
    {
        $customer = $this->customer($request);

        return Inertia::render('Customer/Refunds/Workflow', [
            'pageTitle' => 'Refund request',
            'view' => 'detail',
            'notice' => session('success'),
            'requests' => [$workflow->owned($customer, $refund)],
            'emptyLabel' => 'No refund requests.',
            'order' => null,
            'routes' => [
                'history' => route('customer.refunds.index'),
                'store' => null,
            ],
        ]);
    }

    private function customer(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->user_type === 'customer' && ! $user->banned, 404);

        return $user;
    }
}
