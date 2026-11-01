<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\VerifiesEmails;
use Inertia\Inertia;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\OTPVerificationController;

class VerificationController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Email Verification Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling email verification for any
    | user that recently registered with the application. Emails may also
    | be re-sent if the user didn't receive the original email message.
    |
    */

    use VerifiesEmails;

    /**
     * Where to redirect users after verification.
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
        //$this->middleware('auth');
        $this->middleware('signed')->only('verify');
        $this->middleware('throttle:6,1')->only('verify', 'resend');
    }

    /**
     * Show the email verification notice.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request)
    {
        if ($request->user()->email != null) {
            return $request->user()->hasVerifiedEmail()
                            ? redirect($this->redirectPath())
                            : Inertia::render('Auth/VerifyEmail', $this->authVerifyProps($request));
        }
        else {
            $otpController = new OTPVerificationController;
            $otpController->send_code($request->user());
            return redirect()->route('verification');
        }
    }


    /**
     * Resend the email verification notification.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect($this->redirectPath());
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('resent', true);
    }

    public function verification_confirmation($code){
        $user = User::where('verification_code', $code)->first();
        if($user != null){
            $user->email_verified_at = Carbon::now();
            $user->save();
            auth()->login($user, true);
            offerUserWelcomeCoupon();
            flash(translate('Your email has been verified successfully'))->success();
        }
        else {
            flash(translate('Sorry, we could not verifiy you. Please try again'))->error();
        }

        if($user->user_type == 'seller') {
            return redirect()->route('seller.dashboard');
        }

        return redirect()->route('dashboard');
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
    private function authVerifyProps(Request $request): array
    {
        $props = $this->authCommonProps(translate('Verify Your Email Address'));
        $props['heading'] = translate('Verify Your Email Address');
        $props['subheading'] = translate('Before proceeding, please check your email for a verification link. If you did not receive the email.');
        $props['sideImage'] = get_setting('password_reset_page_image') ? uploaded_asset(get_setting('password_reset_page_image')) : null;
        $props['sideImageAlt'] = translate('Password Reset Page Image');
        $props['resent'] = (bool) session('resent');
        return $props;
    }

}