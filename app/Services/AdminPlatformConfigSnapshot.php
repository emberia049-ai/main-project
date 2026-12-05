<?php

namespace App\Services;

class AdminPlatformConfigSnapshot
{
    /**
     * @return array{driver: string, hostConfigured: bool, fromAddressConfigured: bool, passwordConfigured: bool}
     */
    public function smtp(): array
    {
        $driver = trim((string) configured_env_value('MAIL_DRIVER', ''));

        return [
            'driver' => $driver !== '' ? $driver : 'Not set',
            'hostConfigured' => $this->filled('MAIL_HOST'),
            'fromAddressConfigured' => $this->filled('MAIL_FROM_ADDRESS'),
            'passwordConfigured' => $this->filled('MAIL_PASSWORD'),
        ];
    }

    /**
     * @return array{driver: string, cacheDriver: string, sessionDriver: string, awsBucketConfigured: bool}
     */
    public function filesystem(): array
    {
        return [
            'driver' => $this->label('FILESYSTEM_DRIVER'),
            'cacheDriver' => $this->label('CACHE_DRIVER'),
            'sessionDriver' => $this->label('SESSION_DRIVER'),
            'awsBucketConfigured' => $this->filled('AWS_BUCKET'),
        ];
    }

    /**
     * @return list<array{key: string, label: string, configured: bool}>
     */
    public function social(): array
    {
        return [
            $this->provider('google', 'Google', 'GOOGLE_CLIENT_ID'),
            $this->provider('facebook', 'Facebook', 'FACEBOOK_CLIENT_ID'),
            $this->provider('twitter', 'Twitter', 'TWITTER_CLIENT_ID'),
            $this->provider('apple', 'Apple', 'SIGN_IN_WITH_APPLE_CLIENT_ID'),
        ];
    }

    /**
     * @return array{key: string, label: string, configured: bool}
     */
    private function provider(string $key, string $label, string $envKey): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'configured' => $this->filled($envKey),
        ];
    }

    private function filled(string $key): bool
    {
        return trim((string) configured_env_value($key, '')) !== '';
    }

    private function label(string $key): string
    {
        $value = trim((string) configured_env_value($key, ''));

        return $value !== '' ? $value : 'Not set';
    }
}
