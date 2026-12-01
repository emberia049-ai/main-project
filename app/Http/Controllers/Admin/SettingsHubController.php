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
        return Inertia::render('Admin/Settings/Hub', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Setup & configurations',
            'links' => [
                ['label' => 'General settings', 'href' => route('general_setting.index')],
                ['label' => 'Feature activation', 'href' => route('activation.index')],
                ['label' => 'Commission settings', 'href' => route('business_settings.vendor_commission')],
                ['label' => 'Payment methods', 'href' => route('payment_method.index')],
                ['label' => 'Shipping configuration', 'href' => route('shipping_configuration.index')],
                ['label' => 'Order configuration', 'href' => route('order_configuration.index')],
                ['label' => 'Currency setup', 'href' => route('currency.index')],
                ['label' => 'VAT & tax setup', 'href' => route('tax.index')],
                ['label' => 'Language setup', 'href' => route('languages.index')],
                ['label' => 'SMTP settings', 'href' => route('smtp_settings.index')],
                ['label' => 'File system & cache', 'href' => route('file_system.index')],
                ['label' => 'Social login', 'href' => route('social_login.index')],
                ['label' => 'Facebook chat', 'href' => route('facebook_chat.index')],
                ['label' => 'Facebook comment', 'href' => route('facebook-comment')],
                ['label' => 'Analytics tools', 'href' => route('google_analytics.index')],
                ['label' => 'Google reCAPTCHA', 'href' => route('google_recaptcha.index')],
                ['label' => 'Google Maps', 'href' => route('google-map.index')],
                ['label' => 'Google Firebase', 'href' => route('google-firebase.index')],
                ['label' => 'Addon manager', 'href' => route('addons.index')],
                ['label' => 'Legacy mega-menu index', 'href' => route('admin.legacy.hub')],
            ],
            'routes' => [
                'index' => route('admin.settings.index'),
                'legacyHub' => route('admin.legacy.hub'),
            ],
        ]));
    }
}