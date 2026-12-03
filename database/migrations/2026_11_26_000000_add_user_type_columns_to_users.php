<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'user_type')) {
                $table->string('user_type')->nullable()->after('password');
            }
            if (!Schema::hasColumn('users', 'seller_type')) {
                $table->string('seller_type')->nullable()->after('user_type');
            }
            if (!Schema::hasColumn('users', 'serial_no')) {
                $table->string('serial_no', 50)->nullable()->after('seller_type');
            }
            if (!Schema::hasColumn('users', 'banned')) {
                $table->boolean('banned')->default(0)->after('serial_no');
            }
            if (!Schema::hasColumn('users', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('email');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'user_type')) {
                $table->dropColumn('user_type');
            }
            if (Schema::hasColumn('users', 'seller_type')) {
                $table->dropColumn('seller_type');
            }
            if (Schema::hasColumn('users', 'serial_no')) {
                $table->dropColumn('serial_no');
            }
            if (Schema::hasColumn('users', 'banned')) {
                $table->dropColumn('banned');
            }
        });
    }
};