<?php

namespace App\Http\Controllers\Auth;

use Cookie;
use Session;
use App\Models\Cart;
use App\Models\User;
use App\Rules\Recaptcha;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use App\Models\BusinessSetting;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\RegistersUsers;
use Inertia\Inertia;
use App\Http\Controllers\OTPVerificationController;
use App\Utility\EmailUtility;
use Cache;


class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'password_confirmation' => 'required|string|min:6|same:password',
            'g-recaptcha-response' => [
                Rule::when(get_setting('google_recaptcha') == 1, ['required', new Recaptcha()], ['sometimes'])
            ]
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
        if (filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
        }
        else {
            if (addon_is_activated('otp_system')){
                $user = User::create([
                    'name' => $data['name'],
                    'phone' => '+'.$data['country_code'].$data['phone'],
                    'password' => Hash::make($data['password']),
                    'verification_code' => rand(100000, 999999)
                ]);

                $otpController = new OTPVerificationController;
                $otpController->send_code($user);
            }
        }
        
        if(session('temp_user_id') != null){
            if(!empty(auth()->user()) ){
                
                if(auth()->user()->user_type == 'customer'){
                    Cart::where('temp_user_id', session('temp_user_id'))
                    ->update(
                        [
                            'user_id' => auth()->user()->id,
                            'temp_user_id' => null
                        ]
                    );
                }
                else {
                    Cart::where('temp_user_id', session('temp_user_id'))->delete();
                }
                Session::forget('temp_user_id');
            }
        }

        if(Cookie::has('referral_code')){
            $referral_code = Cookie::get('referral_code');
            $referred_by_user = User::where('referral_code', $referral_code)->first();
            if($referred_by_user != null){
                $user->referred_by = $referred_by_user->id;
                $user->save();
            }
        }

        return $user;
    }

    public function register(Request $request)
    {
       
        if (filter_var($request->email, FILTER_VALIDATE_EMAIL)) {
            if(User::where('email', $request->email)->first() != null){
                flash(translate('Email or Phone already exists.'));
                return back();
            }
        }
        elseif (User::where('phone', '+'.$request->country_code.$request->phone)->first() != null) {
            flash(translate('Phone already exists.'));
            return back();
        }

        $this->validator($request->all())->validate();

        $user = $this->create($request->all());

        $this->guard()->login($user);

        if($user->email != null){
            if(BusinessSetting::where('type', 'email_verification')->first()->value != 1){
                $user->email_verified_at = date('Y-m-d H:m:s');
                $user->save();
                offerUserWelcomeCoupon();
                flash(translate('Registration successful.'))->success();
            }
            else {
                try {
                    EmailUtility::email_verification($user, 'customer');
                    flash(translate('Registration successful. Please verify your email.'))->success();
                } catch (\Throwable $e) {
                    dd($e);
                    $user->delete();
                    flash(translate('Registration failed. Please try again later.'))->error();
                }
            }

            // Account Opening Email to customer
            if ( $user != null && (get_email_template_data('registration_email_to_customer', 'status') == 1)) {
                try {
                    EmailUtility::customer_registration_email('registration_email_to_customer', $user, null);
                } catch (\Exception $e) {}
            }
        }

        // customer Account Opening Email to Admin
        if ( $user != null && (get_email_template_data('customer_reg_email_to_admin', 'status') == 1)) {
            try {
                EmailUtility::customer_registration_email('customer_reg_email_to_admin', $user, null);
            } catch (\Exception $e) {}
        }

        return $this->registered($request, $user)
            ?: redirect($this->redirectPath());
    }

    protected function registered(Request $request, $user)
    {
        if ($user->email == null) {
            return redirect()->route('verification');
        }elseif(session('link') != null){
            return redirect(session('link'));
        }else {
            return redirect()->route('home');
        }
    }
    public function register_brand_partner(Request $request){

        return  Inertia::render('Auth/SellerPartner', $this->authPartnerProps('brand'));
    }
    public function register_store_partner(Request $request){

        return  Inertia::render('Auth/SellerPartner', $this->authPartnerProps('store'));
    }
    public function register_seller_partner(Request $request){

        return  Inertia::render('Auth/SellerPartner', $this->authPartnerProps('seller')); 
    }
    public function showOtpForm()
    {
        return Inertia::render('Auth/SellerOtpForm', $this->authOtpProps());
    }

    public function verifyOtp(Request $request)
    {
        $request->validate(['otp' => 'required|digits:6']);

        $cachedOtp = Cache::get('otp_'.$request->session()->get('pending_user.email'));

        if ($request->otp == $cachedOtp) {
            $data = session('pending_user');

            // Now save user to DB
            $user = User::where('email', $data['email'])->where('user_type', 'seller')->first();
            // $user->password = Hash::make($data['password']);
            $user->email_verified_at = date('Y-m-d H:m:s');
            if ($user->shop) {
                $user->shop->verification_status = 1;
                $user->shop->save();
            }
            $user->verification_code = $request->otp;
            $user->save();


            // Account Opening Email to Seller
            if ((get_email_template_data('registration_email_to_seller', 'status') == 1)) {
                try {
                    EmailUtility::selelr_registration_email('registration_email_to_seller', $user, null);
                } catch (\Exception $e) {}
            }

            // Seller Account Opening Email to Admin
            if ((get_email_template_data('seller_reg_email_to_admin', 'status') == 1)) {
                try {
                    EmailUtility::selelr_registration_email('seller_reg_email_to_admin', $user, null);
                } catch (\Exception $e) {}
            }



            session()->forget('pending_user');
            Cache::forget('otp_'.$data['email']);

            // Optionally auto-login
            Auth::login($user);

            return redirect('/seller/dashboard')->with('success', 'Registration complete!');
        } else {
            return back()->withErrors(['otp' => 'Invalid OTP. Please try again.']);
        }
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
    /**
     * Show the application registration form (trait override).
     *
     * @return \Inertia\Response
     */
    public function showRegistrationForm()
    {
        return Inertia::render('Auth/Register', $this->authRegisterProps());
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

    private function authOtpProps(): array
    {
        $props = $this->authCommonProps(translate('Verify OTP'));
        $props['labels']['enterOtp'] = translate('Enter OTP');
        $props['labels']['otpHint'] = translate('Check your email for a 6-digit OTP code.');
        $props['labels']['enterOtpInput'] = translate('Enter OTP');
        $props['labels']['verify'] = translate('Verify');
        return $props;
    }

}