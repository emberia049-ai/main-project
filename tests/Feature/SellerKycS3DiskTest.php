<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SellerKycDocumentStorage;
use App\Services\SellerKycWorkflow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerKycS3DiskTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        (require base_path('database/migrations/2026_11_28_120000_create_seller_kyc_documents.php'))->up();
        (require base_path('database/migrations/2026_11_28_140000_add_storage_disk_to_seller_kyc_documents.php'))->up();
        Storage::fake('aws');
        config(['commerce.kyc_disk' => 'aws']);
    }

    public function test_kyc_workflow_persists_upload_on_configured_s3_disk(): void
    {
        $seller = $this->seller();
        $file = UploadedFile::fake()->create('passport.pdf', 80, 'application/pdf');

        $documentId = app(SellerKycWorkflow::class)->upload($seller->id, 'government_id', $file);

        $row = DB::table('seller_kyc_documents')->where('id', $documentId)->first();
        $this->assertNotNull($row);
        $this->assertSame('aws', $row->storage_disk);
        Storage::disk('aws')->assertExists($row->storage_path);
    }

    public function test_kyc_storage_streams_download_from_s3_disk(): void
    {
        $seller = $this->seller();
        $documentId = app(SellerKycWorkflow::class)->upload(
            $seller->id,
            'business_registration',
            UploadedFile::fake()->image('license.jpg'),
        );

        $response = app(SellerKycDocumentStorage::class)->streamDownload($documentId);
        $this->assertSame(200, $response->getStatusCode());
    }

    private function seller(): User
    {
        $seller = new User();
        $seller->email = 'kyc-s3-seller-'.uniqid('', true).'@bighouz.test';
        $seller->name = 'KYC S3 Seller';
        $seller->user_type = 'seller';
        $seller->seller_type = 'store_partner';
        $seller->email_verified_at = now();
        $seller->serial_no = $seller->serial_no ?: random_int(1000, 9999);
        $seller->save();

        return $seller;
    }

}