<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seller_kyc_documents')) {
            return;
        }

        Schema::create('seller_kyc_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('seller_id');
            $table->string('document_type', 64);
            $table->string('original_name', 255);
            $table->string('storage_path', 512);
            $table->string('status', 24)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'status']);
            $table->index(['status', 'document_type']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Seller KYC documents are append-preserved and must not be dropped automatically.');
    }
};