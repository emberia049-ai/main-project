<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_seller_map', function (Blueprint $table) {
            $table->id();
            $table->text('original_skin')->nullable();
            $table->text('encrypted_hash')->nullable();
            $table->text('encrypted_value')->nullable();
            $table->text('sku')->nullable();
            $table->unsignedInteger('product_id');
            $table->unsignedInteger('seller_id');
            $table->tinyInteger('imported');
            $table->unsignedInteger('source_seller_id');
            $table->datetime('created_at');
            $table->datetime('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_seller_map');
    }
};
