<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerKycTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (require base_path('database/migrations/2026_11_28_120000_create_seller_kyc_documents.php'))->up();
        (require base_path('database/migrations/2026_11_28_140000_add_storage_disk_to_seller_kyc_documents.php'))->up();
        Storage::fake('seller_kyc');
        config(['commerce.kyc_disk' => 'seller_kyc']);
    }

    public function test_seller_can_upload_documents_and_read_status_api(): void
    {
        $ids = $this->people();
        $file = UploadedFile::fake()->create('id-card.pdf', 120, 'application/pdf');

        $this->actingAs($ids['seller'])->get(route('seller.kyc.index'))
            ->assertOk()
            ->assertSee('KYC not started', false)
            ->assertSee('KYC documents', false)
            ->assertSee('/seller/kyc', false);

        $this->actingAs($ids['customer'])->get(route('seller.kyc.index'))->assertNotFound();

        $this->actingAs($ids['seller'])->post(route('seller.kyc.documents.store'), [
            'document_type' => 'government_id',
            'document' => $file,
        ])->assertRedirect(route('seller.kyc.index'));

        $documentId = (int) DB::table('seller_kyc_documents')->where('seller_id', $ids['seller']->id)->value('id');
        $this->assertSame('pending', DB::table('seller_kyc_documents')->where('id', $documentId)->value('status'));

        $this->actingAs($ids['seller'])->get(route('seller.kyc.index'))
            ->assertOk()
            ->assertSee('KYC pending review', false)
            ->assertSee('Government ID pending', false);

        $this->actingAs($ids['seller'])->get(route('seller.kyc.status'))
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('documents.0.status', 'pending');

        $this->actingAs($ids['seller'])->post(route('seller.kyc.documents.store'), [
            'document_type' => 'government_id',
            'document' => UploadedFile::fake()->create('second.pdf', 50, 'application/pdf'),
        ])->assertSessionHasErrors('document');

        $this->actingAs($ids['other'])->post(route('seller.kyc.documents.store'), [
            'document_type' => 'government_id',
            'document' => UploadedFile::fake()->create('other.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('seller.kyc.index'));
        $this->assertSame(1, DB::table('seller_kyc_documents')->where('seller_id', $ids['seller']->id)->count());
        $this->assertSame(1, DB::table('seller_kyc_documents')->where('seller_id', $ids['other']->id)->count());
    }

    public function test_admin_reviews_kyc_documents_with_required_rejection_reason(): void
    {
        $ids = $this->people();
        $this->actingAs($ids['seller'])->post(route('seller.kyc.documents.store'), [
            'document_type' => 'business_registration',
            'document' => UploadedFile::fake()->image('license.jpg'),
        ])->assertRedirect();

        $documentId = (int) DB::table('seller_kyc_documents')->where('seller_id', $ids['seller']->id)->value('id');

        $this->actingAs($ids['admin'])->get(route('admin.seller_kyc.index', ['status' => 'pending', 'q' => 'KYC Seller']))
            ->assertOk()
            ->assertSee('KYC '.$documentId)
            ->assertSee('Business registration')
            ->assertSee('pending');

        $this->actingAs($ids['seller'])->get(route('admin.seller_kyc.show', $documentId))->assertNotFound();

        $this->actingAs($ids['admin'])->post(route('admin.seller_kyc.reject', $documentId), [])
            ->assertSessionHasErrors('reason');

        $this->actingAs($ids['admin'])->post(route('admin.seller_kyc.reject', $documentId), [
            'reason' => 'Blurry scan',
        ])->assertRedirect();
        $this->assertSame('rejected', DB::table('seller_kyc_documents')->where('id', $documentId)->value('status'));

        $this->actingAs($ids['admin'])->get(route('admin.seller_kyc.show', $documentId))
            ->assertOk()
            ->assertSee('Blurry scan');

        $this->actingAs($ids['seller'])->post(route('seller.kyc.documents.store'), [
            'document_type' => 'business_registration',
            'document' => UploadedFile::fake()->image('license-2.jpg'),
        ])->assertRedirect();

        $secondId = (int) DB::table('seller_kyc_documents')->where('seller_id', $ids['seller']->id)->orderByDesc('id')->value('id');
        $this->actingAs($ids['admin'])->post(route('admin.seller_kyc.approve', $secondId))->assertRedirect();
        $this->assertSame('approved', DB::table('seller_kyc_documents')->where('id', $secondId)->value('status'));
    }

    public function test_admin_can_fetch_signed_kyc_download_url(): void
    {
        $ids = $this->people();
        $this->actingAs($ids['seller'])->post(route('seller.kyc.documents.store'), [
            'document_type' => 'government_id',
            'document' => UploadedFile::fake()->create('download-me.pdf', 80, 'application/pdf'),
        ])->assertRedirect();

        $documentId = (int) DB::table('seller_kyc_documents')->where('seller_id', $ids['seller']->id)->value('id');

        $this->actingAs($ids['seller'])->getJson(route('admin.seller_kyc.download_url', $documentId))->assertNotFound();

        $signed = $this->actingAs($ids['admin'])->getJson(route('admin.seller_kyc.download_url', $documentId))
            ->assertOk()
            ->json('url');
        $this->assertNotEmpty($signed);

        $this->actingAs($ids['admin'])->get($signed)->assertOk();
        $this->actingAs($ids['admin'])->get(route('admin.seller_kyc.download', $documentId))->assertForbidden();
    }

    public function test_fully_approved_kyc_verifies_the_seller_shop(): void
    {
        $ids = $this->peopleWithShop();
        $this->actingAs($ids['seller'])->post(route('seller.kyc.documents.store'), [
            'document_type' => 'government_id',
            'document' => UploadedFile::fake()->create('id.pdf', 50, 'application/pdf'),
        ])->assertRedirect();
        $this->actingAs($ids['seller'])->post(route('seller.kyc.documents.store'), [
            'document_type' => 'business_registration',
            'document' => UploadedFile::fake()->image('biz.jpg'),
        ])->assertRedirect();

        $docIds = DB::table('seller_kyc_documents')->where('seller_id', $ids['seller']->id)->orderBy('id')->pluck('id');
        foreach ($docIds as $documentId) {
            $this->actingAs($ids['admin'])->post(route('admin.seller_kyc.approve', $documentId))->assertRedirect();
        }

        $this->assertSame(1, (int) DB::table('shops')->where('id', $ids['shop'])->value('verification_status'));
        $this->assertSame(1, DB::table('moderation_actions')->where('subject_type', 'shop')->where('subject_id', $ids['shop'])->where('action', 'approved')->count());
    }

    private function peopleWithShop(): array
    {
        $people = $this->people();
        $shopId = DB::table('shops')->insertGetId([
            'user_id' => $people['seller']->id,
            'name' => 'KYC Shop '.uniqid(),
            'verification_status' => 0,
            'commission_percentage' => 0,
            'commission_type' => 'percentage',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $people['shop'] = $shopId;

        return $people;
    }

    private function people(): array
    {
        $stamp = now();
        $make = function (string $name, string $type) use ($stamp) {
            $row = [
                'name' => $name,
                'email' => strtolower(str_replace(' ', '_', $name)).'_'.uniqid().'@test.com',
                'user_type' => $type,
                'banned' => 0,
                'email_verified_at' => $stamp,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ];
            if ($type === 'seller') {
                $row['seller_type'] = 'store_partner';
                $row['serial_no'] = random_int(1000, 9999);
            }
            $id = DB::table('users')->insertGetId($row);

            return User::findOrFail($id);
        };

        return [
            'seller' => $make('KYC Seller', 'seller'),
            'other' => $make('Other Seller', 'seller'),
            'customer' => $make('KYC Customer', 'customer'),
            'admin' => $make('KYC Admin', 'admin'),
        ];
    }
}