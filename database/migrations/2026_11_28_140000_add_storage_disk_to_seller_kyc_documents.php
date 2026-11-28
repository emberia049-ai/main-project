<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('seller_kyc_documents')) {
            return;
        }

        if (Schema::hasColumn('seller_kyc_documents', 'storage_disk')) {
            return;
        }

        Schema::table('seller_kyc_documents', function (Blueprint $table) {
            $table->string('storage_disk', 32)->default('seller_kyc')->after('storage_path');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Seller KYC storage disk column must not be dropped automatically.');
    }
};