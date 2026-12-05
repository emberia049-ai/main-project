<?php

namespace App\Services;

class AdminGoogleConfigSnapshot
{
    /**
     * @return array{analyticsEnabled: bool, trackingIdConfigured: bool, pixelEnabled: bool, pixelIdConfigured: bool}
     */
    public function analytics(): array
    {
        return [
            'analyticsEnabled' => $this->settingOn('google_analytics'),
            'trackingIdConfigured' => $this->filled('TRACKING_ID'),
            'pixelEnabled' => $this->settingOn('facebook_pixel'),
            'pixelIdConfigured' => $this->filled('FACEBOOK_PIXEL_ID'),
        ];
    }

    /**
     * @return array{enabled: bool, siteKeyConfigured: bool, secretConfigured: bool}
     */
    public function recaptcha(): array
    {
        return [
            'enabled' => $this->settingOn('google_recaptcha'),
            'siteKeyConfigured' => $this->filled('CAPTCHA_KEY'),
            'secretConfigured' => $this->filled('RECAPTCHA_SECRET_KEY'),
        ];
    }

    /**
     * @return array{enabled: bool, apiKeyConfigured: bool, latitude: string, longitude: string}
     */
    public function maps(): array
    {
        return [
            'enabled' => $this->settingOn('google_map'),
            'apiKeyConfigured' => $this->filled('MAP_API_KEY'),
            'latitude' => trim((string) get_setting('google_map_latitude')),
            'longitude' => trim((string) get_setting('google_map_longtitude')),
        ];
    }

    /**
     * @return array{enabled: bool, fcmKeyConfigured: bool}
     */
    public function firebase(): array
    {
        return [
            'enabled' => $this->settingOn('google_firebase'),
            'fcmKeyConfigured' => $this->filled('FCM_SERVER_KEY'),
        ];
    }

    private function settingOn(string $type): bool
    {
        return (string) get_setting($type) === '1';
    }

    private function filled(string $key): bool
    {
        return trim((string) configured_env_value($key, '')) !== '';
    }
}
