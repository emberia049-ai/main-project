 
 @extends('frontend.layouts.app')

@section('content')

 @include('auth/seller_register/inc/brand/style_validation');
    <!-- Brand Partner start \   -->
    <div class="container min-vh-100 d-flex justify-content-center align-items-center">
        <div class="col-12 col-md-10 col-lg-8 col-xl-6 p-4 p-lg-5 border rounded shadow-sm bg-white mt-5 mb-5">
            <form id="reg-form" class="form-default row justify-content-center my-4" role="form" action="{{ route('shops.store') }}" enctype="multipart/form-data" method="POST" novalidate>
                @csrf
                <input type="hidden" name="seller_type" id="seller_type" value="brand_partner">

                <h3 align="center">Register as Brand Partner</h3>
                <p align="center">Follow our terms and conditions</p>
                <br><br>
                
                <ul class="nav nav-tabs d-none" id="myTabs">
                    <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab1"><h6>Store Info</h6></a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab2"><h6>Business Info</h6></a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab3"><h6>Contact Info</h6></a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab4"><h6>Personal Info</h6></a></li>
                </ul>
                
                <div class="tab-content mt-3">
                    <!-- Tab 1: Store Information -->
                    <div id="tab1" class="tab-pane show active">
                        <h4 align="center">Store Information</h4>
                        <br>
                        <div class="form-group mb-3">
                            <label class="required-field">Brand Name</label>
                            <input type="text" class="form-control" value="{{ old('shop_name') }}" placeholder="Brand Name" name="shop_name" required>
                            <span class="invalid-feedback" role="alert"><strong>Brand name is required</strong></span>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="required-field">Brand Logo</label>
                            <input type="file" name="brand_logo"   class="form-control" required accept="image/*">
                            <span class="invalid-feedback" role="alert"><strong>Brand logo is required</strong></span>
                        </div>
                        <div class="form-group mb-3">
                            <label class="required-field">Enter Your Website</label>
                            <input type="link" name="brand_website" class="form-control"  >
                            <span class="invalid-feedback" role="alert"><strong>Your Website is required</strong></span>
                        </div>
                         <div class="form-group">
                            <label class="required-field">Facebook Profile</label>
                            <div class="input-with-icon">
                                <input type="url" name="facebook" class="form-control social-input facebook-input" 
                                    placeholder="https://facebook.com/yourprofile" 
                                    pattern="https?://(www\.)?facebook\.com/.*">
                                <span class="invalid-feedback" role="alert"><strong>Valid Facebook URL is required</strong></span>
                            </div>
                        </div>
                        
                        <!-- Instagram -->
                        <div class="form-group">
                            <label class="required-field">Instagram Profile</label>
                            <div class="input-with-icon">
                                <input type="url" name="instagram" class="form-control social-input instagram-input" 
                                    placeholder="https://instagram.com/yourprofile" 
                                    pattern="https?://(www\.)?instagram\.com/.*">
                                <span class="invalid-feedback" role="alert"><strong>Valid Instagram URL is required</strong></span>
                            </div>
                        </div>
                        
                        <!-- TikTok -->
                        <div class="form-group">
                            <label class="required-field">TikTok Profile</label>
                            <div class="input-with-icon">
                                <input type="url" name="tiktok" class="form-control social-input tiktok-input" 
                                    placeholder="https://tiktok.com/@yourprofile" 
                                    pattern="https?://(www\.)?tiktok\.com/@.*">
                                <span class="invalid-feedback" role="alert"><strong>Valid TikTok URL is required</strong></span>
                            </div>
                        </div>
                        
                        <!-- YouTube -->
                        <div class="form-group">
                            <label class="required-field">YouTube Channel</label>
                            <div class="input-with-icon">
                                <input type="url" name="youtube" class="form-control social-input youtube-input" 
                                    placeholder="https://youtube.com/yourchannel" 
                                    pattern="https?://(www\.)?youtube\.com/.*">
                                <span class="invalid-feedback" role="alert"><strong>Valid YouTube URL is required</strong></span>
                            </div>
                        </div>
                        
                        <!-- Twitter/X -->
                        <div class="form-group">
                            <label class="required-field">X (Twitter) Profile</label>
                            <div class="input-with-icon">
                                <input type="url" name="twitter" class="form-control social-input twitter-input" 
                                    placeholder="https://x.com/yourprofile" 
                                    pattern="https?://(www\.)?(twitter|x)\.com/.*">
                                <span class="invalid-feedback" role="alert"><strong>Valid X (Twitter) URL is required</strong></span>
                            </div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="required-field">Store City</label>
                            <select name="city" class="form-control" required>
                                <option value="">Select City</option>
                                @php
                                    $cities = \App\Models\City::where('state_id', 2728)->where('status', 1)->get();
                                @endphp
                                @foreach($cities as $city)
                                    <option value="{{ strtolower(str_replace(' ', '-', $city->name )) }}" {{ old('city') == strtolower(str_replace(' ', '-', $city->name )) ? 'selected' : '' }}>{{ $city->name }}</option>
                                @endforeach
                            </select>
                            <span class="invalid-feedback" role="alert"><strong>Please select a city</strong></span>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="required-field">Store Area</label>
                            <select name="area" class="form-control" required>
                                <option value="">Select Area</option>
                                <option value="ahmadpur-east">Ahmadpur East</option>
                                <!-- Area options will be dynamically populated based on city selection -->
                            </select>
                            <span class="invalid-feedback" role="alert"><strong>Please select an area</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">Store Address</label>
                            <input type="text" class="form-control" value="{{ old('address') }}" placeholder="Store Address" name="address" required>
                            <span class="invalid-feedback" role="alert"><strong>Store address is required</strong></span>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button class=" btn-primary next-tab rounded-pill px-3 py-1" type="button" data-next-tab="tab2">Next</button>
                        </div>
                    </div>
                    
                    <!-- Tab 2: Business Information -->
                    <div id="tab2" class="tab-pane ">
                        <h4 align="center">Business Information</h4>
                        <br>
                        <div class="form-group mb-3">
                            <label class="required-field">Company Name</label>
                            <input type="text" name="company_name" class="form-control" value="{{ old('company_name') }}" placeholder="Company Name" required>
                            <span class="invalid-feedback" role="alert"><strong>Company name is required</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">Company Type</label>
                            <select name="company_type" class="form-control" required>
                                <option value="">Select Company Type</option>
                                <option value="sole_proprietorship" {{ old('company_type') == 'sole_proprietorship' ? 'selected' : '' }}>Sole Proprietorship</option>
                                <option value="partnership" {{ old('company_type') == 'partnership' ? 'selected' : '' }}>Partnership</option>
                                <option value="private_limited" {{ old('company_type') == 'private_limited' ? 'selected' : '' }}>Private Limited</option>
                            </select>
                            <span class="invalid-feedback" role="alert"><strong>Please select a company type</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">Upload Legal Documents</label>
                            <input type="file" name="legal_documents" class="form-control" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                            <span class="invalid-feedback" role="alert"><strong>Legal documents are required</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">Business Type</label>
                            <select name="business_type" class="form-control" required>
                                <option value="">Select Business Type</option>
                                <option value="manufacturer" {{ old('business_type') == 'manufacturer' ? 'selected' : '' }}>Manufacturer</option>
                                <option value="importer" {{ old('business_type') == 'importer' ? 'selected' : '' }}>Importer</option>
                                <option value="exporter" {{ old('business_type') == 'exporter' ? 'selected' : '' }}>Exporter</option>
                                <option value="distributor" {{ old('business_type') == 'distributor' ? 'selected' : '' }}>Distributor</option>
                                <option value="wholesaler" {{ old('business_type') == 'wholesaler' ? 'selected' : '' }}>Wholesaler</option>
                            </select>
                            <span class="invalid-feedback" role="alert"><strong>Please select a business type</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">Sales Tax Registration Number</label>
                            <input type="text" name="sales_tax_number" class="form-control" value="{{ old('sales_tax_number') }}" placeholder="Sales Tax Registration Number" required>
                            <span class="invalid-feedback" role="alert"><strong>Sales tax number is required</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">Business NTN Number</label>
                            <input type="text" name="business_ntn" class="form-control" value="{{ old('business_ntn') }}" placeholder="Business NTN Number" required>
                            <span class="invalid-feedback" role="alert"><strong>Business NTN number is required</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">Choose Category Preferences (Up to 3)</label>
                            <div class="row">
                                @foreach(\App\Models\Category::where('level', 0)->get() as $category)
                                    <div class="col-md-3 col-sm-6 mt-2">
                                        <div class="category_pref_box h-100 w-100 border rounded-2 p-2 d-flex flex-column align-items-center justify-content-center">
                                            <img src="{{ uploaded_asset($category->icon) }}" class="rounded-circle bg-white p-1 border" style="width: 35px;">
                                            <label class="form-label text-center">{{ $category->name }}</label>
                                            <input type="checkbox" class="category-checkbox" name="category_pref_ids[]" value="{{ $category->id }}" {{ is_array(old('category_pref_ids')) && in_array($category->id, old('category_pref_ids')) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <span class="invalid-feedback" role="alert"><strong>Please select at least one category</strong></span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <button class=" btn-secondary prev-tab rounded-pill px-3 py-1" type="button" data-prev-tab="tab1">Previous</button>
                            <button class=" btn-primary next-tab rounded-pill px-3 py-1" type="button" data-next-tab="tab3">Next</button>
                        </div>
                    </div>
                    
                    <!-- Tab 3: Contact Information -->
                    <div id="tab3" class="tab-pane ">
                        <h4 align="center">Contact Information</h4>
                        <br>
                        <div class="form-group mb-3">
                            <label class="required-field">Designation</label>
                            <input type="text" name="designation" class="form-control" value="{{ old('designation') }}" placeholder="Designation" required>
                            <span class="invalid-feedback" role="alert"><strong>Designation is required</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">Authorized Person Mobile No</label>
                            <input type="text" name="authorized_person_mobile" class="form-control" value="{{ old('authorized_person_mobile') }}" placeholder="Authorized Person Mobile No" required pattern="[0-9]{11,14}">
                            <span class="invalid-feedback" role="alert"><strong>Valid mobile number is required (11-14 digits)</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">WhatsApp Number</label>
                            <input type="text" name="whatsapp_number" class="form-control" value="{{ old('whatsapp_number') }}" placeholder="WhatsApp Number" required pattern="[0-9]{11,14}">
                            <span class="invalid-feedback" role="alert"><strong>Valid WhatsApp number is required (11-14 digits)</strong></span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <button class=" btn-secondary prev-tab rounded-pill px-3 py-1" type="button" data-prev-tab="tab2">Previous</button>
                            <button class=" btn-primary next-tab rounded-pill px-3 py-1" type="button" data-next-tab="tab4">Next</button>
                        </div>
                    </div>
                    
                    <!-- Tab 4: Personal Information -->
                    <div id="tab4" class="tab-pane ">
                        <h4 align="center">Personal Information</h4>
                        <br>
                        <div class="row mb-3">
                            <div class="col-3">
                                <div class="form-group">
                                    <label class="required-field">Prefix</label>
                                    <select class="form-control" name="gender_prefix" required>
                                        <option value="">Select</option>
                                        <option value="Mr" {{ old('gender_prefix') == 'Mr' ? 'selected' : '' }}>Mr</option>
                                        <option value="Mrs" {{ old('gender_prefix') == 'Mrs' ? 'selected' : '' }}>Mrs</option>
                                        <option value="Miss" {{ old('gender_prefix') == 'Miss' ? 'selected' : '' }}>Miss</option>
                                    </select>
                                    <span class="invalid-feedback" role="alert"><strong>Please select a prefix</strong></span>
                                </div>
                            </div>
                            <div class="col-9">
                                <div class="form-group">
                                    <label class="required-field">Full Name</label>
                                    <input type="text" class="form-control" value="{{ old('name') }}" placeholder="Full Name" name="name" required>
                                    <span class="invalid-feedback" role="alert"><strong>Full name is required</strong></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="required-field">Profile Image</label>
                            <input type="file" name="avatar_original" class="form-control" required accept="image/*">
                            <span class="invalid-feedback" role="alert"><strong>Profile image is required</strong></span>
                        </div>
                        
                        <div class="form-group mb-3 position-relative">
                            <label class="required-field">Username</label>
                            <input type="text" name="username" id="username-input" class="form-control" value="{{ old('username') }}" placeholder="Username" required pattern="[a-zA-Z0-9_]{3,20}">
                            <div id="username-feedback" class="mt-1 small fw-bold" style="display: none;"></div>
                            <span class="invalid-feedback" role="alert"><strong>Username is required (3-20 characters, letters, numbers, and underscores only)</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">Email</label>
                            <input type="email" id="email-input" name="email" class="form-control" value="{{ old('email') }}" placeholder="Email" required>
                            <div id="email-feedback" class="mt-1" style="display: none;"></div>
                            <span class="invalid-feedback" role="alert"><strong>Valid email address is required</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">Password</label>
                            <div class="position-relative">
                                <input type="password" class="form-control" placeholder="Password" name="password" required minlength="6">
                                <i class="password-toggle las la-2x la-eye"></i>
                            </div>
                            <div class="text-right mt-1">
                                <span class="fs-12 fw-400 text-gray-dark">Password must contain at least 6 characters</span>
                            </div>
                            <span class="invalid-feedback" role="alert"><strong>Password is required (minimum 6 characters)</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="required-field">Confirm Password</label>
                            <div class="position-relative">
                                <input type="password" class="form-control" placeholder="Confirm Password" name="password_confirmation" required>
                                <i class="password-toggle las la-2x la-eye"></i>
                            </div>
                            <span class="invalid-feedback" role="alert"><strong>Please confirm your password</strong></span>
                        </div>
                        
                        <!-- Recaptcha -->
                        @if(get_setting('google_recaptcha') == 1)
                            <div class="mb-3">
                                <div id="recaptcha" class="g-recaptcha" data-sitekey="{{ env('CAPTCHA_KEY') }}" data-callback="recaptchaVerified"></div>
                                <div id="recaptcha_message" class="text-danger mt-1 mb-2"></div>
                                <span class="invalid-feedback" role="alert"><strong>Please complete the recaptcha</strong></span>
                            </div>
                        @endif

                        <!-- Submit Button -->
                        <div class="mb-4 mt-4">
                            <button type="submit" id="submit_button" class="btn btn-primary btn-block fw-600 fs-20">Register Now</button>
                        </div>  
                    </div>
                </div>
            </form>
        </div>
    </div>
    <!-- Brand Partner end   -->

  


@endsection


@section('script')
 @include('auth/seller_register/inc/brand/js_validation');
@endsection