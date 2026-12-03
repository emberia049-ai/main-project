<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CustomerPackagePayment;
use App\Models\CustomerPackage;

class CustomerPackagePaymentController extends Controller
{
    public function __construct() {
        // Staff Permission Check
        $this->middleware(['permission:view_all_offline_customer_package_payments'])->only('offline_payment_request');
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    public function offline_payment_request(){
        $package_payment_requests = CustomerPackagePayment::where('offline_payment',1)->orderBy('id', 'desc')->paginate(10);
        return view('manual_payment_methods.customer_package_payment_request', compact('package_payment_requests'));
    }

    public function offline_payment_approval(Request $request)
    {
        abort_unless($request->user() && $request->user()->can('approve_offline_customer_package_payments'), 403);
        $id = filter_var($request->input('id'), FILTER_VALIDATE_INT);
        $status = $request->input('status');
        abort_unless($id !== false && $id > 0 && in_array($status, [0, 1, '0', '1'], true), 422);
        $validated = ['id' => $id, 'status' => (int) $status];

        return \Illuminate\Support\Facades\DB::transaction(function () use ($validated) {
            $payment = CustomerPackagePayment::whereKey($validated['id'])->where('offline_payment', 1)->lockForUpdate()->firstOrFail();
            $targetStatus = (int) $validated['status'];
            if ((int) $payment->approval === $targetStatus) return 1;
            // Package entitlements may already have been consumed, so approval cannot be reversed here.
            abort_if((int) $payment->approval === 1, 409, 'An approved package payment cannot be reverted here.');

            if ($targetStatus === 1) {
                $package = CustomerPackage::findOrFail($payment->customer_package_id);
                $user = $payment->user()->lockForUpdate()->firstOrFail();
                $user->customer_package_id = $payment->customer_package_id;
                $user->remaining_uploads = (int) $user->remaining_uploads + (int) $package->product_upload;
                $user->save();
            }
            $payment->approval = $targetStatus;
            $payment->save();
            return 1;
        });
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
