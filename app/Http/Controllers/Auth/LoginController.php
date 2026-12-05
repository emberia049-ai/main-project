<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Inertia\Inertia;
use GeneaLabs\LaravelSocialiter\Facades\Socialiter;
use Socialite;
use App\Models\User;
use App\Models\Customer;
use App\Models\Cart;
use App\Services\SocialRevoke;
use App\Utility\EmailUtility;
use Session;
use Illuminate\Http\Request;
use CoreComponentRepository;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;
use Storage;
use Illuminate\Support\Facades\Hash;
use Auth;
class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    /*protected $redirectTo = '/';*/


    /**
     * Redirect the user to the Google authentication page.
     *
     * @return \Illuminate\Http\Response
     */
     
     
    public function login(Request $request)
    {
        // Validate the incoming request (allows email, username, or phone)
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);
        
        $identifier = $request->email;
        $user = User::where('email', $identifier)->first();
        if (!$user) {
            $schema = (new User)->getConnection()->getSchemaBuilder();
            foreach (['username', 'phone'] as $column) {
                if ($schema->hasColumn('users', $column)) {
                    $user = User::where($column, $identifier)->first();
                    if ($user) {
                        break;
                    }
                }
            }
        }
        $user_type = $user ? $user->user_type : ($request->input('user_type') ?: 'customer');
    
        // Check if the user exists and verify the password
        if ($user && Hash::check($request->password, $user->password)) {
            // Log the user in
            Auth::login($user, (bool) $request->remember);

            // dd(session('temp_user_id'));
            if (session()->has('temp_user_id')) {
                Cart::where('temp_user_id', session('temp_user_id'))
                    ->update([
                        'user_id' => $user->id,
                        'temp_user_id' => null
                    ]);
        
                Session::forget('temp_user_id');
            }
            
            // dd(session('temp_user_id'));
            // Redirect based on user type
            if ($user_type == 'admin' || $user_type == 'staff') {
                try {
                    if (!app()->environment('local')) {
                        CoreComponentRepository::instantiateShopRepository();
                    }
                } catch (\Throwable $e) {}
                $targetUrl = route('admin.dashboard');
                if ($request->header('X-Inertia')) {
                    return response('', 409)->header('X-Inertia-Location', $targetUrl);
                }
                return redirect()->to($targetUrl);
            } elseif ($user_type == 'seller') {
                return redirect()->route('seller.dashboard');
            } elseif ($user_type == 'customer') {
                return redirect()->intended(route('checkout.shipping_info')); // Adjust this route as needed
            }
            return redirect()->route('home');
        } 
        
        $error = 'Invalid login credentials';
        if (!$user) {
            $error = 'No account found with this email or username';
            flash(translate($error))->error();
            return back()->withErrors(['email' => translate($error)]);
        } else {
            $error = 'The password you entered is incorrect';
            flash(translate($error))->error();
            return back()->withErrors(['password' => translate($error)]);
        }
    }

    public function redirectToProvider($provider)
    {
        if (request()->get('query') == 'mobile_app') {
            request()->session()->put('login_from', 'mobile_app');
        }
        if ($provider == 'apple') {
            return Socialite::driver("sign-in-with-apple")
                ->scopes(["name", "email"])
                ->redirect();
        }
        return Socialite::driver($provider)->redirect();
    }

    public function handleAppleCallback(Request $request)
    {
        try {
            $user = Socialite::driver("sign-in-with-apple")->user();
        } catch (\Exception $e) {
            flash(translate("Something Went wrong. Please try again."))->error();
            return redirect()->route('user.login');
        }
        //check if provider_id exist
        $existingUserByProviderId = User::where('provider_id', $user->id)->first();

        if ($existingUserByProviderId) {
            $existingUserByProviderId->access_token = $user->token;
            $existingUserByProviderId->refresh_token = $user->refreshToken;
            if (!isset($user->user['is_private_email'])) {
                $existingUserByProviderId->email = $user->email;
            }
            $existingUserByProviderId->save();
            //proceed to login
            auth()->login($existingUserByProviderId, true);
        } else {
            //check if email exist
            $existing_or_new_user = User::firstOrNew([
                'email' => $user->email
            ]);
            $existing_or_new_user->provider_id = $user->id;
            $existing_or_new_user->access_token = $user->token;
            $existing_or_new_user->refresh_token = $user->refreshToken;
            $existing_or_new_user->provider = 'apple';
            if (!$existing_or_new_user->exists) {
                $existing_or_new_user->name = 'Apple User';
                if ($user->name) {
                    $existing_or_new_user->name = $user->name;
                }
                $existing_or_new_user->email = $user->email;
                $existing_or_new_user->email_verified_at = date('Y-m-d H:m:s');
            }
            $existing_or_new_user->save();

            auth()->login($existing_or_new_user, true);
        }

        if (session('temp_user_id') != null) {
            Cart::where('user_id', auth()->user()->id)->delete(); // If previous data is available for this user, delete first
            Cart::where('temp_user_id', session('temp_user_id'))
                ->update([
                    'user_id' => auth()->user()->id,
                    'temp_user_id' => null
                ]);

            Session::forget('temp_user_id');
        }

        if (session('link') != null) {
            return redirect(session('link'));
        } else {
            if (auth()->user()->user_type == 'seller') {
                return redirect()->route('seller.dashboard');
            }
            return redirect()->route('dashboard');
        }
    }
    /**
     * Obtain the user information from Google.
     *
     * @return \Illuminate\Http\Response
     */
    public function handleProviderCallback(Request $request, $provider)
    {
        if (session('login_from') == 'mobile_app') {
            return $this->mobileHandleProviderCallback($request, $provider);
        }
        try {
            if ($provider == 'twitter') {
                $user = Socialite::driver('twitter')->user();
            } else {
                $user = Socialite::driver($provider)->stateless()->user();
            }
        } catch (\Exception $e) {
            flash(translate("Something Went wrong. Please try again."))->error();
            return redirect()->route('user.login');
        }

        //check if provider_id exist
        $existingUserByProviderId = User::where('provider_id', $user->id)->where('user_type', 'customer')->first();

        if ($existingUserByProviderId) {
            $existingUserByProviderId->access_token = $user->token;
            $existingUserByProviderId->save();
            //proceed to login
            auth()->login($existingUserByProviderId, true);
        } else {
            //check if email exist
            $existingUser = User::where('email', '!=', null)->where('email', $user->email)->where('user_type', 'customer')->first();

            if ($existingUser) {
                //update provider_id
                $existing_User = $existingUser;
                $existing_User->provider_id = $user->id;
                $existing_User->provider = $provider;
                $existing_User->access_token = $user->token;
                $existing_User->save();

                //proceed to login
                auth()->login($existing_User, true);
            } else {
                //create a new user
                $newUser = new User;
                $newUser->name = $user->name;
                $newUser->email = $user->email;
                $newUser->email_verified_at = date('Y-m-d Hms');
                $newUser->provider_id = $user->id;
                $newUser->provider = $provider;
                $newUser->access_token = $user->token;
                $newUser->save();
                //proceed to login
                auth()->login($newUser, true);

                // customer Account Opening Email to Admin
                if ((get_email_template_data('customer_reg_email_to_admin', 'status') == 1)) {
                    try {
                        EmailUtility::customer_registration_email('customer_reg_email_to_admin', $newUser, null);
                    } catch (\Exception $e) {}
                }
            }
        }

        if (session('temp_user_id') != null) {
            // Deleting cart data if the user has already cart data.
            Cart::where('user_id', auth()->user()->id)->delete();

            Cart::where('temp_user_id', session('temp_user_id'))
                ->update([
                    'user_id' => auth()->user()->id,
                    'temp_user_id' => null
                ]);

            Session::forget('temp_user_id');
        }

        if (session('link') != null) {
            return redirect(session('link'));
        } else {
            if (auth()->user()->user_type == 'seller') {
                return redirect()->route('seller.dashboard');
            }
            return redirect()->route('checkout.shipping_info'); // Adjust this route as needed
        }
    }

    public function mobileHandleProviderCallback($request, $provider)
    {
        $return_provider = '';
        $result = false;
        if ($provider) {
            $return_provider = $provider;
            $result = true;
        }
        return response()->json([
            'result' => $result,
            'provider' => $return_provider
        ]);
    }

    /**
     * Validate the user login request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function validateLogin(Request $request)
    {
        $request->validate([
            'email'    => 'required_without:phone',
            'phone'    => 'required_without:email',
            'password' => 'required|string',
        ]);
    }

    /**
     * Get the needed authorization credentials from the request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    protected function credentials(Request $request)
    {
        if ($request->get('phone') != null) {
            return ['phone' => "+{$request['country_code']}{$request['phone']}", 'password' => $request->get('password')];
        } elseif ($request->get('email') != null) {
            return $request->only($this->username(), 'password');
        }
    }

    /**
     * Check user's role and redirect user based on their role
     * @return
     */
    public function authenticated()
    {
       

        if (auth()->user()->user_type == 'admin' || auth()->user()->user_type == 'staff') {
            CoreComponentRepository::instantiateShopRepository();
            return redirect()->route('admin.dashboard');
        } elseif (auth()->user()->user_type == 'seller') {
            return redirect()->route('seller.dashboard');
        } else {

            if (session('link') != null) {
                return redirect(session('link'));
            } else {
                return redirect()->route('checkout.shipping_info');
            }
        }
    }

    /**
     * Get the failed login response instance.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function sendFailedLoginResponse(Request $request)
    {
        flash(translate('Invalid login credentials'))->error();
        return back();
    }

    /**
     * Log the user out of the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function logout(Request $request)
    {
        if (auth()->user() != null && (auth()->user()->user_type == 'admin' || auth()->user()->user_type == 'staff')) {
            $redirect_route = 'login';
        } else {
            $redirect_route = 'home';
        }
        Session::forget('temp_user_id');
        $this->guard()->logout();
       

        $request->session()->invalidate();

        return $this->loggedOut($request) ?: redirect()->route($redirect_route);
    }

    public function account_deletion(Request $request)
    {

        $redirect_route = 'home';

        if (auth()->user()) {
            Cart::where('user_id', auth()->user()->id)->delete();
        }

        // if (auth()->user()->provider) {
        //     $social_revoke =  new SocialRevoke;
        //     $revoke_output = $social_revoke->apply(auth()->user()->provider);

        //     if ($revoke_output) {
        //     }
        // }

        $auth_user = auth()->user();

        // user images delete from database and file storage
        $uploads = $auth_user->uploads;
        if ($uploads) {
            foreach ($uploads as $upload) {
                if (env('FILESYSTEM_DRIVER') == 's3') {
                    Storage::disk('s3')->delete($upload->file_name);
                    if (file_exists(public_path() . '/' . $upload->file_name)) {
                        unlink(public_path() . '/' . $upload->file_name);
                        $upload->delete();
                    }
                } else {
                    unlink(public_path() . '/' . $upload->file_name);
                    $upload->delete();
                }
            }
        }

        $auth_user->customer_products()->delete();

        User::destroy(auth()->user()->id);

        auth()->guard()->logout();
        $request->session()->invalidate();

        flash(translate("Your account deletion successfully done."))->success();
        return redirect()->route($redirect_route);
    }

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except(['logout', 'account_deletion']);
    }

    public function handle_demo_login()
    {
        return Inertia::render('Auth/DemoLogin', [
            'pageTitle' => translate('Demo Login'),
            'links' => [
                ['label' => translate('Login as Customer'), 'href' => 'https://demo.activeitzone.com/ecommerce/users/login'],
                ['label' => translate('Login as Admin'), 'href' => 'https://demo.activeitzone.com/ecommerce/login'],
                ['label' => translate('Login as Seller'), 'href' => 'https://demo.activeitzone.com/ecommerce/seller/login'],
                ['label' => translate('Login as Delivery Boy'), 'href' => 'https://demo.activeitzone.com/ecommerce/deliveryboy/login'],
            ],
            'appLinks' => [
                ['label' => translate('Customer Mobile App'), 'href' => 'https://codecanyon.net/item/active-ecommerce-flutter-app/31466365'],
                ['label' => translate('Seller’s Mobile App'), 'href' => 'https://codecanyon.net/item/active-ecommerce-seller-app/38842276'],
                ['label' => translate('Delivery Boy Mobile App'), 'href' => 'https://codecanyon.net/item/active-ecommerce-delivery-boy-flutter-app/32173746'],
            ],
            'labels' => [
                'demoNote' => translate('The above links of Login will forward you to main demo.'),
                'mobileApps' => translate('Mobile Apps for NSD SOFT eCommerce'),
                'socialLinks' => [
                    ['label' => 'Docs', 'href' => '#'],
                    ['label' => 'Tutorial', 'href' => 'https://www.youtube.com/watch?v=FFjausSYe3M'],
                    ['label' => 'Promo', 'href' => 'https://www.youtube.com/watch?v=zW6FwRsaxDk'],
                ],
            ],
        ]);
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
                'email' => translate('Email or Username'),
                'emailPlaceholder' => translate('admin@bighouz.com or username'),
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
                'dontHaveAccount' => translate("Don't have an account?"),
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
        $props['heading'] = $pageTitle === translate('Login') ? translate('Welcome Back') : $pageTitle;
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
     * Show the application's login form (trait override).
     *
     * @return \Inertia\Response
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        return Inertia::render('Auth/Login', $this->authLoginProps(translate('Login'), translate('Login to your account'), null, 'Customer Account', 'customer@example.com'));
    }

}
