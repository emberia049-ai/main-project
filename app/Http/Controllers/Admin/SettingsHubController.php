<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use Inertia\Inertia;

class SettingsHubController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:general_settings']);
    }

    public function index()
    {
        $user = auth()->user();
        $links = [];
        foreach ([
            ['General settings', 'general_setting.index', 'general_settings'],
            ['Feature activation', 'activation.index', 'features_activation'],
            ['Commission settings', 'business_settings.vendor_commission', 'seller_commission_configuration'],
            ['Payment methods', 'payment_method.index', 'payment_methods_configurations'],
            ['Shipping configuration', 'shipping_configuration.index', 'shipping_configuration'],
            ['Order configuration', 'order_configuration.index', 'order_configuration'],
            ['Currency setup', 'currency.index', 'currency_setup'],
            ['VAT & tax setup', 'tax.index', 'vat_&_tax_setup'],
            ['Language setup', 'languages.index', 'language_setup'],
            ['SMTP settings', 'smtp_settings.index', 'smtp_settings'],
            ['File system & cache', 'file_system.index', 'file_system_&_cache_configuration'],
            ['Social login', 'social_login.index', 'social_media_logins'],
            ['Facebook chat', 'facebook_chat.index', 'facebook_chat'],
            ['Facebook comment', 'facebook-comment', 'facebook_comment'],
            ['Analytics tools', 'google_analytics.index', 'analytics_tools_configuration'],
            ['Google reCAPTCHA', 'google_recaptcha.index', 'google_recaptcha_configuration'],
            ['Google Maps', 'google-map.index', 'google_map_setting'],
            ['Google Firebase', 'google-firebase.index', 'google_firebase_setting'],
            ['Addon manager', 'addons.index', 'manage_addons'],
        ] as [$label, $name, $permission]) {
            if ($user?->can($permission)) {
                $links[] = ['label' => $label, 'href' => route($name)];
            }
        }
        $legacyHub = $user?->user_type === 'admin' ? route('admin.legacy.hub') : null;
        if ($legacyHub !== null) {
            $links[] = ['label' => 'Legacy mega-menu index', 'href' => $legacyHub];
        }

        return Inertia::render('Admin/Settings/Hub', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Setup & configurations',
            'links' => $links,
            'routes' => [
                'index' => route('admin.settings.index'),
                'legacyHub' => $legacyHub,
            ],
        ]));
    }
}
