<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\CouponRequest;
use App\Models\Coupon;
use App\Models\Product;
use Auth;
use Inertia\Inertia;

class CouponController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $coupons = Coupon::where('user_id', Auth::user()->id)->orderBy('id','desc')->get();
        return Inertia::render('Seller/Coupons/Index', [
            'pageTitle' => translate('Coupons'), 'coupons' => $coupons->map(fn ($coupon) => [
                'id' => $coupon->id, 'code' => $coupon->code,
                'type' => translate($coupon->type == 'cart_base' ? 'Cart Base' : 'Product Base'),
                'startDate' => date('d-m-Y', $coupon->start_date), 'endDate' => date('d-m-Y', $coupon->end_date),
                'editUrl' => route('seller.coupon.edit', encrypt($coupon->id)), 'deleteUrl' => route('seller.coupon.destroy', $coupon->id),
            ])->values(),
            'routes' => ['create' => route('seller.coupon.create')],
            'labels' => array_map(fn ($label) => translate($label), ['add' => 'Add New Coupon', 'all' => 'All Coupons', 'code' => 'Code', 'type' => 'Type', 'start' => 'Start Date', 'end' => 'End Date', 'options' => 'Options', 'edit' => 'Edit', 'delete' => 'Delete', 'deleteConfirm' => 'Delete this coupon?', 'empty' => 'No coupons have been created.', 'cartBase' => 'Cart Base', 'productBase' => 'Product Base']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return Inertia::render('Seller/Coupons/Form', $this->formProps());
    } 
    

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(CouponRequest $request)
    {
        $user_id = Auth::user()->id;
        Coupon::create($request->validated() + [
            'user_id' => $user_id,
        ]);

        flash(translate('Coupon has been saved successfully.'))->success();
        return redirect()->route('seller.coupon.index');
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
        $coupon = Coupon::where('user_id', Auth::id())->findOrFail(decrypt($id));
        return Inertia::render('Seller/Coupons/Form', $this->formProps($coupon));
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
        abort_unless((int) $coupon->user_id === (int) Auth::id(), 404);
        $coupon->update($request->validated());
        
        flash(translate('Coupon has been updated successfully'))->success();
        return redirect()->route('seller.coupon.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        Coupon::where('user_id', Auth::id())->findOrFail($id)->delete();
        flash(translate('Coupon has been deleted successfully'))->success();
        return redirect()->route('seller.coupon.index');
    }

    private function formProps(?Coupon $coupon = null): array
    {
        $products = filter_products(Product::where('user_id', Auth::id()))->get()->map(fn ($product) => ['id' => $product->id, 'name' => $product->getTranslation('name')])->values();
        $details = $coupon ? (json_decode($coupon->details, true) ?: []) : [];
        $selectedProducts = collect(old('product_ids', collect($details)->pluck('product_id')->all()))->map(fn ($id) => (int) $id)->all();
        $dateRange = old('date_range', $coupon ? date('m/d/Y', $coupon->start_date) . ' - ' . date('m/d/Y', $coupon->end_date) : '');
        return [
            'mode' => $coupon ? 'edit' : 'create', 'pageTitle' => translate($coupon ? 'Edit Your Coupon' : 'Add Your Coupon'),
            'record' => ['id' => $coupon?->id, 'type' => old('type', $coupon?->type ?? ''), 'code' => old('code', $coupon?->code ?? ''), 'dateRange' => $dateRange, 'discount' => old('discount', $coupon?->discount ?? ''), 'discountType' => old('discount_type', $coupon?->discount_type ?? 'amount'), 'minBuy' => old('min_buy', $details['min_buy'] ?? ''), 'maxDiscount' => old('max_discount', $details['max_discount'] ?? ''), 'selectedProducts' => $selectedProducts],
            'products' => $products,
            'routes' => ['store' => route('seller.coupon.store'), 'update' => $coupon ? route('seller.coupon.update', $coupon->id) : '', 'index' => route('seller.coupon.index')],
            'labels' => array_map(fn ($label) => translate($label), ['information' => $coupon ? 'Coupon Information Update' : 'Coupon Information Adding', 'type' => 'Coupon Type', 'selectOne' => 'Select One', 'products' => 'For Products', 'cart' => 'For Total Orders', 'code' => 'Coupon code', 'product' => 'Product', 'date' => 'Date', 'selectDate' => 'Select Date', 'discount' => 'Discount', 'amount' => 'Amount', 'percent' => 'Percent', 'minimum' => 'Minimum Shopping', 'maximum' => 'Maximum Discount Amount', 'save' => 'Save', 'cancel' => 'Cancel', 'error' => 'Something went wrong']),
        ];
    }
}
