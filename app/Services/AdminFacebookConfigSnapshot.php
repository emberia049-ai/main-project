<?php

namespace App\Services;

class AdminFacebookConfigSnapshot
{
    /**
     * @return array{enabled: bool, pageIdConfigured: bool}
     */
    public function chat(): array
    {
        return [
            'enabled' => $this->settingOn('facebook_chat'),
            'pageIdConfigured' => $this->filled('FACEBOOK_PAGE_ID'),
        ];
    }

    /**
     * @return array{enabled: bool, appIdConfigured: bool}
     */
    public function comment(): array
    {
        return [
            'enabled' => $this->settingOn('facebook_comment'),
            'appIdConfigured' => $this->filled('FACEBOOK_APP_ID'),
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
