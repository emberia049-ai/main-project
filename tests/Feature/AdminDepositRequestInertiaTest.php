<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminDepositRequestInertiaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!Schema::hasTable('customer_wallet_deposit_requests')) {
            Schema::create('customer_wallet_deposit_requests', function ($table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->decimal('amount', 19, 2);
                $table->string('status')->default('pending');
                $table->string('payment_receipt')->nullable();
                $table->timestamps();
            });
        }
    }

    public function test_admin_sees_pending_deposit_requests_in_inertia(): void
    {
        $stamp = now();
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Deposit Admin',
            'email' => 'deposit_admin_'.uniqid().'@test.com',
            'user_type' => 'admin',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $customerId = DB::table('users')->insertGetId([
            'name' => 'Deposit Customer',
            'email' => 'deposit_customer_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        DB::table('customer_wallet_deposit_requests')->insert([
            'user_id' => $customerId,
            'amount' => 50,
            'status' => 'pending',
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);

        $this->actingAs(User::findOrFail($adminId))->get(route('admin.deposit_requests'))
            ->assertOk()
            ->assertSee('Wallet deposit requests', false)
            ->assertSee('Deposit request', false)
            ->assertSee('50.00', false);

        $this->actingAs(User::findOrFail($customerId))->get(route('admin.deposit_requests'))->assertNotFound();
    }
}