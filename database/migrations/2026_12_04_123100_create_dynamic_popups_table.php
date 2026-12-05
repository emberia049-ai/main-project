<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dynamic_popups')) {
            return;
        }

        Schema::create('dynamic_popups', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->tinyInteger('status')->default(0);
            $table->string('title', 255)->nullable();
            $table->text('summary')->nullable();
            $table->string('banner', 255)->nullable();
            $table->string('btn_link', 255)->nullable();
            $table->string('btn_text', 255)->nullable();
            $table->string('btn_text_color', 50)->nullable();
            $table->string('btn_background_color', 50)->nullable();
            $table->tinyInteger('show_subscribe_form')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dynamic_popups');
    }
};
