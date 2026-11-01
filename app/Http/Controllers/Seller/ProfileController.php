<?php

namespace App\Http\Controllers\Seller;

use App\Http\Requests\SellerProfileRequest;
use App\Models\User;
use Auth;
use Hash;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\SellerCategoryPreference;

class ProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $user = Auth::user();
        $shop = $user->shop;
        return Inertia::render('Seller/Profile/Index', [
            'pageTitle' => translate('Profile'),
            'profile' => [
                'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone,
                'avatar' => $user->avatar_original ? uploaded_asset($user->avatar_original) : null,
                'shopName' => $shop?->name, 'sellerType' => $user->seller_type,
                'cashOnDeliveryStatus' => $shop?->cash_on_delivery_status, 'bankPaymentStatus' => $shop?->bank_payment_status,
                'bankName' => $shop?->bank_name, 'bankAccName' => $shop?->bank_acc_name, 'bankAccNo' => $shop?->bank_acc_no, 'bankRoutingNo' => $shop?->bank_routing_no,
            ],
            'addresses' => $user->addresses->map(static fn ($address): array => [
                'id' => $address->id, 'address' => $address->address, 'country' => $address->country?->name ?? $address->country_id,
                'state' => $address->state?->name ?? $address->state_id, 'city' => $address->city?->name ?? $address->city_id, 'postalCode' => $address->postal_code, 'phone' => $address->phone,
            ])->values()->all(),
            'preferredCategories' => $user->categoryPreferences->pluck('category_id')->all(),
            'routes' => ['update' => route('seller.profile.update', $user->id), 'savePreferences' => route('seller.profile.save_preferences'), 'addressStore' => route('seller.addresses.store'), 'addressUpdate' => route('seller.addresses.update', 0), 'addressDelete' => route('seller.addresses.destroy', 0), 'addressSetDefault' => route('seller.addresses.set_default', 0)],
            'labels' => array_map(static fn ($v): string => translate($v), ['name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'photo' => 'Photo', 'shopName' => 'Shop Name', 'password' => 'New Password', 'confirmPassword' => 'Confirm Password', 'update' => 'Update Profile', 'bankDetails' => 'Bank Details', 'cashOnDelivery' => 'Cash On Delivery', 'bankPayment' => 'Bank Payment', 'enabled' => 'Enabled', 'disabled' => 'Disabled', 'bankName' => 'Bank Name', 'accountName' => 'Account Name', 'accountNumber' => 'Account Number', 'routingNumber' => 'Routing Number', 'addresses' => 'Addresses', 'addAddress' => 'Add Address', 'setDefault' => 'Set Default', 'delete' => 'Delete', 'edit' => 'Edit', 'categoryPreferences' => 'Category Preferences', 'savePreferences' => 'Save Preferences', 'selectCategories' => 'Select up to 3 categories']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(SellerProfileRequest $request , $id)
    {
        if(env('DEMO_MODE') == 'On'){
            flash(translate('Sorry! the action is not permitted in demo '))->error();
            return back();
        }

        $user = User::findOrFail($id);
        $user->name = $request->name;
        $user->phone = $request->phone;

        if($request->new_password != null && ($request->new_password == $request->confirm_password)){
            $user->password = Hash::make($request->new_password);
        }
        
        $user->avatar_original = $request->photo;

        $shop = $user->shop;

        if($shop){
            $shop->cash_on_delivery_status = $request->cash_on_delivery_status;
            $shop->bank_payment_status = $request->bank_payment_status;
            $shop->bank_name = $request->bank_name;
            $shop->bank_acc_name = $request->bank_acc_name;
            $shop->bank_acc_no = $request->bank_acc_no;
            $shop->bank_routing_no = $request->bank_routing_no;

            $shop->save();
        }

        $user->save();

        flash(translate('Your Profile has been updated successfully!'))->success();
        return back();
    }

    public function savePreferences(Request $request)
    {
        $request->validate([
            'categories' => 'required|array|max:3', // Allow only 3 categories
            'categories.*' => 'exists:categories,id'
        ]);

        $user = auth()->user();

        // Clear previous preferences
        $user->categoryPreferences()->delete();

        // Save new preferences
        foreach ($request->categories as $categoryId) {
            SellerCategoryPreference::create([
                'user_id' => $user->id,
                'category_id' => $categoryId,
            ]);
        }

        return redirect()->back()->with('success', 'Category preferences saved successfully!');
    }
}
