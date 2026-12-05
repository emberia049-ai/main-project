<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BusinessSetting;
use App\Models\Language;
use App\Models\PaymentMethod;
use Artisan;
use CoreComponentRepository;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Str;

class BusinessSettingsController extends Controller
{
    public function __construct()
    {
        // Staff Permission Check
        $this->middleware(['permission:seller_verification_form_configuration'])->only(['seller_verification_form', 'seller_verification_form_update']);
        $this->middleware(['permission:general_settings'])->only('general_setting');
        $this->middleware(['permission:features_activation'])->only('activation');
        $this->middleware(['permission:smtp_settings'])->only('smtp_settings');
        $this->middleware(['permission:payment_methods_configurations'])->only('payment_method');
        $this->middleware(['permission:payment_methods_configurations'])->only(['payment_method_update', 'updatePaymentActivationSettings']);
        $this->middleware(['permission:order_configuration'])->only('order_configuration');
        $this->middleware(['permission:file_system_&_cache_configuration'])->only('file_system');
        $this->middleware(['permission:social_media_logins'])->only('social_login');
        $this->middleware(['permission:facebook_chat'])->only('facebook_chat');
        $this->middleware(['permission:facebook_comment'])->only('facebook_comment');
        $this->middleware(['permission:analytics_tools_configuration'])->only(['google_analytics', 'google_analytics_update', 'facebook_pixel_update']);
        $this->middleware(['permission:google_recaptcha_configuration'])->only(['google_recaptcha', 'google_recaptcha_update']);
        $this->middleware(['permission:google_map_setting'])->only(['google_map', 'google_map_update']);
        $this->middleware(['permission:google_firebase_setting'])->only(['google_firebase', 'google_firebase_update']);
        $this->middleware(['permission:facebook_chat'])->only('facebook_chat_update');
        $this->middleware(['permission:facebook_comment'])->only('facebook_comment_update');
        $this->middleware(['permission:shipping_configuration'])->only('shipping_configuration');
    }

    public function general_setting(Request $request)
    {
        CoreComponentRepository::instantiateShopRepository();
        CoreComponentRepository::initializeCache();
        return view('backend.setup_configurations.general_settings');
    }

    public function activation(Request $request)
    {
        CoreComponentRepository::instantiateShopRepository();
        return view('backend.setup_configurations.activation');
    }

    public function social_login(Request $request)
    {
        return view('backend.setup_configurations.social_login');
    }

    public function smtp_settings(Request $request)
    {
        return view('backend.setup_configurations.smtp_settings');
    }

    public function google_analytics(Request $request)
    {
        return view('backend.setup_configurations.google_configuration.google_analytics');
    }

    public function google_recaptcha(Request $request)
    {
        return view('backend.setup_configurations.google_configuration.google_recaptcha');
    }

    public function google_map(Request $request)
    {
        return view('backend.setup_configurations.google_configuration.google_map');
    }

    public function google_firebase(Request $request)
    {
        return view('backend.setup_configurations.google_configuration.google_firebase');
    }

    public function facebook_chat(Request $request)
    {
        return view('backend.setup_configurations.facebook_chat');
    }

    public function facebook_comment(Request $request)
    {
        return view('backend.setup_configurations.facebook_configuration.facebook_comment');
    }

    public function payment_method(Request $request)
    {
        $payment_methods = PaymentMethod::whereNull('addon_identifier')->get();
        return view('backend.setup_configurations.payment_method.index', compact('payment_methods'));
    }

    public function file_system(Request $request)
    {
        return view('backend.setup_configurations.file_system');
    }

    /**
     * Update the API key's for payment methods.
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function payment_method_update(Request $request)
    {
        $providerKeys = [
            'aamarpay' => ['AAMARPAY_STORE_ID', 'AAMARPAY_SIGNATURE_KEY'],
            'authorizenet' => ['MERCHANT_LOGIN_ID', 'MERCHANT_TRANSACTION_KEY'],
            'bkash' => ['BKASH_CHECKOUT_APP_KEY', 'BKASH_CHECKOUT_APP_SECRET', 'BKASH_CHECKOUT_USER_NAME', 'BKASH_CHECKOUT_PASSWORD'],
            'instamojo' => ['IM_API_KEY', 'IM_AUTH_TOKEN'],
            'iyzico' => ['IYZICO_API_KEY', 'IYZICO_SECRET_KEY', 'IYZICO_CURRENCY_CODE'],
            'mercadopago' => ['MERCADOPAGO_KEY', 'MERCADOPAGO_ACCESS', 'MERCADOPAGO_CURRENCY'],
            'nagad' => ['NAGAD_MODE', 'NAGAD_MERCHANT_ID', 'NAGAD_MERCHANT_NUMBER', 'NAGAD_PG_PUBLIC_KEY', 'NAGAD_MERCHANT_PRIVATE_KEY'],
            'ngenius' => ['NGENIUS_OUTLET_ID', 'NGENIUS_API_KEY', 'NGENIUS_CURRENCY'],
            'payhere' => ['PAYHERE_MERCHANT_ID', 'PAYHERE_SECRET', 'PAYHERE_CURRENCY'],
            'payku' => ['PAYKU_BASE_URL', 'PAYKU_PUBLIC_TOKEN', 'PAYKU_PRIVATE_TOKEN'],
            'paymob' => ['PAYMOB_API_KEY', 'PAYMOB_IFRAME_ID', 'PAYMOB_INTEGRATION_ID', 'PAYMOB_HMAC'],
            'paypal' => ['PAYPAL_CLIENT_ID', 'PAYPAL_CLIENT_SECRET'],
            'paystack' => ['PAYSTACK_PUBLIC_KEY', 'PAYSTACK_SECRET_KEY', 'MERCHANT_EMAIL', 'PAYSTACK_CURRENCY_CODE'],
            'razorpay' => ['RAZOR_KEY', 'RAZOR_SECRET'],
            'sslcommerz' => ['SSLCZ_STORE_ID', 'SSLCZ_STORE_PASSWD'],
            'stripe' => ['STRIPE_KEY', 'STRIPE_SECRET'],
            'tap' => ['TAP_SECRET_KEY', 'TAP_MERCHANT_ID'],
            'voguepay' => ['VOGUE_MERCHANT_ID'],
        ];
        $request->validate([
            'payment_method' => ['required', 'string', 'in:' . implode(',', array_keys($providerKeys))],
            'types' => ['required', 'array', 'min:1'],
            'types.*' => ['required', 'string', 'distinct'],
        ]);
        $types = $request->input('types', []);
        $provider = $request->input('payment_method');
        abort_unless($request->user()?->can('payment_methods_configurations'), 403);
        abort_if(array_diff($types, $providerKeys[$provider]) !== [], 403);

        $sandboxField = $provider . '_sandbox';
        $request->validate([$sandboxField => ['sometimes', 'boolean']]);
        $rules = array_fill_keys($types, ['nullable', 'string', 'max:1000', 'not_regex:/[\r\n]/']);
        $request->validate($rules);

        $secretTypes = [
            'AAMARPAY_SIGNATURE_KEY', 'MERCHANT_TRANSACTION_KEY', 'BKASH_CHECKOUT_APP_KEY', 'BKASH_CHECKOUT_APP_SECRET', 'BKASH_CHECKOUT_PASSWORD',
            'IM_API_KEY', 'IM_AUTH_TOKEN', 'IYZICO_API_KEY', 'IYZICO_SECRET_KEY', 'MERCADOPAGO_KEY', 'MERCADOPAGO_ACCESS',
            'NAGAD_MERCHANT_PRIVATE_KEY', 'NGENIUS_API_KEY', 'PAYHERE_SECRET', 'PAYKU_PRIVATE_TOKEN',
            'PAYMOB_API_KEY', 'PAYMOB_HMAC', 'PAYPAL_CLIENT_SECRET', 'PAYSTACK_SECRET_KEY', 'RAZOR_SECRET',
            'SSLCZ_STORE_PASSWD', 'STRIPE_SECRET', 'TAP_SECRET_KEY',
        ];
        foreach ($types as $type) {
            if (in_array($type, $secretTypes, true) && !$request->filled($type)) {
                continue;
            }
            $this->writeGeneralSettingEnv($type, (string) $request->input($type, ''), $type);
        }

        $business_settings = BusinessSetting::where('type', $sandboxField)->first();
        if ($business_settings !== null) {
            $business_settings->value = $request->boolean($sandboxField) ? 1 : 0;
            $business_settings->save();
        }

        Artisan::call('cache:clear');

        flash(translate("Settings updated successfully"))->success();
        return back();
    }

    private function savePlatformIntegration(Request $request, string $permission, array $allowedTypes, string $settingType, string $toggleField)
    {
        $request->validate([
            'types' => ['required', 'array', 'min:1'],
            'types.*' => ['required', 'string', 'distinct'],
            $toggleField => ['sometimes', 'boolean'],
        ]);
        $types = $request->input('types', []);

        abort_unless($request->user()?->can($permission), 403);
        abort_if(array_diff($types, $allowedTypes) !== [], 403);

        $rules = array_fill_keys($allowedTypes, ['nullable', 'string', 'max:500', 'not_regex:/[\r\n]/']);
        $request->validate(array_intersect_key($rules, array_flip($types)));

        $secretTypes = ['RECAPTCHA_SECRET_KEY', 'FCM_SERVER_KEY', 'MAP_API_KEY'];
        foreach ($types as $type) {
            if (in_array($type, $secretTypes, true) && !$request->filled($type)) {
                continue;
            }
            $this->writeGeneralSettingEnv($type, (string) $request->input($type, ''), $type);
        }

        $setting = BusinessSetting::where('type', $settingType)->first();
        if (!$setting) {
            $setting = new BusinessSetting;
            $setting->type = $settingType;
        }
        $setting->value = $request->boolean($toggleField) ? 1 : 0;
        $setting->save();

        Artisan::call('cache:clear');
        flash(translate('Settings updated successfully'))->success();

        return back();
    }

    /**
     * Update the API key's for GOOGLE analytics.
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function google_analytics_update(Request $request)
    {
        return $this->savePlatformIntegration($request, 'analytics_tools_configuration', ['TRACKING_ID'], 'google_analytics', 'google_analytics');
    }

    public function google_recaptcha_update(Request $request)
    {
        return $this->savePlatformIntegration($request, 'google_recaptcha_configuration', ['CAPTCHA_KEY', 'RECAPTCHA_SECRET_KEY'], 'google_recaptcha', 'google_recaptcha');
    }

    public function google_map_update(Request $request)
    {
        return $this->savePlatformIntegration($request, 'google_map_setting', ['MAP_API_KEY'], 'google_map', 'google_map');
    }

    public function google_firebase_update(Request $request)
    {
        return $this->savePlatformIntegration($request, 'google_firebase_setting', ['FCM_SERVER_KEY'], 'google_firebase', 'google_firebase');
    }


    /**
     * Update the API key's for GOOGLE analytics.
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function facebook_chat_update(Request $request)
    {
        return $this->savePlatformIntegration($request, 'facebook_chat', ['FACEBOOK_PAGE_ID'], 'facebook_chat', 'facebook_chat');
    }

    public function facebook_comment_update(Request $request)
    {
        return $this->savePlatformIntegration($request, 'facebook_comment', ['FACEBOOK_APP_ID'], 'facebook_comment', 'facebook_comment');
    }

    public function facebook_pixel_update(Request $request)
    {
        return $this->savePlatformIntegration($request, 'analytics_tools_configuration', ['FACEBOOK_PIXEL_ID'], 'facebook_pixel', 'facebook_pixel');
    }

    /**
     * Update the API key's for other methods.
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function env_key_update(Request $request)
    {
        $request->validate([
            'types' => ['required', 'array', 'min:1'],
            'types.*' => ['required', 'string', 'distinct'],
        ]);
        $types = $request->input('types', []);
        if (in_array('DEFAULT_LANGUAGE', $types, true)) {
            abort_unless($request->user()?->can('language_setup'), 403);
            $request->validate(['DEFAULT_LANGUAGE' => ['required', 'string']]);
            if (!Language::where('code', $request->DEFAULT_LANGUAGE)->where('status', 1)->exists()) {
                throw ValidationException::withMessages(['DEFAULT_LANGUAGE' => 'Choose an active language.']);
            }
        }
        $smtpKeys = ['MAIL_DRIVER', 'MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'MAIL_ENCRYPTION', 'MAIL_FROM_ADDRESS', 'MAIL_FROM_NAME', 'MAILGUN_DOMAIN', 'MAILGUN_SECRET'];
        $storageKeys = ['AWS_ACCESS_KEY_ID', 'AWS_SECRET_ACCESS_KEY', 'AWS_DEFAULT_REGION', 'AWS_BUCKET', 'AWS_URL', 'BACKBLAZE_ACCESS_KEY_ID', 'BACKBLAZE_SECRET_ACCESS_KEY', 'BACKBLAZE_DEFAULT_REGION', 'BACKBLAZE_BUCKET', 'BACKBLAZE_ENDPOINT', 'BACKBLAZE_URL', 'CACHE_DRIVER', 'SESSION_DRIVER', 'REDIS_HOST', 'REDIS_PASSWORD', 'REDIS_PORT'];
        $socialKeys = ['GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET', 'FACEBOOK_CLIENT_ID', 'FACEBOOK_CLIENT_SECRET', 'TWITTER_CLIENT_ID', 'TWITTER_CLIENT_SECRET', 'SIGN_IN_WITH_APPLE_LOGIN', 'SIGN_IN_WITH_APPLE_REDIRECT', 'SIGN_IN_WITH_APPLE_CLIENT_ID', 'SIGN_IN_WITH_APPLE_CLIENT_SECRET'];
        $integrationPermissions = [
            'social_media_logins' => $socialKeys,
            'facebook_chat' => ['FACEBOOK_PAGE_ID'],
            'facebook_comment' => ['FACEBOOK_APP_ID'],
            'analytics_tools_configuration' => ['FACEBOOK_PIXEL_ID', 'TRACKING_ID'],
            'google_recaptcha_configuration' => ['CAPTCHA_KEY', 'RECAPTCHA_SECRET_KEY'],
            'google_map_setting' => ['MAP_API_KEY', 'google_map_longtitude', 'google_map_latitude'],
            'google_firebase_setting' => ['FCM_SERVER_KEY'],
        ];
        $integrationKeys = array_merge(...array_values($integrationPermissions));
        $envKeys = array_merge($smtpKeys, $storageKeys, $integrationKeys);
        $allowedKeys = array_merge($envKeys, ['DEFAULT_LANGUAGE']);
        abort_if($types === [] || array_diff($types, $allowedKeys) !== [], 403);
        foreach ($integrationPermissions as $permission => $keys) {
            if (array_intersect($types, $keys) !== []) {
                abort_unless($request->user()?->can($permission), 403);
            }
        }
        $integrationRules = array_fill_keys($integrationKeys, ['nullable', 'string', 'max:500', 'not_regex:/[\r\n]/']);
        $request->validate(array_intersect_key($integrationRules, array_flip($types)));
        if (array_intersect($types, $smtpKeys) !== []) {
            abort_unless($request->user()?->can('smtp_settings'), 403);
            $rules = [
                'MAIL_DRIVER' => ['required', 'in:smtp,sendmail,mailgun'],
                'MAIL_PORT' => ['nullable', 'integer', 'between:1,65535'],
                'MAIL_FROM_ADDRESS' => ['nullable', 'email', 'max:255'],
            ];
            foreach (array_diff($smtpKeys, array_keys($rules)) as $key) {
                $rules[$key] = ['nullable', 'string', 'max:500', 'not_regex:/[\r\n]/'];
            }
            $request->validate(array_intersect_key($rules, array_flip($types)));
        }
        if (array_intersect($types, $storageKeys) !== []) {
            abort_unless($request->user()?->can('file_system_&_cache_configuration'), 403);
            $rules = [
                'CACHE_DRIVER' => ['required', 'in:file,redis'],
                'SESSION_DRIVER' => ['required', 'in:file,redis'],
                'REDIS_PORT' => ['nullable', 'integer', 'between:1,65535'],
                'AWS_URL' => ['nullable', 'url', 'max:500'],
                'BACKBLAZE_URL' => ['nullable', 'url', 'max:500'],
            ];
            foreach (array_diff($storageKeys, array_keys($rules)) as $key) {
                $rules[$key] = ['nullable', 'string', 'max:500', 'not_regex:/[\r\n]/'];
            }
            $request->validate(array_intersect_key($rules, array_flip($types)));
        }
        foreach ($types as $type) {
            if (in_array($type, ['MAIL_PASSWORD', 'MAILGUN_SECRET', 'AWS_SECRET_ACCESS_KEY', 'BACKBLAZE_SECRET_ACCESS_KEY', 'REDIS_PASSWORD', 'GOOGLE_CLIENT_SECRET', 'FACEBOOK_CLIENT_SECRET', 'TWITTER_CLIENT_SECRET', 'SIGN_IN_WITH_APPLE_CLIENT_SECRET', 'RECAPTCHA_SECRET_KEY', 'FCM_SERVER_KEY'], true) && !$request->filled($type)) {
                continue;
            }
            if (in_array($type, $envKeys, true)) {
                $this->writeGeneralSettingEnv($type, (string) $request[$type], $type);
            } else {
                $this->overWriteEnvFile($type, $request[$type]);
            }
        }

        flash(translate("Settings updated successfully"))->success();
        return back();
    }

    /**
     * overWrite the Env File values.
     * @param  String type
     * @param  String value
     * @return \Illuminate\Http\Response
     */
    public function overWriteEnvFile($type, $val)
    {
        if (env('DEMO_MODE') != 'On') {
            $path = base_path('.env');
            if (file_exists($path)) {
                $val = '"' . trim($val) . '"';
                if (is_numeric(strpos(file_get_contents($path), $type)) && strpos(file_get_contents($path), $type) >= 0) {
                    file_put_contents($path, str_replace(
                        $type . '="' . env($type) . '"',
                        $type . '=' . $val,
                        file_get_contents($path)
                    ));
                } else {
                    file_put_contents($path, file_get_contents($path) . "\r\n" . $type . '=' . $val);
                }
            }
        }
    }

    private function writeGeneralSettingEnv(string $key, string $value, string $field): void
    {
        if (env('DEMO_MODE') === 'On') {
            throw ValidationException::withMessages([$field => 'This setting cannot be changed in demo mode.']);
        }

        $path = base_path('.env');
        $contents = is_file($path) ? file_get_contents($path) : false;
        $line = $key.'="'.addcslashes($value, "\\\"$").'"';
        if ((\Dotenv\Dotenv::parse($line)[$key] ?? null) !== $value) {
            throw ValidationException::withMessages([$field => 'This value cannot be stored in the environment file.']);
        }
        if ($contents === false) {
            throw ValidationException::withMessages([$field => 'The environment file is unavailable.']);
        }

        $updated = preg_replace_callback('/^[ \t]*(?:export[ \t]+)?'.$key.'[ \t]*=[^\r\n]*/m', fn () => $line, $contents, -1, $count);
        if ($count === 0) {
            $updated = rtrim($contents, "\r\n").PHP_EOL.$line.PHP_EOL;
        }
        if ($key === 'APP_NAME' && !preg_match('/^[ \t]*(?:export[ \t]+)?SESSION_COOKIE[ \t]*=/m', $contents)) {
            $updated = rtrim($updated, "\r\n").PHP_EOL.'SESSION_COOKIE="'.config('session.cookie').'"'.PHP_EOL;
        }

        if (file_put_contents($path, $updated, LOCK_EX) === false) {
            throw ValidationException::withMessages([$field => 'The environment file could not be saved.']);
        }
    }

    public function seller_verification_form(Request $request)
    {
        return view('backend.sellers.seller_verification_form.index');
    }

    /**
     * Update sell verification form.
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function seller_verification_form_update(Request $request)
    {
        abort_unless($request->user()?->can('seller_verification_form_configuration'), 403);

        $data = $request->validate([
            'type' => ['sometimes', 'array', 'max:30'],
            'type.*' => ['required', 'in:text,file,select,multi_select,radio'],
            'label' => ['required_with:type', 'array', 'max:30'],
            'label.*' => ['required', 'string', 'max:120'],
            'option' => ['sometimes', 'array', 'max:30'],
            'option.*' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,32}$/'],
        ]);

        $types = $data['type'] ?? [];
        $labels = $data['label'] ?? [];
        if (count($types) !== count($labels)) {
            throw ValidationException::withMessages(['label' => 'Each verification field must have a label.']);
        }

        $choiceTypes = ['select', 'multi_select', 'radio'];
        $form = [];
        $choiceIndex = 0;
        foreach ($types as $index => $type) {
            $item = ['type' => $type, 'label' => trim($labels[$index])];
            if (in_array($type, $choiceTypes, true)) {
                $optionKey = $data['option'][$choiceIndex] ?? null;
                $options = $optionKey === null ? null : $request->input('options_'.$optionKey);
                if (!is_array($options) || count($options) < 1 || count($options) > 50) {
                    throw ValidationException::withMessages(['options' => 'Choice fields need between 1 and 50 options.']);
                }
                foreach ($options as $option) {
                    if (!is_string($option) || trim($option) === '' || mb_strlen($option) > 120) {
                        throw ValidationException::withMessages(['options' => 'Options must be non-empty text of at most 120 characters.']);
                    }
                }
                $item['options'] = json_encode(array_values(array_map('trim', $options)), JSON_THROW_ON_ERROR);
                $choiceIndex++;
            }
            $form[] = $item;
        }

        if ($choiceIndex !== count($data['option'] ?? [])) {
            throw ValidationException::withMessages(['option' => 'The verification form contains invalid choice groups.']);
        }

        $businessSetting = BusinessSetting::firstOrNew(['type' => 'verification_form']);
        $businessSetting->value = json_encode($form, JSON_THROW_ON_ERROR);
        $businessSetting->save();
        Artisan::call('cache:clear');

        flash(translate('Verification form updated successfully'))->success();
        return back();
    }

    public function update(Request $request)
    {
        $types = $request->validate(['types' => ['required', 'array', 'min:1']])['types'];
        $permissionByType = $this->businessSettingPermissionMap();
        foreach ($types as $submittedType) {
            if (is_array($submittedType)) {
                $submittedType = $submittedType[array_key_first($submittedType)] ?? null;
            }
            abort_unless(is_string($submittedType) && isset($permissionByType[$submittedType]), 403);
            abort_unless(collect($permissionByType[$submittedType])->contains(
                fn (string $permission) => $request->user()?->can($permission)
            ), 403);
        }
        if (array_intersect($types, ['google_map_longtitude', 'google_map_latitude']) !== []) {
            abort_unless($request->user()?->can('google_map_setting'), 403);
            $request->validate([
                'google_map_longtitude' => ['required', 'numeric', 'between:-180,180'],
                'google_map_latitude' => ['required', 'numeric', 'between:-90,90'],
            ]);
        }
        if (array_intersect($types, ['minimum_order_amount_check', 'minimum_order_amount']) !== []) {
            abort_unless($request->user()?->can('order_configuration'), 403);
            if (in_array('minimum_order_amount_check', $types, true)) {
                $request->validate(['minimum_order_amount_check' => ['sometimes', 'boolean']]);
                $request->merge(['minimum_order_amount_check' => $request->boolean('minimum_order_amount_check') ? '1' : '0']);
            }
            if (in_array('minimum_order_amount', $types, true)) {
                $request->validate(['minimum_order_amount' => ['required', 'numeric', 'min:0']]);
            }
        }
        if (in_array('minimum_seller_amount_withdraw', $types, true)) {
            $request->validate(['minimum_seller_amount_withdraw' => ['required', 'numeric', 'min:0']]);
        }
        if (in_array('system_default_currency', $types, true)) {
            $request->validate(['system_default_currency' => ['required', 'integer', 'exists:currencies,id,status,1']]);
        }
        foreach ([
            'symbol_format' => ['required', 'integer', 'in:1,2,3,4'],
            'decimal_separator' => ['required', 'integer', 'in:1,2'],
            'no_of_decimals' => ['required', 'integer', 'in:0,1,2,3'],
            'notification_show_type' => ['required', 'in:only_text,design_1,design_2,design_3'],
        ] as $field => $rules) {
            if (in_array($field, $types, true)) {
                $request->validate([$field => $rules]);
            }
        }
        if (in_array('site_name', $types, true) || in_array('timezone', $types, true)) {
            abort_unless(
                $request->user()?->can('general_settings') || $request->user()?->can('website_appearance'),
                403
            );
            foreach (['site_name' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/'], 'timezone' => ['required', 'timezone']] as $field => $rules) {
                if (in_array($field, $types, true)) {
                    $request->validate([$field => $rules]);
                }
            }
        }
        $commissionKeys = array_intersect($types, ['seller_commission_type', 'vendor_commission']);
        if ($commissionKeys !== [] && !$this->canConfigureCommission()) {
            abort(403);
        }
        if (in_array('seller_commission_type', $types, true) && !in_array((string) $request->seller_commission_type, ['category_based', 'product_based'], true)) {
            flash(translate('Choose category plus seller, or product-wise commission.'))->error();
            return back();
        }
        if (in_array('vendor_commission', $types, true)) {
            $fallback = $request->vendor_commission;
            if (!is_numeric($fallback) || (float) $fallback < 0 || (float) $fallback > 100) {
                flash(translate('Fallback commission must be a percentage from 0 to 100.'))->error();
                return back();
            }
        }

        foreach ($request->types as $key => $type) {
            if ($type == 'site_name') {
                $this->writeGeneralSettingEnv('APP_NAME', $request[$type], $type);
            }
            if ($type == 'timezone') {
                $this->writeGeneralSettingEnv('APP_TIMEZONE', $request[$type], $type);
            } else {
                $lang = null;
                if (gettype($type) == 'array') {
                    $lang = array_key_first($type);
                    $type = $type[$lang];
                    $business_settings = BusinessSetting::where('type', $type)->where('lang', $lang)->first();
                } else {
                    $business_settings = BusinessSetting::where('type', $type)->first();
                }

                if ($business_settings != null) {
                    $previous = $business_settings->value;
                    if (gettype($request[$type]) == 'array') {
                        $business_settings->value = json_encode($request[$type]);
                    } else {
                        $business_settings->value = $request[$type];
                    }
                    $business_settings->lang = $lang;
                    $business_settings->save();
                    $this->auditCommissionSetting($type, $previous, $business_settings->value);
                } else {
                    $business_settings = new BusinessSetting;
                    $business_settings->type = $type;
                    if (gettype($request[$type]) == 'array') {
                        $business_settings->value = json_encode($request[$type]);
                    } else {
                        $business_settings->value = $request[$type];
                    }
                    $business_settings->lang = $lang;
                    $business_settings->save();
                    $this->auditCommissionSetting($type, null, $business_settings->value);
                }
            }
        }

        if (in_array('seller_commission_type', $types, true)) {
            $activation = (string) $request->seller_commission_type === 'product_based' ? '0' : '1';
            $this->persistBusinessSetting('vendor_commission_activation', $activation);
        }

        Artisan::call('cache:clear');

        flash(translate("Settings updated successfully"))->success();
        // If the request from a tabs with tab input
        if ($request->has('tab')) {
            return Redirect::to(URL::previous() . "#" . $request->tab);
        }
        return redirect()->back();
    }

    public function updateActivationSettings(Request $request)
    {
        $request->validate(['type' => ['required', 'string', 'max:100']]);
        $permissionByType = $this->activationPermissionMap();
        $type = $request->input('type');
        abort_if(!array_key_exists($type, $permissionByType), 403);
        abort_unless($request->user()?->can($permissionByType[$type]), 403);
        abort_if(env('DEMO_MODE') === 'On', 403);

        $valueRules = match ($type) {
            'FILESYSTEM_DRIVER' => ['required', 'in:local,aws,backblaze'],
            default => ['required', 'boolean'],
        };
        $request->validate(['value' => $valueRules]);

        $env_changes = ['FORCE_HTTPS', 'FILESYSTEM_DRIVER'];
        if (in_array($request->type, $env_changes)) {

            return $this->updateActivationSettingsInEnv($request);
        }

        if ($request->type === 'vendor_commission_activation' && !$this->canConfigureCommission()) {
            abort(403);
        }

        $business_settings = BusinessSetting::where('type', $request->type)->first();
        if ($business_settings != null) {
            if ($request->type == 'maintenance_mode' && $request->value == '1') {
                if (env('DEMO_MODE') != 'On') {
                    Artisan::call('down');
                }
            } elseif ($request->type == 'maintenance_mode' && $request->value == '0') {
                if (env('DEMO_MODE') != 'On') {
                    Artisan::call('up');
                }
            }
            $previous = $business_settings->value;
            $business_settings->value = $request->value;
            $business_settings->save();
            $this->auditCommissionSetting($request->type, $previous, $business_settings->value);
        } else {
            $business_settings = new BusinessSetting;
            $business_settings->type = $request->type;
            $business_settings->value = $request->value;
            $business_settings->save();
            $this->auditCommissionSetting($request->type, null, $business_settings->value);
        }

        if ($request->type === 'vendor_commission_activation') {
            $paired = (string) $request->value === '1' ? 'category_based' : 'product_based';
            $this->persistBusinessSetting('seller_commission_type', $paired);
        }

        Artisan::call('cache:clear');
        return 1;
    }

    private function activationPermissionMap(): array
    {
        $features = [
            'FORCE_HTTPS', 'maintenance_mode', 'disable_image_optimization', 'vendor_system_activation',
            'classified_product', 'wallet_system', 'coupon_system', 'pickup_point', 'conversation_system',
            'product_manage_by_admin', 'product_approve_by_admin', 'email_verification', 'product_query_activation',
            'product_external_link_for_seller', 'use_floating_buttons', 'last_viewed_product_activation',
            'newsletter_activation', 'seller_wholesale_product', 'seller_auction_product', 'guest_checkout_activation',
            'facebook_login', 'google_login', 'twitter_login', 'apple_login',
        ];
        $permissions = array_fill_keys($features, 'features_activation');
        $permissions += [
            'cash_payment' => 'payment_methods_configurations',
            'vendor_commission_activation' => 'seller_commission_configuration',
            'FILESYSTEM_DRIVER' => 'file_system_&_cache_configuration',
            'color_filter_activation' => 'edit_color',
            'seller_can_add_note' => 'edit_note',
        ];

        return $permissions;
    }

    private function businessSettingPermissionMap(): array
    {
        $map = [];
        $add = static function (array $types, string $permission) use (&$map): void {
            foreach ($types as $type) {
                $map[$type] = array_values(array_unique(array_merge($map[$type] ?? [], [$permission])));
            }
        };

        $add(['minimum_order_amount', 'minimum_order_amount_check'], 'order_configuration');
        $add(['minimum_seller_amount_withdraw', 'seller_commission_type', 'vendor_commission'], 'seller_commission_configuration');
        $add(['google_map_longtitude', 'google_map_latitude'], 'google_map_setting');
        $add(['system_default_currency', 'symbol_format', 'decimal_separator', 'no_of_decimals'], 'currency_setup');
        $add(['admin_login_background'], 'general_settings');
        $add(['site_name', 'system_logo_black', 'system_logo_white', 'timezone'], 'general_settings');
        $add(['site_name', 'system_logo_black', 'system_logo_white', 'timezone'], 'website_appearance');
        $add(['homepage_select'], 'select_homepage');
        $add(['custom_alert_location'], 'edit_custom_alerts');
        $add(['notification_show_type'], 'notification_settings');
        $add([
            'admin_login_page_image', 'authentication_layout_select', 'customer_login_page_image',
            'customer_register_page_image', 'delivery_boy_login_page_image', 'forgot_password_page_image',
            'password_reset_page_image', 'phone_number_verify_page_image', 'seller_login_page_image',
            'seller_register_page_image',
        ], 'authentication_layout_settings');
        $add([
            'app_store_link', 'contact_email', 'contact_phone', 'delivery_boy_app_link', 'facebook_link',
            'footer_logo', 'instagram_link', 'linkedin_link', 'payment_method_images', 'play_store_link',
            'seller_app_link', 'show_social_links', 'twitter_link', 'widget_one_links', 'youtube_link',
        ], 'footer_setup');
        $add([
            'header_logo', 'header_menu_labels', 'header_menu_links', 'header_nav_menu_text', 'header_stikcy',
            'helpline_number', 'show_currency_switcher', 'show_language_switcher', 'topbar_banner',
            'topbar_banner_link', 'topbar_banner_medium', 'topbar_banner_small',
        ], 'header_setup');
        $add([
            'base_color', 'base_hov_color', 'cookies_agreement_text', 'flash_deal_banner', 'flash_deal_banner_small',
            'footer_script', 'header_script', 'image_watermark_type', 'meta_description', 'meta_image',
            'meta_keywords', 'meta_title', 'secondary_base_color', 'secondary_base_hov_color',
            'show_cookies_agreement', 'show_subscribe_form', 'show_website_popup', 'site_icon', 'site_motto',
            'uploaded_image_format', 'use_image_watermark', 'watermark_image', 'watermark_position',
            'watermark_text', 'watermark_text_color', 'watermark_text_size', 'website_name', 'website_popup_content',
        ], 'website_appearance');
        $add([
            'auction_content_bg_color', 'auction_section_bg_color', 'auction_section_outline', 'auction_section_outline_color',
            'best_selling_section_bg_color', 'best_selling_section_outline', 'best_selling_section_outline_color',
            'brands_section_bg_color', 'brands_section_outline', 'brands_section_outline_color',
            'classified_section_bg_color', 'classified_section_outline', 'classified_section_outline_color',
            'cupon_background_color', 'cupon_subtitle', 'cupon_text_color', 'cupon_title', 'featured_categories_text',
            'featured_section_bg_color', 'featured_section_outline', 'featured_section_outline_color',
            'flash_deal_banner_menu_text', 'flash_deal_bg_color', 'flash_deal_bg_full_width', 'flash_deal_card_text',
            'flash_deal_section_outline', 'flash_deal_section_outline_color', 'home_banner1_images', 'home_banner1_links',
            'home_banner2_images', 'home_banner2_links', 'home_banner3_images', 'home_banner3_links', 'home_categories',
            'home_categories_content_bg_color', 'home_categories_content_outline', 'home_categories_content_outline_color',
            'home_categories_section_bg_color', 'home_slider_images', 'home_slider_links', 'new_product_card_text',
            'new_products_section_bg_color', 'new_products_section_outline', 'new_products_section_outline_color',
            'sellers_section_bg_color', 'sellers_section_outline', 'sellers_section_outline_color',
            'slider_section_bg_color', 'slider_section_full_width', 'todays_deal_banner_text_color',
            'todays_deal_bg_color', 'todays_deal_card_text', 'todays_deal_section_bg', 'todays_deal_section_bg_color',
            'top_brands',
        ], 'edit_website_page');

        return $map;
    }

    private function persistBusinessSetting(string $type, string $value): void
    {
        $setting = BusinessSetting::where('type', $type)->first();
        $previous = $setting?->value;
        if ($setting === null) {
            $setting = new BusinessSetting;
            $setting->type = $type;
        }
        $setting->value = $value;
        $setting->save();
        $this->auditCommissionSetting($type, $previous, $value);
    }

    private function canConfigureCommission(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->can('seller_commission_configuration');
    }

    private function auditCommissionSetting(string $type, $previous, $value): void
    {
        if (!in_array($type, ['seller_commission_type', 'vendor_commission', 'vendor_commission_activation'], true)) {
            return;
        }
        if ((string) $previous === (string) $value) {
            return;
        }

        Log::info('commission.setting.changed', [
            'type' => $type,
            'previous' => $previous,
            'value' => $value,
            'actor_id' => auth()->id(),
        ]);
    }

    public function updatePaymentActivationSettings(Request $request)
    {
        abort_unless($request->user()?->can('payment_methods_configurations'), 403);
        $request->validate([
            'id' => ['required', 'integer', 'exists:payment_methods,id'],
            'value' => ['required', 'boolean'],
        ]);
        $payment_method = PaymentMethod::findOrFail($request->id);
        $payment_method->active = $request->boolean('value');
        $payment_method->save();

        Artisan::call('cache:clear');
        return 1;
    }

    public function updateActivationSettingsInEnv($request)
    {
        if ($request->type == 'FORCE_HTTPS' && $request->value == '1') {
            $this->overWriteEnvFile($request->type, 'On');

            if (strpos(env('APP_URL'), 'http:') !== FALSE) {
                $this->overWriteEnvFile('APP_URL', str_replace("http:", "https:", env('APP_URL')));
            }
        } elseif ($request->type == 'FORCE_HTTPS' && $request->value == '0') {
            $this->overWriteEnvFile($request->type, 'Off');
            if (strpos(env('APP_URL'), 'https:') !== FALSE) {
                $this->overWriteEnvFile('APP_URL', str_replace("https:", "http:", env('APP_URL')));
            }
        } elseif ($request->type == 'FILESYSTEM_DRIVER') {
            $this->writeGeneralSettingEnv('FILESYSTEM_DRIVER', (string) $request->value, 'value');
        }

        return 1;
    }

    public function shipping_configuration(Request $request)
    {
        return view('backend.setup_configurations.shipping_configuration.index');
    }

    public function shipping_configuration_update(Request $request)
    {
        abort_unless($request->user()?->can('shipping_configuration'), 403);
        $type = $request->validate([
            'type' => ['required', 'in:shipping_type,flat_rate_shipping_cost,shipping_cost_admin'],
        ])['type'];
        $rules = $type === 'shipping_type'
            ? ['required', 'in:product_wise_shipping,flat_rate,seller_wise_shipping,area_wise_shipping,carrier_wise_shipping']
            : ['required', 'numeric', 'min:0'];
        $value = $request->validate([$type => $rules])[$type];

        $business_settings = BusinessSetting::where('type', $type)->first() ?? new BusinessSetting;
        $business_settings->type = $type;
        $business_settings->value = $value;
        $business_settings->save();

        Artisan::call('cache:clear');
        flash(translate('Shipping Method updated successfully'))->success();
        return back();
    }

    public function order_configuration()
    {
        return view('backend.setup_configurations.order_configuration.index');
    }

    public function import_data(Request $request)
    {
        abort_unless($request->user()?->user_type === 'admin', 403);
        $data = $request->validate([
            'main_url' => ['required', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
            'domain' => ['required', 'string', 'max:253', 'regex:/^(?=.{1,253}$)(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)(?:\\.(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?))*$/'],
            'purchase_key' => ['required', 'string', 'max:200'],
            'layout' => ['required', 'in:classic'],
        ]);

        if (config('app.demo_mode') === 'On' || env('DEMO_MODE') === 'On'){
            flash(translate('Demo data import will not work in demo site'))->error();
            return back();
        }
        $url = 'https://demo.activeitzone.com/envato/ecommerce-demo-data-import/import';
        $header = array(
            'Content-Type:application/json'
        );
        $requestDataJson = json_encode($data, JSON_THROW_ON_ERROR);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => $header,
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => $requestDataJson,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        ]);
        $rawFileData = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $response = is_string($rawFileData) ? json_decode($rawFileData, true) : null;

        if ($curlError === '' && $httpStatus >= 200 && $httpStatus < 300 && is_array($response) && !empty($response['status'])) {
            flash(translate('Demo data uploaded successfully'))->success();
        } else {
            Log::warning('Demo data import vendor request failed.', [
                'http_status' => $httpStatus,
                'curl_error' => $curlError !== '' ? $curlError : null,
                'response_shape_valid' => is_array($response),
            ]);
            flash(translate('Demo data import service is unavailable. Please try again later.'))->error();
        }

        return back();
    }
}
