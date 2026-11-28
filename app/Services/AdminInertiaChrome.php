<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;

class AdminInertiaChrome
{
    public function sharedProps(): array
    {
        $user = Auth::user();
        $name = $user?->name ?? 'Admin';

        return [
            'adminContext' => [
                'name' => $name,
                'email' => $user?->email,
                'siteName' => (string) get_setting('site_name'),
                'logoUrl' => get_setting('system_logo_white') !== null
                    ? uploaded_asset(get_setting('system_logo_white'))
                    : static_asset('assets/img/logo.png'),
            ],
            'adminNav' => app(AdminInertiaNav::class)->sections(),
            'labels' => [
                'adminNavigation' => 'Admin navigation',
                'skipToContent' => 'Skip to main content',
                'menuSearch' => 'Search menu',
                'logout' => 'Log out',
                'viewStorefront' => 'View storefront',
            ],
            'adminRoutes' => [
                'logout' => route('logout'),
                'storefront' => route('home'),
            ],
        ];
    }
}