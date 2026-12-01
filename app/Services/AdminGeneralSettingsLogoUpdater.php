<?php

namespace App\Services;

use App\Models\BusinessSetting;
use App\Models\Upload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class AdminGeneralSettingsLogoUpdater
{
    /** @var array<string, string> */
    public const TARGETS = [
        'white' => 'system_logo_white',
        'black' => 'system_logo_black',
        'adminLoginBackground' => 'admin_login_background',
    ];

    public function storeLogo(string $target, UploadedFile $file, int $userId): void
    {
        if (env('DEMO_MODE') === 'On') {
            abort(403);
        }

        $settingType = self::TARGETS[$target] ?? abort(422);

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            abort(422);
        }

        $originalBase = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'logo';
        $relativePath = 'uploads/all/'.Str::random(40).'.'.$extension;
        $directory = public_path('uploads/all');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $file->move($directory, basename($relativePath));

        $upload = new Upload;
        $upload->file_original_name = $originalBase;
        $upload->file_name = $relativePath;
        $upload->user_id = $userId;
        $upload->extension = $extension;
        $upload->type = 'image';
        $upload->file_size = (int) @filesize(public_path($relativePath)) ?: 0;
        $upload->save();

        $this->persistSetting($settingType, (string) $upload->id);
    }

    public function clearLogo(string $target): void
    {
        if (env('DEMO_MODE') === 'On') {
            abort(403);
        }

        $settingType = self::TARGETS[$target] ?? abort(422);

        $this->persistSetting($settingType, '');
    }

    private function persistSetting(string $type, string $value): void
    {
        $setting = BusinessSetting::where('type', $type)->first();
        if ($setting === null) {
            $setting = new BusinessSetting;
            $setting->type = $type;
        }
        $setting->value = $value;
        $setting->save();

        Artisan::call('cache:clear');
    }
}