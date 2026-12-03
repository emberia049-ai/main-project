<?php

namespace App\Http\Controllers;

use App\Http\Requests\CouponRequest;
use Illuminate\Http\Request;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CouponController extends Controller
{
    public function __construct() {
        // Staff Permission Check
        $this->middleware(['permission:view_all_coupons'])->only('index');
        $this->middleware(['permission:add_coupon'])->only('create', 'store', 'get_coupon_form');
        $this->middleware(['permission:edit_coupon'])->only('edit', 'update', 'updateStatus', 'get_coupon_form_edit');
        $this->middleware(['permission:delete_coupon'])->only('destroy');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $coupons = Coupon::where('user_id', get_admin()->id)->orderBy('id','desc')->get();
        return view('backend.marketing.coupons.index', compact('coupons'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('backend.marketing.coupons.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(CouponRequest $request)
    {
        $user_id = get_admin()->id;
        $status = $request->type == 'welcome_base' ? 0 : 1;
        Coupon::create($request->validated() + [
            'user_id' => $user_id,
            'status' => $status,
        ]);
        flash(translate('Coupon has been saved successfully'))->success();
        return redirect()->route('coupon.index');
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
        $coupon = Coupon::where('user_id', get_admin()->id)->findOrFail(decrypt($id));
        return view('backend.marketing.coupons.edit', compact('coupon'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(CouponRequest $request, Coupon $coupon)
    {
        abort_unless((int) $coupon->user_id === (int) get_admin()->id, 404);
        $coupon->update($request->validated());
        flash(translate('Coupon has been updated successfully'))->success();
        return redirect()->route('coupon.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        Coupon::where('user_id', get_admin()->id)->whereKey($id)->delete();
        flash(translate('Coupon has been deleted successfully'))->success();
        return redirect()->route('coupon.index');
    }

    public function get_coupon_form(Request $request)
    {
        if($request->coupon_type == "product_base") {
            $admin_id = get_admin()->id;
            $products = filter_products(\App\Models\Product::where('user_id', $admin_id))->get();
            return view('partials.coupons.product_base_coupon', compact('products'));
        }
        elseif($request->coupon_type == "cart_base"){
            return view('partials.coupons.cart_base_coupon');
        }
        elseif($request->coupon_type == "welcome_base"){
            return view('partials.coupons.welcome_base_coupon');
        }
    }

    public function get_coupon_form_edit(Request $request)
    {
        if($request->coupon_type == "product_base") {
            $coupon = Coupon::where('user_id', get_admin()->id)->findOrFail($request->id);
            $admin_id = get_admin()->id;
            $products = filter_products(\App\Models\Product::where('user_id', $admin_id))->get();
            return view('partials.coupons.product_base_coupon_edit',compact('coupon', 'products'));
        }
        elseif($request->coupon_type == "cart_base"){
            $coupon = Coupon::where('user_id', get_admin()->id)->findOrFail($request->id);
            return view('partials.coupons.cart_base_coupon_edit',compact('coupon'));
        }
        elseif($request->coupon_type == "welcome_base"){
            $coupon = Coupon::where('user_id', get_admin()->id)->findOrFail($request->id);
            return view('partials.coupons.welcome_base_coupon_edit',compact('coupon'));
        }
    }

    public function updateStatus(Request $request)
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'status' => ['required', 'boolean'],
        ]);
        $adminId = get_admin()->id;

        DB::transaction(function () use ($data, $adminId): void {
            $coupon = Coupon::where('user_id', $adminId)->findOrFail($data['id']);

            if ($coupon->type === 'welcome_base') {
                Coupon::where('user_id', $adminId)
                    ->where('type', 'welcome_base')
                    ->whereKeyNot($coupon->id)
                    ->update(['status' => 0]);
            }

            $coupon->status = (int) $data['status'];
            $coupon->save();
        });

        return 1;
    }

}
