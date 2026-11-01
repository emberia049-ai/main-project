<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Address;
use App\Models\City;
use App\Models\State;
use App\Services\AddressAccess;
use Inertia\Inertia;

class AddressController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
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
        $user = app(AddressAccess::class)->user($request->user());
        if ($request->filled('customer_id')) {
            abort_unless(
                (is_int($request->customer_id) || is_string($request->customer_id))
                    && (string) $request->customer_id === (string) $user->getAuthIdentifier(),
                403
            );
        }
        $address = new Address;
        $address->user_id = $user->getAuthIdentifier();
        $address_type = $request->address_type ?? '';
        $address->address       = $request->address;
        $address->country_id    = $request->country_id;
        $address->state_id      = $request->state_id;
        $address->city_id       = $request->city_id;
        $address->longitude     = $request->longitude;
        $address->latitude      = $request->latitude;
        $address->postal_code   = $request->postal_code;
        $address->phone         = $request->phone ? '+'.$request->country_code.$request->phone : '';
        $address->address_type = $address_type;
        $personal_address_label = $request->personal_address_label ?? '';
        $other_address_label = $request->address_label ?? '';
        $address_label = $address_type == 'personal' ? $personal_address_label : $other_address_label;
        $address->address_label = $address_label;
        $address->area = $request->area ?? null;
        $address->landmark = $request->landmark ?? null;
        $address->save();

        if(request()->ajax()){
           
            $data['address_type'] = $address_type;
            $user_id = $user->getAuthIdentifier();
            $addresses = Address::where('user_id', $user_id)->where('address_type', $address_type)->get();
            $data['addresses'] = $addresses;
            $returnHTML = view('frontend.checkout.inc.shipping_form', $data)->render();
    
            return response()->json(array('data' => $data, 'html' => $returnHTML));
        }

        flash(translate('Address info Stored successfully'))->success();
        return back();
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
        $data['address_data'] = app(AddressAccess::class)->owned(request()->user(), $id);
        $data['states'] = State::where('status', 1)->where('country_id', $data['address_data']->country_id)->get();
        $data['cities'] = City::where('status', 1)->where('state_id', $data['address_data']->state_id)->get();

        $returnHTML = view('frontend.partials.address.address_edit_modal', $data)->render();
        return response()->json(array('data' => $data, 'html' => $returnHTML));
        //        return ;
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
        $address = app(AddressAccess::class)->owned($request->user(), $id);

        $address->address       = $request->address;
        $address->country_id    = $request->country_id;
        $address->state_id      = $request->state_id;
        $address->city_id       = $request->city_id;
        $address->longitude     = $request->longitude;
        $address->latitude      = $request->latitude;
        $address->postal_code   = $request->postal_code;
        $address->phone         = $request->phone;

        $address->save();

        flash(translate('Address info updated successfully'))->success();
        return back();
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id, Request $request)
    {
        $address = app(AddressAccess::class)->owned($request->user(), $id);
        if (app(AddressAccess::class)->deleteOwned($request->user(), $id, true)) {

            $address_type = $request->address_type ?? '';
            $data['address_type'] = $address_type;
            $user_id = $address->user_id;
            $addresses = Address::where('user_id', $user_id)->where('address_type', $address_type)->get();
            $data['addresses'] = $addresses;
            $returnHTML = view('frontend.checkout.inc.shipping_form', $data)->render();
            return response()->json(array('success' => true, 'html' => $returnHTML));
        }
        flash(translate('Default address cannot be deleted'))->warning();

       

        
    }

    public function getStates(Request $request)
    {
        $states = State::where('status', 1)->where('country_id', $request->country_id)->get();
        $html = '<option value="">' . translate("Select State") . '</option>';

        foreach ($states as $state) {
            $html .= '<option value="' . $state->id . '">' . $state->name . '</option>';
        }

        echo json_encode($html);
    }

    public function getCities(Request $request)
    {
        $cities = City::where('status', 1)->where('state_id', $request->state_id)->get();
        $html = '<option value="">' . translate("Select City") . '</option>';

        foreach ($cities as $row) {
            $html .= '<option value="' . $row->id . '">' . $row->getTranslation('name') . '</option>';
        }

        echo json_encode($html);
    }

    public function set_default($id)
    {
        app(AddressAccess::class)->makeDefault(request()->user(), $id);

        return back();
    }
    public function changeAddressType(Request $request) {
        $principal = app(AddressAccess::class)->user($request->user());
        $address_type = $request->address_type ?? '';
        $data['address_type'] = $address_type;
        $user_id = $principal->getAuthIdentifier();
        $addresses = Address::where('user_id', $user_id)->where('address_type', $address_type)->get();
        $data['addresses'] = $addresses;
        $returnHTML = view('frontend.checkout.inc.shipping_form', $data)->render();


        $user = \App\Models\User::find($principal->getAuthIdentifier());

        return response()->json(array('data' => $data, 'html' => $returnHTML, 'user' => $user));
    }
    public function customer_addresses(){
        $user = app(AddressAccess::class)->user(request()->user());
        $addresses = Address::where('user_id', $user->getAuthIdentifier())->orderBy('created_at', 'DESC')->get();

        $items = $addresses->map(function ($address) {
            return [
                'id' => $address->id,
                'label' => $address->address_label,
                'type' => str_replace('_', ' ', $address->address_type),
                'address' => $address->address,
                'landmark' => $address->landmark,
                'area' => $address->area,
                'city' => optional(City::find($address->city_id))->name,
                'state' => optional(State::find($address->state_id))->name,
                'country' => optional(\App\Models\Country::find($address->country_id))->name,
            ];
        })->values()->all();

        return Inertia::render('Customer/Addresses/Index', [
            'pageTitle' => translate('My Addresses'),
            'addresses' => $items,
            'routes' => [
                'store' => url('/addresses'),
                'destroy' => url('/addresses/destroy'),
            ],
            'labels' => [
                'addAddress' => translate('Add Address'),
                'sr' => translate('Sr #'),
                'label' => translate('Label'),
                'type' => translate('Type'),
                'street' => translate('Street / Building'),
                'landmark' => translate('Nearest Landmark'),
                'area' => translate('Area'),
                'city' => translate('City'),
                'state' => translate('State'),
                'country' => translate('Country'),
                'options' => translate('Options'),
                'confirmDelete' => translate('Are you sure?'),
                'confirmDeleteText' => translate("You won't be able to revert this!"),
                'yesDelete' => translate('Yes, delete it!'),
                'error' => translate('Error!'),
                'deleteFailed' => translate('Failed to delete the address. Please try again.'),
            ],
        ]);
        

    }
}
