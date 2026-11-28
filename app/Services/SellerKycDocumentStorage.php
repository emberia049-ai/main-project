<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SellerKycDocumentStorage
{
    public function diskName(): string
    {
        return (string) config('commerce.kyc_disk', 'seller_kyc');
    }

    public function storePath(int $sellerId, $file): string
    {
        $path = $file->store((string) $sellerId, $this->diskName());
        abort_unless(is_string($path) && $path !== '', 500, 'The document could not be stored.');

        return $path;
    }

    public function signedDownloadUrl(int $documentId): string
    {
        return URL::temporarySignedRoute(
            'admin.seller_kyc.download',
            now()->addMinutes(30),
            ['document' => $documentId]
        );
    }

    public function streamDownload(int $documentId): StreamedResponse
    {
        $row = DB::table('seller_kyc_documents')->where('id', $documentId)->first();
        abort_unless($row, 404);

        $disk = $row->storage_disk ?? $this->legacyDiskName($row->storage_path);
        $storage = Storage::disk($disk);
        abort_unless($storage->exists($row->storage_path), 404);

        return $storage->download($row->storage_path, $row->original_name);
    }

    private function legacyDiskName(string $path): string
    {
        if (str_starts_with($path, 'seller_kyc/')) {
            return 'local';
        }

        return $this->diskName();
    }
}