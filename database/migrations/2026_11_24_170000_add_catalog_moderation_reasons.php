<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shops') && !Schema::hasColumn('shops', 'profile_rejection_reason')) {
            Schema::table('shops', function (Blueprint $table) {
                $table->text('profile_rejection_reason')->nullable();
            });
        }

        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'catalog_rejection_reason')) {
            Schema::table('products', function (Blueprint $table) {
                $table->text('catalog_rejection_reason')->nullable();
            });
        }

        if (!Schema::hasTable('moderation_actions')) {
            Schema::create('moderation_actions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('actor_user_id');
                $table->string('subject_type', 32);
                $table->unsignedBigInteger('subject_id');
                $table->string('action', 32);
                $table->text('reason')->nullable();
                $table->timestamps();
                $table->index(['subject_type', 'subject_id'], 'moderation_subject_index');
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Moderation history is append-preserved and must not be dropped automatically.');
    }
};
