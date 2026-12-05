<?php

namespace App\Services;

class AdminGeneralSettingsSnapshot
{
    /**
     * @return array{siteName: string, timezone: string, timezoneOptions: list<array{value: string, label: string}>, logos: array<string, string|null>}
     */
    public function forPage(): array
    {
        $currentTz = app_timezone();
        $options = [];
        foreach (timezones() as $label => $value) {
            $options[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return [
            'siteName' => (string) (get_setting('site_name') ?: config('app.name')),
            'timezone' => $currentTz,
            'timezoneOptions' => $options,
            'logos' => [
                'white' => $this->assetUrl(get_setting('system_logo_white')),
                'black' => $this->assetUrl(get_setting('system_logo_black')),
                'adminLoginBackground' => $this->assetUrl(get_setting('admin_login_background')),
            ],
        ];
    }

    private function assetUrl(mixed $id): ?string
    {
        if ($id === null || $id === '') {
            return null;
        }

        return uploaded_asset($id);
    }
}
