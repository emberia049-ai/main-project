<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->mediumText('slug')->nullable(false);
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('category_id');
            $table->unsignedInteger('brand_id')->nullable();
            $table->integer('published')->default(0);
            $table->tinyInteger('approved')->default(0);
            $table->string('name', 200)->nullable(false);
            $table->tinyInteger('commission')->nullable();
            $table->text('admin_commission_type')->nullable();
            $table->text('admin_commission_rate')->nullable();
            $table->text('seller_commission_rate')->nullable();
            $table->text('seller_commission_type')->nullable();
            $table->string('added_by', 6)->default('admin');
            $table->string('photos', 2000)->nullable();
            $table->string('thumbnail_img', 100)->nullable();
            $table->string('video_provider', 20)->nullable();
            $table->string('video_link', 100)->nullable();
            $table->string('tags', 500)->nullable();
            $table->longText('description')->nullable();
            $table->text('short_description')->nullable();
            $table->double('unit_price', 20, 2)->nullable(false);
            $table->double('purchase_price', 20, 2)->nullable();
            $table->tinyInteger('variant_product')->default(0);
            $table->string('attributes', 1000)->default('[]');
            $table->mediumText('choice_options')->nullable();
            $table->mediumText('colors')->nullable();
            $table->text('variations')->nullable();
            $table->integer('todays_deal')->default(0);
            $table->string('stock_visibility_state', 10)->default('quantity');
            $table->tinyInteger('cash_on_delivery')->default(0);
            $table->integer('featured')->default(0);
            $table->integer('seller_featured')->default(0);
            $table->integer('current_stock')->default(0);
            $table->string('unit', 20)->nullable();
            $table->double('weight', 8, 2)->default(0.00);
            $table->string('price_unit', 144)->nullable();
            $table->string('weight_unit', 144)->nullable();
            $table->integer('min_qty')->default(1);
            $table->integer('max_qty')->nullable();
            $table->integer('low_stock_quantity')->nullable();
            $table->double('discount', 20, 2)->default(0.00);
            $table->string('discount_type', 10)->default('amount');
            $table->integer('discount_start_date')->nullable();
            $table->integer('discount_end_date')->nullable();
            $table->double('tax', 20, 2)->nullable();
            $table->string('tax_type', 10)->nullable();
            $table->string('shipping_type', 20)->default('flat_rate');
            $table->double('shipping_cost', 20, 2)->default(0.00);
            $table->tinyInteger('is_quantity_multiplied')->default(0);
            $table->integer('est_shipping_days')->nullable();
            $table->integer('est_start_shipping_days')->nullable();
            $table->string('shipping_unit', 11)->default('Days');
            $table->integer('delivery_start')->default(0);
            $table->integer('delivery_end')->default(0);
            $table->string('delivery_type', 11)->nullable();
            $table->tinyInteger('is_express_shipping')->default(0);
            $table->integer('num_of_sale')->default(0);
            $table->mediumText('meta_title')->nullable();
            $table->longText('meta_description')->nullable();
            $table->string('meta_img', 255)->nullable();
            $table->string('pdf', 255)->nullable();
            $table->double('rating', 8, 2)->default(0.00);
            $table->string('barcode', 255)->nullable();
            $table->tinyInteger('digital')->default(0);
            $table->tinyInteger('auction_product')->default(0);
            $table->string('file_name', 255)->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('external_link', 500)->nullable();
            $table->string('external_link_btn', 255)->default('Buy Now');
            $table->tinyInteger('wholesale_product')->default(0);
            $table->string('frequently_bought_selection_type', 19)->default('product');
            $table->tinyInteger('has_warranty')->default(0);
            $table->unsignedInteger('warranty_id')->nullable();
            $table->unsignedInteger('warranty_note_id')->nullable();
            $table->longText('specification')->nullable();
            $table->longText('datasheet_description')->nullable();
            $table->longText('datasheet')->nullable();
            $table->longText('shipment_info')->nullable();
            $table->string('blog_id', 244);
            $table->datetime('admin_checked_at')->nullable();
            $table->tinyInteger('is_updated')->default(0);
            $table->timestamps();

            $table->index('name');
            $table->index('tags', 'tags');
            $table->index('unit_price');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
