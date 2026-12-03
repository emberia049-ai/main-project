<?php

use App\Http\Controllers\AizUploadController;
use App\Http\Controllers\Seller\BrandPartnerPortalController;
use App\Http\Controllers\Seller\SellerMarketController;
use App\Http\Controllers\Seller\SellerPayoutController;
use App\Http\Controllers\Seller\SellerKycController;
use App\Http\Controllers\Seller\BusinessDirectoryController as SellerBusinessDirectoryController;
//Upload
Route::group(['prefix' => 'seller', 'middleware' => ['seller', 'verified', 'user', 'prevent-back-history'], 'as' => 'seller.'], function () {
    Route::controller(AizUploadController::class)->group(function () {
        Route::any('/uploads', 'index')->name('uploaded-files.index');
        Route::any('/uploads/create', 'create')->name('uploads.create');
        Route::any('/uploads/file-info', 'file_info')->name('my_uploads.info');
        Route::get('/uploads/destroy/{id}', 'destroy')->name('my_uploads.destroy');
        Route::post('/bulk-uploaded-files-delete', 'bulk_uploaded_files_delete')->name('bulk-uploaded-files-delete');
    });
    Route::get('/business-directory', [SellerBusinessDirectoryController::class, 'index'])->name('business-directory.index');
    Route::get('/business-directory/create', [SellerBusinessDirectoryController::class, 'create'])->name('business-directory.create');
    Route::get('/business-directory/edit/{id}', [SellerBusinessDirectoryController::class, 'edit'])->name('business-directory.edit');
    Route::put('/business-directory/update/{id}', [SellerBusinessDirectoryController::class, 'update'])->name('business-directory.update');
    Route::post('/business-directory/store', [SellerBusinessDirectoryController::class, 'store'])->name('business-directory.store');
    Route::delete('/business-directory/{business_directory}', [SellerBusinessDirectoryController::class, 'destroy'])
    ->name('business-directory.destroy');
    Route::get('/seller/business-directory/export', [SellerBusinessDirectoryController::class, 'export'])->name('business-directory.export');
    
    
});

Route::group(['namespace' => 'App\Http\Controllers\Seller', 'prefix' => 'seller', 'middleware' => ['seller', 'verified', 'user', 'prevent-back-history'], 'as' => 'seller.'], function () {
Route::controller(DashboardController::class)->group(function () {
        Route::get('/dashboard', 'index')->name('dashboard');
    });

    Route::controller(OnboardingController::class)->group(function () {
        Route::get('/onboarding/store', 'show')->name('onboarding.store');
        Route::post('/onboarding/store', 'update')->name('onboarding.store.update');
    });

    // Product
    Route::controller(ProductController::class)->group(function () {
        Route::get('/products', 'index')->name('products');
        Route::get('/imported-products', 'imported_products')->name('imported_products');
        Route::get('/import-history', 'import_history')->name('import_history');
        Route::get('/product/create', 'create')->name('products.create');
        Route::post('/products/store/', 'store')->name('products.store');
        Route::get('/product/{id}/edit', 'edit')->name('products.edit');
        Route::post('/products/update/{product}', 'update')->name('products.update');
        Route::get('/products/duplicate/{id}', 'duplicate')->name('products.duplicate');
        Route::post('/products/sku_combination', 'sku_combination')->name('products.sku_combination');
        Route::post('/products/sku_combination_edit', 'sku_combination_edit')->name('products.sku_combination_edit');
        Route::post('/products/add-more-choice-option', 'add_more_choice_option')->name('products.add-more-choice-option');
        Route::get('/products/attribute-values', 'attributeValues')->name('products.attribute-values');
        Route::post('/products/variant-preview', 'variantPreview')->name('products.variant-preview');
        Route::get('/products/related-search-json', 'relatedProductOptions')->name('products.related-search-json');
        Route::post('/products/seller/featured', 'updateFeatured')->name('products.featured');
        Route::post('/products/published', 'updatePublished')->name('products.published');
        Route::get('/products/destroy/{id}', 'destroy')->name('products.destroy');
        Route::get('/imported-products/destroy/{id}', 'imported_product_destroy')->name('imported_products.destroy');
        Route::post('/products/bulk-delete', 'bulk_product_delete')->name('products.bulk-delete');
        Route::post('/imported-products/bulk-delete', 'bulk_imported_product_delete')->name('imported_products.bulk-delete');
        Route::post('/product-search', 'product_search')->name('product.search');
        Route::post('/get-selected-products', 'get_selected_products')->name('get-selected-products');

        Route::get('/product/check-sku',  'checkSku')->name('product.checkSku');


        // category-wise discount set
        Route::get('/categories-wise-product-discount', 'categoriesWiseProductDiscount')->name('categories_wise_product_discount');
        Route::post('/set-product-discount', 'setProductDiscount')->name('set_product_discount');
    });

    // Product Bulk Upload
    Route::controller(ProductBulkUploadController::class)->group(function () {
        Route::get('/product-bulk-upload/index', 'index')->name('product_bulk_upload.index');
        Route::post('/product-bulk-upload/store', 'bulk_upload')->name('bulk_product_upload');
        Route::group(['prefix' => 'bulk-upload/download'], function() {
            Route::get('/category', 'pdf_download_category')->name('pdf.download_category');
            Route::get('/brand', 'pdf_download_brand')->name('pdf.download_brand');
        });
    });

    // Digital Product
    Route::controller(DigitalProductController::class)->group(function () {
        Route::get('/digitalproducts', 'index')->name('digitalproducts');
        Route::get('/digitalproducts/media', 'media')->name('digitalproducts.media');
        Route::get('/digitalproducts/related-search', 'relatedSearch')->name('digitalproducts.related-search');
        Route::get('/digitalproducts/create', 'create')->name('digitalproducts.create');
        Route::post('/digitalproducts/store', 'store')->name('digitalproducts.store');
        Route::get('/digitalproducts/{id}/edit', 'edit')->name('digitalproducts.edit');
        Route::post('/digitalproducts/update/{product}', 'update')->name('digitalproducts.update');
        Route::get('/digitalproducts/destroy/{id}', 'destroy')->name('digitalproducts.destroy');
        Route::get('/digitalproducts/download/{id}', 'download')->name('digitalproducts.download');
    });

    // Note
    Route::resource('note', NoteController::class)->names([
        'edit' => 'note.resource.edit',
    ]);
    Route::controller(NoteController::class)->group(function () {
        Route::get('/note/edit/{id}', 'edit')->name('note.edit');
        Route::get('note/delete/{note}', 'destroy')->name('note.delete');
    });

    //Coupon
    Route::resource('coupon', CouponController::class)->names([
        'destroy' => 'coupon.resource.destroy',
    ]);
    Route::controller(CouponController::class)->group(function () {
        Route::get('/coupon/destroy/{id}', 'destroy')->name('coupon.destroy');
    });

    //Order
    // Orders are listed and viewed here; mutations use explicit fulfillment
    // actions below so Laravel does not register missing CRUD handlers.
    Route::resource('orders', OrderController::class)->only(['index', 'show']);
    Route::controller(OrderController::class)->group(function () {
        Route::post('/orders/update_delivery_status', 'update_delivery_status')->name('orders.update_delivery_status');
        Route::post('/orders/update_payment_status', 'update_payment_status')->name('orders.update_payment_status');

        // Order bulk export
        Route::get('/order-bulk-export', 'orderBulkExport')->name('order-bulk-export');
    });

    Route::controller(InvoiceController::class)->group(function () {
        Route::get('/invoice/{order_id}', 'invoice_download')->name('invoice.download');
    });
    // Route::get('invoice/{order_id}',[InvoiceController::class, 'invoice_download'])->name('invoice.download');
    //Review
    Route::controller(ReviewController::class)->group(function () {
        Route::get('/product-reviews', 'index')->name('product-reviews');
        Route::get('/product/detail-reviews/{id}', 'detailReviews')->name('detail-reviews');
        
    });
    // Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews');

    //Shop
    Route::controller(ShopController::class)->group(function () {
        Route::get('/shop', 'index')->name('shop.index');
        Route::get('/shop/media', 'media')->name('shop.media');
        Route::post('/shop/update', 'update')->name('shop.update');
        Route::post('/shop/banner-update', 'bannerUpdate')->name('shop.banner.update');
        Route::get('/shop/apply-for-verification', 'verify_form')->name('shop.verify');
        Route::post('/shop/verification_info_store', 'verify_form_store')->name('shop.verify.store');
    });

    //Payments
    Route::resource('payments', PaymentController::class);

    // Profile Settings
    Route::controller(ProfileController::class)->group(function () {
        Route::get('/profile', 'index')->name('profile.index');
        Route::post('/profile/update/{id}', 'update')->name('profile.update');
        Route::post('/preferences/save',  'savePreferences')->name('save.preferences');

    });

    // Address
    Route::resource('addresses', AddressController::class)->names([
        'update' => 'addresses.resource.update',
        'destroy' => 'addresses.resource.destroy',
    ]);
    Route::controller(AddressController::class)->group(function () {
        Route::post('/get-states', 'getStates')->name('get-state');
        Route::post('/get-cities', 'getCities')->name('get-city');
        Route::post('/address/update/{id}', 'update')->name('addresses.update');
        Route::get('/addresses/destroy/{id}', 'destroy')->name('addresses.destroy');
        Route::get('/addresses/set_default/{id}', 'set_default')->name('addresses.set_default');
    });

    // Money Withdraw Requests
    Route::controller(SellerWithdrawRequestController::class)->group(function () {
        Route::get('/money-withdraw-requests', 'index')->name('money_withdraw_requests.index');
        Route::post('/money-withdraw-request/store', 'store')->name('money_withdraw_request.store');
    });

    // Commission History
    Route::controller(CommissionHistoryController::class)->group(function () {
        Route::get('/commission-history', 'index')->name('commission-history.index');
    });

    //Conversations
    Route::controller(ConversationController::class)->group(function () {
        Route::get('/conversations', 'index')->name('conversations.index');
        Route::get('/conversations/show/{id}', 'show')->name('conversations.show');
        Route::post('conversations/refresh', 'refresh')->name('conversations.refresh');
        Route::post('conversations/message/store', 'message_store')->name('conversations.message_store');
    });

    // product query (comments) show on seller panel
    Route::controller(ProductQueryController::class)->group(function () {
        Route::get('/product-queries', 'index')->name('product_query.index');
        Route::get('/product-queries/{id}', 'show')->name('product_query.show');
        Route::put('/product-queries/{id}', 'reply')->name('product_query.reply');
    });

    // Support Ticket
    Route::controller(SupportTicketController::class)->group(function () {
        Route::get('/support_ticket', 'index')->name('support_ticket.index');
        Route::post('/support_ticket/store', 'store')->name('support_ticket.store');
        Route::get('/support_ticket/show/{id}', 'show')->name('support_ticket.show');
        Route::post('/support_ticket/reply', 'ticket_reply_store')->name('support_ticket.reply_store');
    });

    // Notifications
    Route::controller(NotificationController::class)->group(function () {
        Route::get('/all-notification', 'index')->name('all-notification');
        Route::post('/notifications/bulk-delete', 'bulkDelete')->name('notifications.bulk_delete');
        Route::get('/notification/read-and-redirect/{id}', 'readAndRedirect')->name('notification.read-and-redirect');
        Route::get('/notifications/drawer', 'drawerNotifications')->name('notifications.drawer');
        Route::post('/notifications/mark-all-read', 'markAllAsRead')->name('notifications.mark_all_read');

    });

    Route::controller(\App\Http\Controllers\Seller\CatalogImportController::class)->group(function () {
        Route::get('/market', 'index')->name('market');
        Route::post('/catalog/import', 'import')->name('catalog.import');
        Route::post('/catalog/import-skin', 'importSkin')->name('catalog.import-skin');
    });

    Route::get('/earnings-ledger', [SellerPayoutController::class, 'index'])->name('payouts.ledger');
    Route::get('/payouts', [SellerPayoutController::class, 'index'])->name('payouts.pending');
    Route::post('/payouts', [SellerPayoutController::class, 'store'])->name('payouts.store');

    Route::get('/kyc', [SellerKycController::class, 'index'])->name('kyc.index');
    Route::post('/kyc/documents', [SellerKycController::class, 'store'])->name('kyc.documents.store');
    Route::get('/kyc/status', [SellerKycController::class, 'status'])->name('kyc.status');

    Route::controller(SellerMarketController::class)->group(function () {
        Route::post('/store/imported/products', 'store')->name('imported.products.store');
        Route::get('/imported-products/map/{id}/commercial', 'commercialShow')->name('imported.products.commercial.show');
        Route::patch('/imported-products/map/{id}/commercial', 'updateCommercial')->name('imported.products.commercial.update');
    });

    Route::get('/brand/products', [BrandPartnerPortalController::class, 'products'])->name('brand.products.index');
    Route::post('/brand/products', [BrandPartnerPortalController::class, 'storeProduct'])->name('brand.products.store');
    Route::get('/brand/products/{product}/attributes', [BrandPartnerPortalController::class, 'attributes'])->name('brand.products.attributes');
    Route::post('/brand/products/{product}/attributes', [BrandPartnerPortalController::class, 'updateAttributes'])->name('brand.products.attributes.update');
    Route::get('/brand/inquiries', [BrandPartnerPortalController::class, 'inquiries'])->name('brand.inquiries.index');
    Route::get('/brand/inquiries/{inquiry}', [BrandPartnerPortalController::class, 'showInquiry'])->name('brand.inquiries.show');
    Route::post('/brand/inquiries/{inquiry}/reply', [BrandPartnerPortalController::class, 'reply'])->name('brand.inquiries.reply');
  

    
});

