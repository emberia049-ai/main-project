<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Mail\MailManager;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Inertia\Inertia;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\PasswordReset;
use App\Models\User;
use App\Models\EmailTemplate;
use App\Utility\SmsUtility;
use Mail;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails;

    /**
     * Display the form to request a password reset code.
     *
     * @return \Illuminate\Contracts\View\View|\Inertia\Response
     */
    public function showLinkRequestForm()
    {
        $props = $this->authCommonProps(translate('Forgot password?'));
        $props['heading'] = translate('Forgot password?');
        $props['subheading'] = addon_is_activated('otp_system')
            ? translate('Enter your email address or phone number to recover your password.')
            : translate('Enter your email address to recover your password.');
        $props['sideImage'] = get_setting('forgot_password_page_image') ? uploaded_asset(get_setting('forgot_password_page_image')) : null;
        $props['sideImageAlt'] = translate('Forgot Password Page Image');
        $props['otpEnabled'] = (bool) addon_is_activated('otp_system');

        return Inertia::render('Auth/ForgotPassword', $props);
    }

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
     * Send a reset link to the given user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function sendResetLinkEmail(Request $request)
    {
        
        $phone = "+{$request['country_code']}{$request['phone']}";
        if (filter_var($request->email, FILTER_VALIDATE_EMAIL)) {
            $user = User::where('email', $request->email)->first();
            if ($user != null) {
                $user->verification_code = rand(100000,999999);
                $user->save();
                
                $emailTemplate = EmailTemplate::whereIdentifier('password_reset_email_to_all')->first();
                $emailSubject = $emailTemplate->subject;
                $emailSubject = str_replace('[[store_name]]', get_setting('site_name'), $emailSubject);

                $email_body = $emailTemplate->default_text;
                $email_body = str_replace('[[user_email]]', $user->email, $email_body);
                $email_body = str_replace('[[code]]', $user->verification_code, $email_body);
                $email_body = str_replace('[[store_name]]', get_setting('site_name'), $email_body);
                
                $array['subject'] = $emailSubject;
                $array['content'] = $email_body;
                Mail::to($user->email)->queue(new MailManager($array));

                return Inertia::render('Auth/ResetPassword', $this->authResetPasswordProps());
            }
            else {
                flash(translate('No account exists with this email'))->error();
                return back();
            }
        }
        else{
            $user = User::where('phone', $phone)->first();
            if ($user != null) {
                $user->verification_code = rand(100000,999999);
                $user->save();
                SmsUtility::password_reset($user);
                return Inertia::render('Auth/ResetPassword', $this->authResetPasswordProps());
            }
            else {
                flash(translate('No account exists with this phone number'))->error();
                return back();
            }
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
    }}
