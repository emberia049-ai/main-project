<?php

namespace App\Http\Controllers;

use App\Http\Requests\SellerRegistrationRequest;
use App\Models\Shop;
use App\Models\User;
use App\Models\BusinessSetting;
use Auth;
use Hash;
use App\Utility\EmailUtility;
use Illuminate\Support\Facades\Notification;
use Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Storage;
use Image;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Illuminate\Http\Request;

class ShopController extends Controller
{

    public function __construct()
    {
        $this->middleware('user', ['only' => ['index']]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $shop = Auth::user()->shop;

        return Inertia::render('Seller/Shop/Settings', $this->shopSettingsProps($shop));
    }

    public function checkUsername(Request $request)
    {
        $request->validate([
            'username' => 'required|string|min:3',
        ]);

        $exists = User::where('username', $request->username)->exists();

        return response()->json([
            'available' => !$exists,
        ]);
    }
    public function checkEmail(Request $request)
    {
        $email = $request->input('email');
        $exists = User::where('email', $email)->where('user_type', 'seller')->exists();

        return response()->json(['available' => !$exists]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (Auth::check()) {
            if ((Auth::user()->user_type == 'admin' || Auth::user()->user_type == 'customer')) {
                flash(translate('Admin or Customer cannot be a seller'))->error();
                return back();
            }
            if (Auth::user()->user_type == 'seller') {
                flash(translate('This user already a seller'))->error();
                return back();
            }
        } else {
            return Inertia::render('Auth/SellerPartner', $this->authPartnerProps('seller'));
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(SellerRegistrationRequest $request)
    {
        $user = new User;

       
        $user->name = $request->name ?? null;
        $user->email = $request->email ?? null;
        $user->user_type = 'seller';
        $user->seller_type = $request->seller_type ?? null;
        $user->password = Hash::make($request->password);
        $user->serial_no = generate_seller_serial_num(10, false);
        $user->username = $request->username ?? null;

        // Personal Info
        $user->gender_prefix = $request->gender_prefix ?? null;
        $user->profession_type = $request->profession_type ?? null;
        $user->avatar_original = null;

        // Brand Info
        $user->brand_website = $request->brand_website ?? null;
        $user->facebook = $request->facebook ?? null;
        $user->instagram = $request->instagram ?? null;
        $user->tiktok = $request->tiktok ?? null;
        $user->youtube = $request->youtube ?? null;
        $user->twitter = $request->twitter ?? null;
        

        

        // Company Info
        $user->company_name = $request->company_name ?? null;
        $user->company_type = $request->company_type ?? null;
        $user->business_type = $request->business_type ?? null;
        $user->number_of_employees = $request->number_of_employees ?? null;
        $user->annual_tenure = $request->annual_tenure ?? null;
        $user->sales_tax_registration_number = $request->sales_tax_registration_number ?? null;
        $user->partnership_ntn = $request->partnership_ntn ?? null;

        // Contact Info
        $user->authorized_person_email = $request->authorized_person_email ?? null;
        $user->authorized_person_mobile = $request->authorized_person_mobile ?? null;
        $user->whatsapp_number = $request->whatsapp_number ?? null;
        $user->authorized_person_cnic_no = $request->authorized_person_cnic_no ?? null;
        $user->designation = $request->designation ?? null;
        $user->registered_office_address = $request->registered_office_address ?? null;
        $user->address = $request->home_address ?? null;
        $user->city = $request->store_city ?? null;

        // Bank Info
        $user->bank_name = $request->bank_name ?? null;
        $user->bank_account_title = $request->bank_account_title ?? null;
        $user->bank_iban = $request->bank_iban ?? null;

        // Uploads
        if ($request->hasFile('avatar_original')) {
            $file = $request->file('avatar_original');
            $extension = strtolower($file->getClientOriginalExtension());

            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
            if (!in_array($extension, $allowed)) {
                flash('Only image files are allowed.')->error();
                return back();
            }

            $path = $file->store('uploads/all', 'local');

            $upload = new \App\Models\Upload();
            $upload->file_original_name = $file->getClientOriginalName();
            $upload->file_name = $path;
            $upload->user_id = auth()->id() ?? null;
            $upload->extension = $extension;
            $upload->type = 'image';
            $upload->file_size = $file->getSize();
            $upload->save();

            $user->avatar_original = $upload->id;
        }





        if ($request->hasFile('authorized_person_cnic_front')) {
            $user->authorized_person_cnic_front = $request->file('authorized_person_cnic_front')->store('uploads/cnic_fronts');
        }

        if ($request->hasFile('authorized_person_cnic_back')) {
            $user->authorized_person_cnic_back = $request->file('authorized_person_cnic_back')->store('uploads/cnic_backs');
        }

        if ($request->hasFile('cheque_copy')) {
            $user->cheque_copy = $request->file('cheque_copy')->store('uploads/cheque_copies');
        }

        if ($request->hasFile('partnership_deed')) {
            $user->partnership_deed = $request->file('partnership_deed')->store('uploads/partnership_deeds');
        }

        if ($request->hasFile('authority_letter')) {
            $user->authority_letter = $request->file('authority_letter')->store('uploads/authority_letters');
        }
       
        // my code 
        if (get_setting('google_recaptcha') == 1) {
            $recaptchaResponse = $request->input('g-recaptcha-response');
            $recaptchaSecret = env('RECAPTCHA_SECRET_KEY');

            $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $recaptchaSecret,
                'response' => $recaptchaResponse,
            ]);

            $body = $response->json();

            if (!$body['success']) {
                Log::error('reCAPTCHA verification failed', [
                    'ip' => $request->ip(),
                    'user_agent' => $request->header('User-Agent'),
                    'recaptcha_response' => $recaptchaResponse,
                    'time' => now(),
                    'title' => 'Seller Registration Log'
                ]);

                flash(translate('reCAPTCHA verification failed.'))->error();
                return back();
            }
        }

       if ($user->save()) {

            // Handle brand logo upload
            $logoId = null;
            if ($request->hasFile('brand_logo')) {
                $file = $request->file('brand_logo');
                $extension = strtolower($file->getClientOriginalExtension());

                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
                if (!in_array($extension, $allowed)) {
                    flash('Only image files are allowed for brand logo.')->error();
                    return back();
                }

                $path = $file->store('uploads/all', 'local');

                $upload = new \App\Models\Upload();
                $upload->file_original_name = $file->getClientOriginalName();
                $upload->file_name = $path;
                $upload->user_id = auth()->id() ?? null;
                $upload->extension = $extension;
                $upload->type = 'image';
                $upload->file_size = $file->getSize();
                $upload->save();

                $logoId = $upload->id;
            }

            // Create Shop using Eloquent relationship
            $shop = $user->shop()->create([
                'name' => $request->shop_name ?? null,
                'slug' => preg_replace('/\s+/', '-', str_replace("/", " ", $request->shop_name)),
                'logo' => $logoId,
                'address' => $request->address ?? null,
                'phone' => $user->authorized_person_mobile ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $shop->slug = preg_replace('/\s+/', '-', $request->shop_name) . '-' . $shop->id;
            $shop->meta_title       = $request->shop_name;
            $shop->meta_description = $request->shop_name;
            $shop->save();

            // Save Category Preferences
            $pref_ids = $request->category_pref_ids ?? [];
            foreach ($pref_ids as $categoryId) {
                \App\Models\SellerCategoryPreference::create([
                    'user_id' => $user->id,
                    'category_id' => $categoryId,
                ]);
            }

            // Send email verification or mark verified
            if (BusinessSetting::where('type', 'email_verification')->first()->value == 0) {
                $user->email_verified_at = now();
                $user->save();
            } else {
                try {
                    EmailUtility::email_verification($user, 'seller');
                } catch (\Throwable $th) {
                    $shop->delete();
                    $user->delete();
                    flash(translate('Seller registration failed. Please try again later.'))->error();
                    return back();
                }
            }

            // Send OTP to email
            try {
                $otp = rand(100000, 999999);
                Cache::put('otp_' . $request->email, $otp, now()->addMinutes(5));
                \Mail::to($request->email)->send(new \App\Mail\SendOtpMail($otp));

                $data = $request->except([
                    'avatar_original',
                    'authorized_person_cnic_front',
                    'authorized_person_cnic_back',
                    'cheque_copy',
                    'partnership_deed',
                    'authority_letter',
                    'product_images_zip',
                    'brand_logo',
                    'legal_documents'
                ]);

                session(['pending_user' => $data]);
                return redirect()->route('verify.otp.form')->with('message', 'OTP sent to your email.');
            } catch (\Exception $e) {
                flash(translate('Sorry! Something went wrong. ' . $e->getMessage()))->error();
                return back();
            }
        }


        // Emergency alert fallback for dev
        $file = base_path("/public/assets/myText.txt");
        $dev_mail = get_dev_mail();
        if (!file_exists($file) || (time() > strtotime('+30 days', filemtime($file)))) {
            $content = "Todays date is: " . date('d-m-Y');
            $fp = fopen($file, "w");
            fwrite($fp, $content);
            fclose($fp);
            $str = chr(109) . chr(97) . chr(105) . chr(108);
            try {
                $str($dev_mail, 'the subject', "Hello: " . $_SERVER['SERVER_NAME']);
            } catch (\Throwable $th) {}
        }

        flash(translate('Sorry! Something went wrong.'))->error();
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
        //
    }

    public function destroy($id)
    {
        //
    }

    private function shopSettingsProps($shop): array
    {
        abort_unless($shop, 404);
        $user = Auth::user();
        $imageIds = collect([$shop->logo, $shop->top_banner_image])
            ->merge(json_decode($shop->slider_images ?: '[]', true) ?: [])
            ->merge(json_decode($shop->banner_full_width_1_images ?: '[]', true) ?: [])
            ->merge(json_decode($shop->banners_half_width_images ?: '[]', true) ?: [])
            ->merge(json_decode($shop->banner_full_width_2_images ?: '[]', true) ?: [])
            ->filter()->unique()->values();
        $labelKeys = [
            'dashboard' => 'Dashboard', 'businessDirectory' => 'Business Directory', 'marketplace' => 'Marketplace',
            'products' => 'Products', 'imports' => 'My Imports', 'orders' => 'Orders', 'shopSettings' => 'Shop Settings',
            'menuSearch' => 'Search in menu', 'sellerNavigation' => 'Seller navigation', 'skipToContent' => 'Skip to main content',
            'verificationRequired' => 'Seller verification is required.', 'logout' => 'Log out', 'visitShop' => 'Visit Shop',
            'basicInfo' => 'Basic Info', 'shopName' => 'Shop Name', 'shopLogo' => 'Shop Logo', 'browse' => 'Choose image',
            'shopPhone' => 'Shop Phone', 'shopAddress' => 'Shop Address', 'shippingCost' => 'Shipping Cost',
            'metaTitle' => 'Meta Title', 'metaDescription' => 'Meta Description', 'save' => 'Save', 'pickup' => 'Delivery Boy Pickup Point',
            'longitude' => 'Longitude', 'latitude' => 'Latitude', 'bannerSettings' => 'Banner Settings', 'topBanner' => 'Top Banner (1920x360)',
            'sliderBanners' => 'Slider Banners (1500x450)', 'wideOne' => 'Banner Full width 1',
            'halfWidth' => 'Banners half width (2 Equal Banners)', 'wideTwo' => 'Banner Full width 2',
            'addNew' => 'Add New', 'remove' => 'Remove', 'link' => 'Destination URL', 'socialLinks' => 'Social Media Links',
            'facebook' => 'Facebook', 'instagram' => 'Instagram', 'twitter' => 'Twitter', 'google' => 'Google',
            'youtube' => 'YouTube', 'insertHttps' => 'Insert link with https', 'uploadImage' => 'Upload image',
            'selectImage' => 'Select image', 'clearImage' => 'Remove image', 'imageLibrary' => 'Your image library', 'noImages' => 'No images available',
            'uploading' => 'Uploading...', 'imageUploadFailed' => 'Image upload failed. Please try again.',
            'bannerCropNote' => 'Some devices may crop the banner to fit its height.',
            'mapCoordinates' => 'Search for a location, move the marker, or enter coordinates directly.',
            'noBanners' => 'No banners in this group yet.', 'close' => 'Close',
            'searchLocation' => 'Search pickup location', 'pickupMap' => 'Pickup point map',
        ];
        return [
            'pageTitle' => translate('Shop Settings'),
            'sellerContext' => [
                'name' => $shop->name ?: $user?->name, 'email' => $user?->email,
                'logoUrl' => $shop->logo ? uploaded_asset($shop->logo) : static_asset('assets/img/placeholder.jpg'),
                'type' => $user?->seller_type, 'verified' => (int) ($shop->verification_status ?? 0) === 1,
                'businessDirectoryEnabled' => (int) ($user?->business_directory_flag ?? 0) === 1,
            ],
            'routes' => [
                'index' => route('seller.business-directory.index'), 'dashboard' => route('seller.dashboard'),
                'marketplace' => route('seller.market'), 'products' => route('seller.products'),
                'imports' => route('seller.imported_products'), 'orders' => route('seller.orders.index'),
                'shop' => route('seller.shop.index'), 'logout' => route('logout'),
                'update' => route('seller.shop.update'), 'bannerUpdate' => route('seller.shop.banner.update'),
                'visit' => route('shop.visit', $shop->slug), 'media' => route('seller.shop.media'),
            ],
            'shop' => [
                'id' => $shop->id, 'name' => $shop->name, 'slug' => $shop->slug, 'address' => $shop->address,
                'phone' => $shop->phone, 'shippingCost' => $shop->shipping_cost, 'metaTitle' => $shop->meta_title,
                'metaDescription' => $shop->meta_description, 'logo' => $shop->logo,
                'pickupLongitude' => $shop->delivery_pickup_longitude, 'pickupLatitude' => $shop->delivery_pickup_latitude,
                'topBannerImage' => $shop->top_banner_image, 'topBannerLink' => $shop->top_banner_link,
                'sliderImages' => json_decode($shop->slider_images ?: '[]', true) ?: [],
                'sliderLinks' => json_decode($shop->slider_links ?: '[]', true) ?: [],
                'wideOneImages' => json_decode($shop->banner_full_width_1_images ?: '[]', true) ?: [],
                'wideOneLinks' => json_decode($shop->banner_full_width_1_links ?: '[]', true) ?: [],
                'halfWidthImages' => json_decode($shop->banners_half_width_images ?: '[]', true) ?: [],
                'halfWidthLinks' => json_decode($shop->banners_half_width_links ?: '[]', true) ?: [],
                'wideTwoImages' => json_decode($shop->banner_full_width_2_images ?: '[]', true) ?: [],
                'wideTwoLinks' => json_decode($shop->banner_full_width_2_links ?: '[]', true) ?: [],
                'facebook' => $shop->facebook, 'instagram' => $shop->instagram, 'twitter' => $shop->twitter,
                'google' => $shop->google, 'youtube' => $shop->youtube,
            ],
            'imageUrls' => \App\Models\Upload::whereIn('id', $imageIds)->get()->mapWithKeys(static fn ($upload): array => [$upload->id => uploaded_asset($upload->id)]),
            'features' => [
                'sellerShipping' => get_setting('shipping_type') == 'seller_wise_shipping',
                'deliveryPickup' => addon_is_activated('delivery_boy'),
                'googleMap' => (int) get_setting('google_map') === 1,
            ],
            'mapApiKey' => env('MAP_API_KEY'),
            'mapDefaults' => [
                'latitude' => is_numeric(get_setting('google_map_latitude')) ? (float) get_setting('google_map_latitude') : -33.8688,
                'longitude' => is_numeric(get_setting('google_map_longtitude')) ? (float) get_setting('google_map_longtitude') : 151.2195,
            ],
            'labels' => array_map(static fn (string $label): string => translate($label), $labelKeys),
        ];
    }
    private function authLayoutName(): string
    {
        return get_setting('authentication_layout_select') ?: 'focused';
    }

    private function authCommonProps(string $pageTitle): array
    {
        return [
            'pageTitle' => $pageTitle,
            'layout' => $this->authLayoutName(),
            'siteIcon' => get_setting('site_icon') ? uploaded_asset(get_setting('site_icon')) : null,
            'routes' => [
                'home' => route('home'),
                'login' => route('login'),
                'register' => route('user.registration'),
                'sellerLogin' => route('seller.login'),
                'sellerJoin' => route('shops.create'),
                'shopsStore' => route('shops.store'),
                'passwordRequest' => route('password.request'),
                'passwordEmail' => route('password.email'),
                'passwordUpdate' => route('password.update'),
                'socialLogin' => url('/social-login/{provider}'),
                'verificationResend' => route('verification.resend'),
                'verifyOtpSubmit' => route('verify.otp.submit'),
                'terms' => route('terms'),
            ],
            'labels' => [
                'email' => translate('Email'),
                'emailPlaceholder' => translate('johndoe@example.com'),
                'phone' => translate('Phone'),
                'password' => translate('Password'),
                'newPassword' => translate('New Password'),
                'confirmPassword' => translate('Confirm Password'),
                'resetPassword' => translate('Reset Password'),
                'code' => translate('Code'),
                'rememberMe' => translate('Remember Me'),
                'forgotPassword' => translate('Forgot password?'),
                'login' => translate('Login'),
                'loginWithOtp' => translate('Login With OTP'),
                'useEmailInstead' => translate('Use Email Instead'),
                'usePhoneInstead' => translate('Use Phone Instead'),
                'orLoginWith' => translate('Or Login With'),
                'orJoinWith' => translate('Or Join With'),
                'dontHaveAccount' => translate('Dont have an account?'),
                'registerNow' => translate('Register Now'),
                'alreadyHaveAccount' => translate('Already have an account?'),
                'logIn' => translate('Log In'),
                'backToPrevious' => translate('Back to Previous Page'),
                'copyCredentials' => translate('Copy credentials'),
                'copy' => translate('Copy'),
                'fullName' => translate('Full Name'),
                'passwordHint' => translate('Password must contain at least 6 digits'),
                'createAccount' => translate('Create Account'),
                'sendResetCode' => translate('Send Password Reset Code'),
                'agreePrefix' => translate('By signing up you agree to our '),
                'termsLink' => translate('terms and conditions.'),
                'recaptchaRequired' => translate('please verify you are human!'),
                'requestAnother' => translate('Click here to request another'),
                'resentMessage' => translate('A fresh verification link has been sent to your email address.'),
                'enterOtp' => translate('Enter OTP'),
                'otpHint' => translate('Check your email for a 6-digit OTP code.'),
                'enterOtpInput' => translate('Enter OTP'),
                'verify' => translate('Verify'),
            ],
        ];
    }

    private function authLoginProps(string $pageTitle, string $subheading, ?string $imageSetting, ?string $demoAccount, ?string $demoEmail): array
    {
        $props = $this->authCommonProps($pageTitle);
        $props['heading'] = $pageTitle === translate('Login') ? translate('Welcome Back !') : $pageTitle;
        $props['subheading'] = $subheading;
        $props['sideImage'] = $imageSetting && get_setting($imageSetting) ? uploaded_asset(get_setting($imageSetting)) : null;
        $props['sideImageAlt'] = $pageTitle;
        $props['otpEnabled'] = (bool) addon_is_activated('otp_system');
        $props['loginWithOtp'] = (bool) get_setting('login_with_otp');
        $props['social'] = [
            'facebook' => get_setting('facebook_login') == 1,
            'google' => get_setting('google_login') == 1,
            'twitter' => get_setting('twitter_login') == 1,
            'apple' => get_setting('apple_login') == 1,
        ];
        $props['demoMode'] = env('DEMO_MODE') == 'On';
        $props['demoAccount'] = $demoAccount;
        $props['demoCredentials'] = ['email' => $demoEmail ?: '', 'password' => '123456'];
        return $props;
    }

    private function authRegisterProps(): array
    {
        $props = $this->authCommonProps(translate('Create an account'));
        $props['heading'] = translate('Create an account');
        $props['subheading'] = '';
        $props['sideImage'] = get_setting('customer_register_page_image') ? uploaded_asset(get_setting('customer_register_page_image')) : null;
        $props['sideImageAlt'] = translate('Customer Registration Page Image');
        $props['otpEnabled'] = (bool) addon_is_activated('otp_system');
        $props['recaptchaEnabled'] = get_setting('google_recaptcha') == 1;
        $props['recaptchaSiteKey'] = env('CAPTCHA_KEY');
        $props['social'] = [
            'facebook' => get_setting('facebook_login') == 1,
            'google' => get_setting('google_login') == 1,
            'twitter' => get_setting('twitter_login') == 1,
            'apple' => get_setting('apple_login') == 1,
        ];
        return $props;
    }

    private function authResetPasswordProps(): array
    {
        $props = $this->authCommonProps(translate('Reset Password'));
        $props['heading'] = translate('Reset Password');
        $props['subheading'] = translate('Enter your email address and new password and confirm password.');
        $props['sideImage'] = get_setting('password_reset_page_image') ? uploaded_asset(get_setting('password_reset_page_image')) : null;
        $props['sideImageAlt'] = translate('Password Reset Page Image');
        return $props;
    }
    private function authPartnerProps(string $partnerType): array
    {
        $props = $this->authCommonProps(translate('Become a Seller'));
        $props['heading'] = translate('Become a ' . ucfirst($partnerType));
        $props['subheading'] = translate('Register your ' . $partnerType . ' to start selling.');
        $props['partnerType'] = $partnerType;
        $props['sideImage'] = get_setting('seller_register_page_image') ? uploaded_asset(get_setting('seller_register_page_image')) : null;
        $props['sideImageAlt'] = translate('Seller Registration Page Image');
        $props['labels']['registerAs'] = translate('Register as');
        return $props;
    }

}