 
 @extends('frontend.layouts.app')

 @section('content')
 
    @include('auth/seller_register/inc/seller/style_validation');
     
     <!-- seller partner start   -->
     <div class="container min-vh-100 d-flex justify-content-center align-items-center">
        <div class="col-12 col-md-10 col-lg-8 col-xl-6 p-4 p-lg-5 border rounded shadow-sm bg-white mt-5 mb-5">
            <form id="reg-form" class="form-default row justify-content-center my-4" novalidate role="form" action="{{ route('shops.store') }}" enctype="multipart/form-data" method="POST">
                @csrf
                <input type="hidden" name="seller_type" id="seller_type" value="seller_partner">

                <h3 align="center">Register as Seller Partner</h3>
                <p align="center">Follow our terms and conditions</p>
                <br><br>
                
                <ul class="nav nav-tabs d-none" id="myTabs">
                    <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab1"><h6>Store Info</h6></a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab2"><h6>Contact Info</h6></a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab3"><h6>Company Info</h6></a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab4"><h6>Product Info</h6></a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab5"><h6>Personal Info</h6></a></li>
                </ul>
                
                <div class="tab-content mt-3">
                    <!-- Tab 1: Store Information -->
                    <div id="tab1" class="tab-pane show active">
                        <h4 align="center">Store Information</h4>
                        <br>
                        <div class="form-group mb-3">
                            <label>Store Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" value="{{ old('shop_name') }}" placeholder="Store Name" name="shop_name" required>
                            <span class="invalid-feedback" role="alert"><strong>This field is required</strong></span>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Store City <span class="text-danger">*</span></label>
                            <select class="form-control" id="city" name="city" required>
                                <option value="">Select City</option>
                                @php
                                    $cities = \App\Models\City::where('state_id', 2728)->where('status', 1)->get();
                                @endphp
                                @foreach($cities as $city)
                                    <option value="{{ strtolower(str_replace(' ', '-', $city->name )) }}" {{ old('city') == strtolower(str_replace(' ', '-', $city->name )) ? 'selected' : '' }}>{{ $city->name }}</option>
                                @endforeach
                            </select>
                            <span class="invalid-feedback" role="alert"><strong>This field is required</strong></span>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Store Address/Area <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" value="{{ old('address') }}" placeholder="Area" name="address" required>
                            <span class="invalid-feedback" role="alert"><strong>This field is required</strong></span>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button class=" btn-primary next-tab rounded-pill px-3 py-1" type="button" data-next-tab="tab2">Next</button>
                        </div>
                    </div>
                    
                    <!-- Tab 2: Business Details -->
                    <div id="tab2" class="tab-pane">
                        <h4 align="center">Business Details</h4>
                        <br>
                        <div class="mb-3">
                            <label class="form-label">Company Name</label>
                            <input type="text" name="company_name" class="form-control" value="{{ old('company_name') }}" placeholder="Company Name">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Company Type</label>
                            <select class="form-control" id="company_type" name="company_type">
                                <option value="">- Select -</option>
                                <option value="Sole Proprietorship" {{ old('company_type') == 'Sole Proprietorship' ? 'selected' : '' }}>Sole Proprietorship</option>
                                <option value="Partnership" {{ old('company_type') == 'Partnership' ? 'selected' : '' }}>Partnership</option>
                                <option value="Private Limited" {{ old('company_type') == 'Private Limited' ? 'selected' : '' }}>Private Limited</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Upload Legal Documents</label>
                            <input type="file" name="partnership_deed" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Business Type</label>
                            <select class="form-control" id="business_type" name="business_type">
                                <option value="">- Select -</option>
                                <option value="Manufacturer" {{ old('business_type') == 'Manufacturer' ? 'selected' : '' }}>Manufacturer</option>
                                <option value="Importer" {{ old('business_type') == 'Importer' ? 'selected' : '' }}>Importer</option>
                                <option value="Exporter" {{ old('business_type') == 'Exporter' ? 'selected' : '' }}>Exporter</option>
                                <option value="Wholeseller" {{ old('business_type') == 'Wholeseller' ? 'selected' : '' }}>Wholeseller</option>
                                <option value="Distributor" {{ old('business_type') == 'Distributor' ? 'selected' : '' }}>Distributor</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Number of Employees</label>
                            <select class="form-control" id="number_of_employees" name="number_of_employees">
                                <option value="">- Select -</option>
                                <option value="1-20" {{ old('number_of_employees') == '1-20' ? 'selected' : '' }}>1-20</option>
                                <option value="20-50" {{ old('number_of_employees') == '20-50' ? 'selected' : '' }}>20-50</option>
                                <option value="50-100" {{ old('number_of_employees') == '50-100' ? 'selected' : '' }}>50-100</option>
                                <option value="100-500" {{ old('number_of_employees') == '100-500' ? 'selected' : '' }}>100-500</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Annual Tenure</label>
                            <select class="form-control" id="annual_tenure" name="annual_tenure">
                                <option value="">- Select -</option>
                                <option value="PKR 500,000 - 1,000,000" {{ old('annual_tenure') == 'PKR 500,000 - 1,000,000' ? 'selected' : '' }}>PKR 500,000 - 1,000,000</option>
                                <option value="PKR 5,000,000 - 10,000,000" {{ old('annual_tenure') == 'PKR 5,000,000 - 10,000,000' ? 'selected' : '' }}>PKR 5,000,000 - 10,000,000</option>
                                <option value="PKR 50,000,000 - 100,000,000" {{ old('annual_tenure') == 'PKR 50,000,000 - 100,000,000' ? 'selected' : '' }}>PKR 50,000,000 - 100,000,000</option>
                                <option value="PKR 100,000,000 or above" {{ old('annual_tenure') == 'PKR 100,000,000 or above' ? 'selected' : '' }}>PKR 100,000,000 or above</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Sales Tax Registration Number</label>
                            <input type="text" name="sales_tax_registration_number" class="form-control" value="{{ old('sales_tax_registration_number') }}" placeholder="Sales Tax Registration Number">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Business NTN No.</label>
                            <input type="text" name="partnership_ntn" id="partnership_ntn" class="form-control" value="{{ old('partnership_ntn') }}" placeholder="Business NTN No.">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Copy of Cheque</label>
                            <input type="file" name="cheque_copy" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Authority Letter</label>
                            <input type="file" name="authority_letter" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Choose Category Preferences (Upto 3) <span class="text-danger">*</span></label>
                            <div class="row">
                                @foreach(\App\Models\Category::where('level', 0)->get() as $category)
                                    <div class="col-md-3 col-sm-6 mt-2">
                                        <div class="category_pref_box h-100 w-100 border rounded-2 p-2 d-flex flex-column align-items-center justify-content-center">
                                            <img src="{{ uploaded_asset($category->icon) }}" class="bg-white p-1 rounded-circle border-1 border" style="width: 35px;height: auto;aspect-ratio: 1 / 1;">
                                            <label class="form-label text-center">{{ $category->name }}</label>
                                            <input type="checkbox" class="form-check form-check-input category-checkbox" name="category_pref_ids[]" value="{{ $category->id }}" {{ is_array(old('category_pref_ids')) && in_array($category->id, old('category_pref_ids')) ? 'checked' : '' }}>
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
                    
                    <!-- Tab 3: Product Details -->
                    <div id="tab3" class="tab-pane">
                        <h4 align="center">Product Details</h4>
                        <br>
                        <div class="form-group mb-3">
                            <label>Brand Name</label>
                            <input type="text" name="brand_name" class="form-control" value="{{ old('brand_name') }}" placeholder="Brand Name">
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Brand Logo</label>
                            <input type="file" name="brand_logo" class="form-control">
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Brand Description</label>
                            <textarea name="brand_description" class="form-control" placeholder="Tell us about your brand/product...">{{ old('brand_description') }}</textarea>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Website URL</label>
                            <input type="url" name="website" class="form-control" value="{{ old('website') }}" placeholder="Enter Your Website URL">
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Social Links</label>
                            <textarea name="social_links" class="form-control" placeholder="Enter Brand Social Links">{{ old('social_links') }}</textarea>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Upload Product Images (ZIP)</label>
                            <input type="file" name="product_images_zip" class="form-control" accept=".zip">
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <button class=" btn-secondary prev-tab rounded-pill px-3 py-1" type="button" data-prev-tab="tab2">Previous</button>
                            <button class=" btn-primary next-tab rounded-pill px-3 py-1" type="button" data-next-tab="tab4">Next</button>
                        </div>
                    </div>
                    
                    <!-- Tab 4: Contact Information -->
                    <div id="tab4" class="tab-pane">
                        <h4 align="center">Contact Information</h4>
                        <br>
                        <div class="mb-3">
                            <label class="form-label">Designation</label>
                            <input type="text" name="designation" class="form-control" value="{{ old('designation') }}" placeholder="Designation">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Authorized Person Mobile</label>
                            <input type="text" name="authorized_person_mobile" class="form-control" value="{{ old('authorized_person_mobile') }}" placeholder="Authorized Person Mobile">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Whatsapp Number</label>
                            <input type="text" name="authorized_person_whatsapp" class="form-control" value="{{ old('authorized_person_whatsapp') }}" placeholder="Whatsapp Number">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Authorized Person CNIC No</label>
                            <input type="text" name="authorized_person_cnic_no" class="form-control" value="{{ old('authorized_person_cnic_no') }}" placeholder="Authorized Person CNIC No">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">CNIC Front</label>
                            <input type="file" name="authorized_person_cnic_front" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">CNIC Back</label>
                            <input type="file" name="authorized_person_cnic_back" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Registered Office Address</label>
                            <textarea name="registered_office_address" class="form-control">{{ old('registered_office_address') }}</textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Home Address</label>
                            <textarea name="home_address" class="form-control">{{ old('home_address') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-between">
                            <button class=" btn-secondary prev-tab rounded-pill px-3 py-1" type="button" data-prev-tab="tab3">Previous</button>
                            <button class=" btn-primary next-tab rounded-pill px-3 py-1" type="button" data-next-tab="tab5">Next</button>
                        </div>
                    </div>
                    
                    <!-- Tab 5: Personal Info -->
                    <div id="tab5" class="tab-pane">
                        <h4 align="center">Personal Info</h4>
                        <br>
                        <div class="row mb-3">
                            <div class="col-3">
                                <div class="form-group">
                                    <label class="form-label">Prefix</label>
                                    <select class="form-control" name="gender_prefix">
                                        <option value="Mr" {{ old('gender_prefix') == 'Mr' ? 'selected' : '' }}>Mr</option>
                                        <option value="Mrs" {{ old('gender_prefix') == 'Mrs' ? 'selected' : '' }}>Mrs</option>
                                        <option value="Miss" {{ old('gender_prefix') == 'Miss' ? 'selected' : '' }}>Miss</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-9">
                                <div class="form-group">
                                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" value="{{ old('name') }}" placeholder="Full Name" name="name" required>
                                    <span class="invalid-feedback" role="alert"><strong>This field is required</strong></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Profile Image <span class="text-danger">*</span></label>
                            <input type="file" name="avatar_original" class="form-control" required accept="image/*">
                            <span class="invalid-feedback" role="alert"><strong>This field is required</strong></span>
                        </div>
                        
                        <div class="form-group mb-3 position-relative">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" id="username-input" class="form-control" value="{{ old('username') }}" placeholder="Username" required>
                            <div id="username-feedback" class="mt-1 small fw-bold" style="display: none;"></div>
                            <span class="invalid-feedback" role="alert"><strong>This field is required</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" id="email-input" name="email" class="form-control" value="{{ old('email') }}" placeholder="Email" required>
                            <span class="invalid-feedback" role="alert"><strong>This field is required</strong></span>
                            <div id="email-feedback" class="mt-1" style="display: none;"></div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label">Password <span class="text-danger">*</span></label>
                            <div class="position-relative">
                                <input type="password" class="form-control" placeholder="Password" name="password" required>
                                <i class="password-toggle las la-2x la-eye"></i>
                            </div>
                            <div class="text-right mt-1">
                                <span class="fs-12 fw-400 text-gray-dark">Password must contain at least 6 digits</span>
                            </div>
                            <span class="invalid-feedback" role="alert"><strong>This field is required</strong></span>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                            <div class="position-relative">
                                <input type="password" class="form-control" placeholder="Confirm Password" name="password_confirmation" required>
                                <i class="password-toggle las la-2x la-eye"></i>
                            </div>
                            <span class="invalid-feedback" role="alert"><strong>This field is required</strong></span>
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
     <!-- seller partner end   -->
    
<!-- Add this JavaScript code before your existing script -->

 
 
 @endsection
 
 @section('script')
    @include('auth/seller_register/inc/seller/js_validation');
 @endsection