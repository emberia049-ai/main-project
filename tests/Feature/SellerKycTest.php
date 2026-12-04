<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SellerKycTest extends TestCase
{
    private ?int $currencyId = null;
    private bool $hadSystemCurrency = false;
    private ?string $originalSystemCurrency = null;

    protected function setUp(): void
    {
        parent::setUp();
        $existingSystem = DB::table('business_settings')->where('type', 'system_default_currency')->first();
        $this->hadSystemCurrency = (bool) $existingSystem;
        $this->originalSystemCurrency = $existingSystem->value ?? null;
        $this->currencyId = DB::table('currencies')->insertGetId([
            'name' => 'Test currency', 'symbol' => 'Rs', 'exchange_rate' => 1, 'status' => 1, 'code' => 'TST',
        ]);
        DB::table('business_settings')->updateOrInsert(['type' => 'system_default_currency'], ['value' => (string) $this->currencyId]);
        Cache::forget('business_settings');
        Cache::forget('system_default_currency');
        config(['app.system_key' => 'phase2-test-key']);
        $this->withHeader('System-Key', 'phase2-test-key');
        (require base_path('database/migrations/2026_11_24_170000_add_catalog_moderation_reasons.php'))->up();
        (require base_path('database/migrations/2026_11_28_120000_create_seller_kyc_documents.php'))->up();
        (require base_path('database/migrations/2026_11_28_140000_add_storage_disk_to_seller_kyc_documents.php'))->up();
        Storage::fake('seller_kyc');
        config(['commerce.kyc_disk' => 'seller_kyc']);
        Permission::findOrCreate('view_seller_kyc', 'web');
        Permission::findOrCreate('review_seller_kyc', 'web');
    }

    protected function tearDown(): void
    {
        if ($this->hadSystemCurrency) {
            DB::table('business_settings')->updateOrInsert(['type' => 'system_default_currency'], ['value' => $this->originalSystemCurrency]);
        } else {
            DB::table('business_settings')->where('type', 'system_default_currency')->delete();
        }
        if ($this->currencyId) {
            DB::table('currencies')->where('id', $this->currencyId)->delete();
        }
        Cache::forget('business_settings');
        Cache::forget('system_default_currency');
        parent::tearDown();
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

        $this->actingAs($ids['customer'])->getJson(route('seller.kyc.index'))->assertNotFound();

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

    public function test_legacy_kyc_entry_points_use_private_document_workflow(): void
    {
        $ids = $this->people();

        $this->actingAs($ids['seller'])->get(route('seller.shop.verify'))
            ->assertRedirect(route('seller.kyc.index'));

        $this->actingAs($ids['seller'])->post(route('seller.shop.verify.store'), [
            'element_0' => UploadedFile::fake()->create('legacy-id.pdf', 40, 'application/pdf'),
        ])->assertRedirect(route('seller.kyc.index'))
            ->assertSessionHasErrors('document');

        $this->actingAs($ids['seller'], 'sanctum')->getJson('/api/v2/seller/shop-verify-form')
            ->assertOk()
            ->assertJsonFragment(['document_type' => 'government_id'])
            ->assertJsonFragment(['document_type' => 'business_registration']);

        $this->assertSame(0, DB::table('seller_kyc_documents')->where('seller_id', $ids['seller']->id)->count());

        $this->actingAs($ids['seller'], 'sanctum')->post('/api/v2/seller/shop-verify-info-store', [
            'document_type' => 'government_id',
            'document' => UploadedFile::fake()->create('private-id.pdf', 40, 'application/pdf'),
        ])->assertCreated()->assertJsonPath('status', 'pending');

        $this->actingAs($ids['seller'], 'sanctum')->getJson('/api/v2/seller/kyc/status')
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('documents.0.type', 'government_id');

        $this->actingAs($ids['customer'], 'sanctum')->getJson('/api/v2/seller/kyc/status')->assertNotFound();
        $this->assertSame(1, DB::table('seller_kyc_documents')->where('seller_id', $ids['seller']->id)->count());
    }

    public function test_legacy_admin_seller_controls_cannot_bypass_kyc_document_approval(): void
    {
        $ids = $this->peopleWithShop();
        $shopId = $ids['shop'];

        $this->actingAs($ids['admin'])->get(route('sellers.approve', $shopId))
            ->assertRedirect(route('admin.seller_kyc.index', ['status' => 'pending', 'q' => $ids['seller']->name]));
        $this->actingAs($ids['admin'])->get(route('sellers.reject', $shopId))
            ->assertRedirect(route('admin.seller_kyc.index', ['status' => 'pending', 'q' => $ids['seller']->name]));
        $this->actingAs($ids['admin'])->get(route('sellers.show_verification_request', $shopId))
            ->assertRedirect(route('admin.seller_kyc.index', ['status' => 'pending', 'q' => $ids['seller']->name]));
        $this->actingAs($ids['admin'])->post(route('sellers.approved'), ['id' => $shopId, 'status' => 1])->assertGone();

        $this->actingAs($ids['admin'])->post(route('admin.moderation.sellers.decide', $shopId), ['action' => 'approve'])->assertStatus(422);

        $this->assertSame(0, (int) DB::table('shops')->where('id', $shopId)->value('verification_status'));
        $this->assertSame(0, DB::table('seller_kyc_documents')->where('seller_id', $ids['seller']->id)->count());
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

        $this->actingAs($ids['seller'])->getJson(route('admin.seller_kyc.show', $documentId))->assertNotFound();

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

    public function test_kyc_view_permission_does_not_grant_review_authority(): void
    {
        $ids = $this->people();
        $ids['admin']->revokePermissionTo('review_seller_kyc');

        $this->actingAs($ids['admin'])->get(route('admin.seller_kyc.index'))->assertOk();
        $this->actingAs($ids['admin'])->postJson(route('admin.seller_kyc.approve', 999))->assertForbidden();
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
        $this->actingAs($ids['admin'])->getJson(route('admin.seller_kyc.download', $documentId))->assertForbidden();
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

        $admin = $make('KYC Admin', 'admin');
        $admin->givePermissionTo(['view_seller_kyc', 'review_seller_kyc']);

        return [
            'seller' => $make('KYC Seller', 'seller'),
            'other' => $make('Other Seller', 'seller'),
            'customer' => $make('KYC Customer', 'customer'),
            'admin' => $admin,
        ];
    }
}
