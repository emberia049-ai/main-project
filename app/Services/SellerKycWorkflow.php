<?php

namespace App\Services;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SellerKycWorkflow
{
    public const DOCUMENT_TYPES = [
        'government_id' => 'Government ID',
        'business_registration' => 'Business registration',
    ];

    public function ensureTable(): void
    {
        $create = base_path('database/migrations/2026_11_28_120000_create_seller_kyc_documents.php');
        $diskColumn = base_path('database/migrations/2026_11_28_140000_add_storage_disk_to_seller_kyc_documents.php');

        if (! Schema::hasTable('seller_kyc_documents') && is_file($create)) {
            (require $create)->up();
        }

        if (Schema::hasTable('seller_kyc_documents') && is_file($diskColumn) && ! Schema::hasColumn('seller_kyc_documents', 'storage_disk')) {
            (require $diskColumn)->up();
        }
    }

    public function presentForSeller(int $sellerId): array
    {
        $this->ensureTable();
        $documents = $this->documentsForSeller($sellerId);
        $summary = $this->summary($documents);

        return [
            'summary' => $summary['label'],
            'status' => $summary['status'],
            'documents' => $documents->map(fn ($row) => $this->sellerLine($row))->values()->all(),
            'types' => collect(self::DOCUMENT_TYPES)->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
                'canUpload' => !$documents->contains(fn ($row) => $row->document_type === $key && $row->status === 'pending'),
            ])->values()->all(),
            'emptyLabel' => 'No KYC documents uploaded yet.',
        ];
    }

    public function statusPayload(int $sellerId): array
    {
        $this->ensureTable();
        $documents = $this->documentsForSeller($sellerId);
        $summary = $this->summary($documents);

        return [
            'status' => $summary['status'],
            'summary' => $summary['label'],
            'documents' => $documents->map(fn ($row) => [
                'id' => (int) $row->id,
                'type' => $row->document_type,
                'typeLabel' => self::DOCUMENT_TYPES[$row->document_type] ?? $row->document_type,
                'status' => $row->status,
                'rejectionReason' => $row->rejection_reason,
                'uploadedAt' => optional($row->created_at)->toDateTimeString(),
                'reviewedAt' => $row->reviewed_at,
            ])->values()->all(),
        ];
    }

    public function upload(int $sellerId, string $documentType, UploadedFile $file): int
    {
        $this->ensureTable();
        abort_unless(array_key_exists($documentType, self::DOCUMENT_TYPES), 422, 'Choose a valid document type.');
        if ($this->documentsForSeller($sellerId)->contains(fn ($row) => $row->document_type === $documentType && $row->status === 'pending')) {
            throw ValidationException::withMessages(['document' => 'A document of this type is already awaiting review.']);
        }

        $storage = app(SellerKycDocumentStorage::class);
        $path = $storage->storePath($sellerId, $file);
        $disk = $storage->diskName();

        $now = now();

        return (int) DB::table('seller_kyc_documents')->insertGetId([
            'seller_id' => $sellerId,
            'document_type' => $documentType,
            'original_name' => $file->getClientOriginalName(),
            'storage_path' => $path,
            'storage_disk' => $disk,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function adminRows(?string $status, string $query): array
    {
        $this->ensureTable();

        return DB::table('seller_kyc_documents')
            ->join('users', 'users.id', '=', 'seller_kyc_documents.seller_id')
            ->when($status, fn ($builder) => $builder->where('seller_kyc_documents.status', $status))
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('users.name', 'like', '%'.$query.'%')
                        ->orWhere('users.email', 'like', '%'.$query.'%')
                        ->orWhere('seller_kyc_documents.document_type', 'like', '%'.$query.'%');
                });
            })
            ->orderByDesc('seller_kyc_documents.id')
            ->limit(40)
            ->get([
                'seller_kyc_documents.id',
                'seller_kyc_documents.document_type',
                'seller_kyc_documents.status',
                'users.name',
            ])
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'label' => 'KYC '.$row->id.' '.$row->name.' '
                    .(self::DOCUMENT_TYPES[$row->document_type] ?? $row->document_type)
                    .' '.$row->status,
            ])
            ->all();
    }

    public function detail(int $documentId): array
    {
        $this->ensureTable();
        $downloadUrl = app(SellerKycDocumentStorage::class)->signedDownloadUrl($documentId);
        $row = DB::table('seller_kyc_documents')
            ->join('users', 'users.id', '=', 'seller_kyc_documents.seller_id')
            ->where('seller_kyc_documents.id', $documentId)
            ->first([
                'seller_kyc_documents.*',
                'users.name',
                'users.email',
            ]);
        abort_unless($row, 404);

        return [
            'id' => (int) $row->id,
            'seller' => 'Seller '.$row->name,
            'email' => $row->email,
            'type' => self::DOCUMENT_TYPES[$row->document_type] ?? $row->document_type,
            'typeKey' => $row->document_type,
            'file' => 'Document '.$row->original_name,
            'status' => 'KYC status '.$row->status,
            'state' => $row->status,
            'rejectionReason' => $row->rejection_reason,
            'downloadUrl' => $downloadUrl,
        ];
    }

    public function approve(int $documentId, int $adminId): void
    {
        $row = DB::table('seller_kyc_documents')->where('id', $documentId)->first();
        abort_unless($row, 404);
        $this->transition($documentId, 'approved', $adminId, null);
        $admin = User::find($adminId);
        if ($admin) {
            $this->syncShopVerification((int) $row->seller_id, $admin);
        }
    }

    public function syncShopVerification(int $sellerId, User $admin): bool
    {
        $this->ensureTable();
        $documents = $this->documentsForSeller($sellerId);
        foreach (array_keys(self::DOCUMENT_TYPES) as $type) {
            $doc = $documents->firstWhere('document_type', $type);
            if (!$doc || $doc->status !== 'approved') {
                return false;
            }
        }

        $shop = Shop::query()->where('user_id', $sellerId)->first();
        if (!$shop || (int) $shop->verification_status === 1) {
            return false;
        }

        app(CatalogModeration::class)->approveSeller($shop, $admin);

        return true;
    }

    public function hasApprovedRequiredDocuments(int $sellerId): bool
    {
        if (!Schema::hasTable('seller_kyc_documents')) {
            return false;
        }

        $approvedTypes = DB::table('seller_kyc_documents')
            ->where('seller_id', $sellerId)
            ->where('status', 'approved')
            ->whereIn('document_type', array_keys(self::DOCUMENT_TYPES))
            ->distinct()
            ->pluck('document_type')
            ->all();

        return count(array_intersect(array_keys(self::DOCUMENT_TYPES), $approvedTypes)) === count(self::DOCUMENT_TYPES);
    }

    public function reject(int $documentId, int $adminId, string $reason): void
    {
        $reason = trim($reason);
        abort_unless($reason !== '', 422, 'A rejection reason is required.');
        $this->transition($documentId, 'rejected', $adminId, $reason);
    }

    private function transition(int $documentId, string $status, int $adminId, ?string $reason): void
    {
        $this->ensureTable();
        $row = DB::table('seller_kyc_documents')->where('id', $documentId)->first();
        abort_unless($row, 404);
        if ($row->status !== 'pending') {
            throw ValidationException::withMessages(['kyc' => 'Only pending documents can be reviewed.']);
        }

        DB::table('seller_kyc_documents')->where('id', $documentId)->update([
            'status' => $status,
            'rejection_reason' => $status === 'rejected' ? $reason : null,
            'reviewed_by' => $adminId,
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function documentsForSeller(int $sellerId)
    {
        return DB::table('seller_kyc_documents')
            ->where('seller_id', $sellerId)
            ->orderByDesc('id')
            ->get()
            ->unique('document_type')
            ->values();
    }

    private function summary($documents): array
    {
        if ($documents->isEmpty()) {
            return ['status' => 'not_started', 'label' => 'KYC not started'];
        }
        if ($documents->contains(fn ($row) => $row->status === 'rejected')) {
            return ['status' => 'rejected', 'label' => 'KYC needs attention'];
        }
        if ($documents->contains(fn ($row) => $row->status === 'pending')) {
            return ['status' => 'pending', 'label' => 'KYC pending review'];
        }
        $required = array_keys(self::DOCUMENT_TYPES);
        $approvedTypes = $documents->where('status', 'approved')->pluck('document_type')->all();
        $missing = array_diff($required, $approvedTypes);
        if ($missing !== []) {
            return ['status' => 'incomplete', 'label' => 'KYC documents incomplete'];
        }

        return ['status' => 'approved', 'label' => 'KYC approved'];
    }

    private function sellerLine(object $row): string
    {
        $label = self::DOCUMENT_TYPES[$row->document_type] ?? $row->document_type;
        $reason = filled($row->rejection_reason) ? ' Reason '.$row->rejection_reason : '';

        return 'KYC '.$label.' '.$row->status.$reason;
    }
}
