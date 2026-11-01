@extends('frontend.layouts.app')

@section('content')

     @include('auth/seller_register/inc/store/style_validation');
    <div class="container min-vh-100 d-flex justify-content-center align-items-center">
        <div class="col-12 col-md-10 col-lg-8 col-xl-6 p-4 p-lg-5 border rounded shadow-sm bg-white mt-5 mb-5">
        <form id="reg-form" class="needs-validation row justify-content-center my-4" novalidate role="form" action="{{ route('shops.store') }}" enctype="multipart/form-data" method="POST">
        @csrf

        <input type="hidden" name="seller_type" id="seller_type" value="store_partner" >
                
                    <h3 align="center">
                        Register as Store Partner 
                    </h3>
                    <p align="center">Follow our terms and conditions
                    </p>
                    <br>
                    <br>
                    <ul class="nav nav-tabs d-none" id="myTabs">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#tab1"><h6>Store Information</h6></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab2"><h6>Business Details</h6></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab3"><h6>Contact Info</h6></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab4"><h6>Personal Info</h6></a>
                        </li>
                    </ul>
                
                    <div class="tab-content mt-3">
                        <div id="tab1" class="tab-pane active">
                            <h4 align="center">
                                Store Information
                            </h4>
                            <br>
                            <div class="form-group">
                                <label>Store Name</label>
                                <input type="text" class="form-control" value="{{ old('shop_name') }}" placeholder="{{  translate('Store Name') }}" name="shop_name" required>
                                <div class="invalid-feedback">
                                    Please provide a valid store name.
                                </div>
                                @if ($errors->has('shop_name'))
                                    <span class="invalid-feedback d-block" role="alert">
                                        <strong>{{ $errors->first('shop_name') }}</strong>
                                    </span>
                                @endif
                            </div>
                            <div class="form-group">
                                <label>Store Address</label>
                                <select class="form-control" id="city" name="city" required>
                                    <option value="">Select City </option>
                                    @php
                                        $cities = \App\Models\City::where('state_id', 2728)->where('status', 1)->get();
                                    @endphp
                                    @foreach( $cities as $city)
                                        <option value="{{ strtolower(str_replace(' ', '-', $city->name )) }}" {{ old('city') == strtolower(str_replace(' ', '-', $city->name )) ? 'selected' : '' }}> {{ $city->name }} </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback">
                                    Please select a city.
                                </div>
                            </div>
                            <div class="form-group">
                                <input type="text" id="address" class="form-control" value="{{ old('address') }}" placeholder="{{  translate('Area') }}" name="address" required>
                                <div class="invalid-feedback">
                                    Please provide your address.
                                </div>
                                @if ($errors->has('address'))
                                    <span class="invalid-feedback d-block" role="alert">
                                        <strong>{{ $errors->first('address') }}</strong>
                                    </span>
                                @endif
                            </div>

                            <div class="d-flex justify-content-end">
                                <button class=" btn-primary next-tab rounded-pill px-3 py-1" style="border-radius: var(--bs-border-radius-pill) !important;" type="button">Next</button>
                            </div>
                        </div>
                        
                        <div id="tab2" class="tab-pane">
                            <h4 align="center">
                                Business Information
                            </h4>
                            <br> 

                            <div class="form-group">
                                <label class="form-label">Profession Type</label>
                                <select class="form-control" name="profession_type" required>
                                    <option value="">Select Profession Type</option>
                                    <option value="business" {{ old('profession_type') == 'business' ? 'selected' : '' }}>Business</option>
                                    <option value="individual" {{ old('profession_type') == 'individual' ? 'selected' : '' }}>Individual</option>
                                </select>
                                <div class="invalid-feedback">
                                    Please select a profession type.
                                </div>
                            </div>
                            
                            <label class="form-label">Choose Category Preferences (Upto 3)</label>
                            <div class="row" id="category-container">
                                @foreach(\App\Models\Category::where('level', 0)->get() as $category)
                                    <div class="col-md-3 col-sm-6 mt-2">
                                        <div class="category_pref_box h-100 w-100 border rounded-2 p-2 d-flex flex-column align-items-center justify-content-center">
                                            <img src="{{uploaded_asset($category->icon)}}" class="bg-white p-1 rounded-circle border-1 border" style="width: 35px;height: auto;aspect-ratio: 1 / 1;" >
                                            <label class="form-label text-center">{{ $category->name }}</label>
                                            <input type="checkbox" class="form-check-input" name="category_pref_ids[]" value="{{ $category->id }}" {{ is_array(old('category_pref_ids')) && in_array($category->id, old('category_pref_ids')) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="invalid-feedback" id="category-feedback">
                                Please select at least one category (maximum 3).
                            </div>

                            <div class="d-flex justify-content-between mt-3">
                                <button class=" btn-secondary prev-tab rounded-pill px-3 py-1" style="border-radius: var(--bs-border-radius-pill) !important;" type="button">Previous</button>
                                <button class=" btn-primary next-tab rounder-pill px-3 py-1" style="border-radius: var(--bs-border-radius-pill) !important;" type="button">Next</button>
                            </div>
                         </div>
                         
                         <div id="tab3" class="tab-pane">
                            <h4 align="center">
                                Contact Information
                            </h4>
                            <br>
                            <div class="mb-3">
                                <input type="text" name="authorized_person_mobile" class="form-control" placeholder="Personal Mobile Number" value="{{ old('authorized_person_mobile') }}" required pattern="[0-9]{11,15}">
                                <div class="invalid-feedback">
                                    Please provide a valid mobile number (11-15 digits).
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <input type="text" name="whatsapp_number" class="form-control" placeholder="Whatsapp Number" value="{{ old('whatsapp_number') }}" pattern="[0-9]{11,15}">
                                <div class="invalid-feedback">
                                    Please provide a valid WhatsApp number.
                                </div>
                            </div>
                        
                            <div class="mb-3">
                                <label class="form-label">Registered Office/Home Address</label>
                                <textarea name="registered_office_address" class="form-control" required>{{ old('registered_office_address') }}</textarea>
                                <div class="invalid-feedback">
                                    Please provide your registered office/home address.
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <button class=" btn-secondary prev-tab rounded-pill px-3 py-1" type="button">Previous</button>
                                <button class=" btn-primary next-tab rounded-pill px-3 py-1" type="button">Next</button>
                            </div>
                        </div>

                        <div id="tab4" class="tab-pane">
                            <h4 align="center">{{ translate('Personal Info')}}</h4>
                            <br>
                            <div class="row">
                                <div class="col-3">
                                    <div class="form-group">
                                        <select class="form-control" name="gender_prefix" required>
                                            <option value="">Title</option>
                                            <option value="Mr" {{ old('gender_prefix') == 'Mr' ? 'selected' : '' }}>Mr</option>
                                            <option value="Mrs" {{ old('gender_prefix') == 'Mrs' ? 'selected' : '' }}>Mrs</option>
                                            <option value="Miss" {{ old('gender_prefix') == 'Miss' ? 'selected' : '' }}>Miss</option>
                                        </select>
                                        <div class="invalid-feedback">
                                            Please select a title.
                                        </div>
                                    </div>
                                </div>
                                <div class="col-9">
                                    <div class="form-group">
                                        <input type="text" class="form-control" value="{{ old('name') }}" placeholder="{{  translate('Full Name') }}" name="name" required>
                                        <div class="invalid-feedback">
                                            Please provide your full name.
                                        </div>
                                        @if ($errors->has('name'))
                                            <span class="invalid-feedback d-block" role="alert">
                                                <strong>{{ $errors->first('name') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Profile Image</label>
                                <input type="file" name="avatar_original" class="form-control" accept="image/*" required>
                                <div class="invalid-feedback">
                                    Please upload a profile image.
                                </div>
                            </div>
                           
                            <div class="form-group position-relative">
                                <input type="text" name="username" id="username-input" class="form-control" placeholder="Username" value="{{ old('username') }}" required pattern="[a-zA-Z0-9_]{3,20}">
                                <div class="invalid-feedback">
                                    Username must be 3-20 characters and can only contain letters, numbers, and underscores.
                                </div>
                                <div id="username-feedback" class="mt-1 small fw-bold" style="display: none;"></div>
                            </div>

                            <div class="form-group">
                                <input 
                                    type="email" 
                                    id="email-input"
                                    name="email" 
                                    class="form-control" 
                                    value="{{ old('email') }}" 
                                    placeholder="{{ translate('Email') }}" 
                                    required
                                >
                                <div class="invalid-feedback">
                                    Please provide a valid email address.
                                </div>
                                
                                @if ($errors->has('email'))
                                    <span class="invalid-feedback d-block" role="alert">
                                        <strong>{{ $errors->first('email') }}</strong>
                                    </span>
                                @endif

                                <div id="email-feedback" class="mt-1" style="display: none;"></div>
                            </div>

                            <div class="form-group mb-0">
                                <div class="position-relative">
                                    <input type="password" class="form-control" placeholder="{{  translate('Password') }}" name="password" required minlength="6">
                                    <i class="password-toggle las la-2x la-eye position-absolute" style="right: 10px; top: 10px; cursor: pointer;"></i>
                                </div>
                                <div class="text-right mt-1">
                                    <span class="fs-12 fw-400 text-gray-dark">{{ translate('Password must contain at least 6 digits') }}</span>
                                </div>
                                <div class="invalid-feedback">
                                    Password must be at least 6 characters.
                                </div>
                                @if ($errors->has('password'))
                                    <span class="invalid-feedback d-block" role="alert">
                                        <strong>{{ $errors->first('password') }}</strong>
                                    </span>
                                @endif
                            </div>

                            <div class="form-group">
                                <div class="position-relative">
                                    <input type="password" class="form-control" placeholder="{{  translate('Confirm Password') }}" name="password_confirmation" required>
                                    <i class="password-toggle las la-2x la-eye position-absolute" style="right: 10px; top: 10px; cursor: pointer;"></i>
                                </div>
                                <div class="invalid-feedback">
                                    Passwords do not match.
                                </div>
                            </div>
                                
                            @if(get_setting('google_recaptcha') == 1)
                                <div class="form-group">
                                    <div id="recaptcha" class="g-recaptcha" data-sitekey="{{ env('CAPTCHA_KEY') }}" data-callback="recaptchaVerified"></div>
                                    <div id="recaptcha_message" class="text-danger mt-1 mb-2 invalid-feedback">
                                        Please complete the reCAPTCHA verification.
                                    </div>
                                    @if ($errors->has('g-recaptcha-response'))
                                        <span class="invalid-feedback d-block" role="alert" style="display: block;">
                                            <strong>{{ $errors->first('g-recaptcha-response') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            @endif 

                            <div class="mb-4 mt-4">
                                <button type="submit" id="submit_button" class="btn btn-primary btn-block fw-600 fs-20">{{  translate('Register Now') }}</button>
                            </div>  
                        </div>
                    </div>
                </form>
        </div>
    </div>

    
   
  


@endsection

@section('script')
@include('auth/seller_register/inc/store/js_validation');

   
@endsection