<?php

use App\Http\Controllers\AddonController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\OperationalDashboardController;
use App\Http\Controllers\Admin\BrandPartnerPortalController as AdminBrandPartnerPortalController;
use App\Http\Controllers\Admin\CustomerRefundWorkflowController as AdminCustomerRefundWorkflowController;
use App\Http\Controllers\Admin\SellerPayoutController as AdminSellerPayoutController;
use App\Http\Controllers\Admin\SellerKycController as AdminSellerKycController;
use App\Http\Controllers\Admin\CodRemittanceController as AdminCodRemittanceController;
use App\Http\Controllers\Admin\CommissionSettingsController;
use App\Http\Controllers\Admin\LegacyOrdersIndexController;
use App\Http\Controllers\Admin\LegacyProductsIndexController;
use App\Http\Controllers\Admin\LegacyReportsController;
use App\Http\Controllers\Admin\SettingsHubController;
use App\Http\Controllers\Admin\GeneralSettingsController as AdminGeneralSettingsController;
use App\Http\Controllers\Admin\GeneralSettingsLogoController;
use App\Http\Controllers\Admin\LegacyCurrenciesIndexController;
use App\Http\Controllers\Admin\LegacyTaxIndexController;
use App\Http\Controllers\Admin\LegacyLanguagesIndexController;
use App\Http\Controllers\Admin\ActivationOverviewController;
use App\Http\Controllers\Admin\PaymentMethodsOverviewController;
use App\Http\Controllers\Admin\ShippingConfigurationOverviewController;
use App\Http\Controllers\Admin\OrderConfigurationOverviewController;
use App\Http\Controllers\Admin\SmtpSettingsOverviewController;
use App\Http\Controllers\Admin\FileSystemOverviewController;
use App\Http\Controllers\Admin\SocialLoginOverviewController;
use App\Http\Controllers\Admin\GoogleAnalyticsOverviewController;
use App\Http\Controllers\Admin\GoogleRecaptchaOverviewController;
use App\Http\Controllers\Admin\GoogleMapOverviewController;
use App\Http\Controllers\Admin\GoogleFirebaseOverviewController;
use App\Http\Controllers\Admin\FacebookChatOverviewController;
use App\Http\Controllers\Admin\FacebookCommentOverviewController;
use App\Http\Controllers\Admin\AddonsCreateController;
use App\Http\Controllers\Admin\AddonsIndexController;
use App\Http\Controllers\Admin\LegacyMegaMenuHubController;
use App\Http\Controllers\Admin\LegacyPosController;
use App\Http\Controllers\Admin\PosCashierController;
use App\Http\Controllers\Admin\DepositRequestController as AdminDepositRequestController;
use App\Http\Controllers\Admin\OrderFulfillmentController;
use App\Http\Controllers\Admin\Report\EarningReportController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AizUploadController;
use App\Http\Controllers\AttributeController;
use App\Http\Controllers\BlogCategoryController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BrandBulkUploadController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BusinessSettingsController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\CommissionController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\CustomAlertController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPackageController;
use App\Http\Controllers\CustomerProductController;
use App\Http\Controllers\DigitalProductController;
use App\Http\Controllers\DynamicPopupController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\FlashDealController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MeasurementPointsController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationTypeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PickupPointController;
use App\Http\Controllers\ProductBulkUploadController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductQueryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\SellerWithdrawRequestController;
use App\Http\Controllers\SizeChartController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StateController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\SupportCaseWorkflowController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\UpdateController;
use App\Http\Controllers\WarrantyController;
use App\Http\Controllers\WebsiteController;
use App\Http\Controllers\ZoneController;
use App\Http\Controllers\BusinessDirectoryController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\TransferPaymentMethodController;
use App\Http\Controllers\DeliveryTypesSettingController;
/*
  |--------------------------------------------------------------------------
  | Admin Routes
  |--------------------------------------------------------------------------
  |
  | Here is where you can register admin routes for your application. These
  | routes are loaded by the RouteServiceProvider within a group which
  | contains the "web" middleware group. Now create something great!
  |
 */
//Update Routes
Route::controller(UpdateController::class)->group(function () {
    Route::post('/update', 'step0')->name('update');
    Route::get('/update/step1', 'step1')->name('update.step1');
    Route::get('/update/step2', 'step2')->name('update.step2');
    Route::get('/update/step3', 'step3')->name('update.step3');
    Route::post('/purchase_code', 'purchase_code')->name('update.code');
});

Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard')->middleware(['auth', 'admin', 'prevent-back-history']);
Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'admin', 'prevent-back-history']], function () {
    Route::get('/business-directory', [BusinessDirectoryController::class, 'index'])->name('admin_business_directory.index');
    Route::get('/business-directory/create', [BusinessDirectoryController::class, 'create'])->name('admin_business_directory.create');
    Route::post('/admin_business_directory/store', [BusinessDirectoryController::class, 'store'])->name('admin_business_directory.store');
    Route::delete('/business-directory/{business_directory}', [BusinessDirectoryController::class, 'destroy'])
    ->name('admin_business_directory.destroy');

    Route::post('/update-seller-type', [CustomerController::class, 'updateSellerType'])->name('admin.updateSellerType');


    Route::get('/business-directory/edit/{id}', [BusinessDirectoryController::class, 'edit'])->name('admin_business_directory.edit');
    Route::put('/business-directory/update/{id}', [BusinessDirectoryController::class, 'update'])->name('admin_business_directory.update');
    Route::get('/business-directory/export', [BusinessDirectoryController::class, 'export'])->name('admin_business_directory.export');
    
    Route::get('/transfer-payment-methods', [TransferPaymentMethodController::class, 'index'])->name('admin_transfer_payment_methods');
    Route::post('/transfer-payment-methods/create', [TransferPaymentMethodController::class, 'store'])->name('admin_transfer_payment_methods.create');
    Route::get('/transfer-payment-methods/edit/{id}', [TransferPaymentMethodController::class, 'edit'])->name('admin_transfer_payment_methods.edit');
    Route::post('/transfer-payment-methods/update/{id}', [TransferPaymentMethodController::class, 'update'])->name('admin_transfer_payment_methods.update');
    
    Route::get('/delivery-types', [DeliveryTypesSettingController::class, 'index'])->name('admin.delivery_types.index');
    Route::post('/delivery-types', [DeliveryTypesSettingController::class, 'update'])->name('admin.delivery_types.update');

    Route::get('/system-transactions', [\App\Http\Controllers\Admin\SystemTransactionController::class, 'index'])->name('admin.system_transactions');


    // category
    Route::resource('categories', CategoryController::class)->names([
        'edit' => 'categories.resource.edit',
        'destroy' => 'categories.resource.destroy',
    ]);
    Route::controller(CategoryController::class)->group(function () {
        Route::get('/categories/edit/{id}', 'edit')->name('categories.edit');
        Route::get('/categories/destroy/{id}', 'destroy')->name('categories.destroy');
        Route::post('/categories/featured', 'updateFeatured')->name('categories.featured');
        Route::post('/categories/categoriesByType', 'categoriesByType')->name('categories.categories-by-type');

        // category-wise discount set
        Route::get('/categories-wise-product-discount', 'categoriesWiseProductDiscount')->name('categories_wise_product_discount');
    });

    // Brand
    Route::resource('brands', BrandController::class)->names([
        'edit' => 'brands.resource.edit',
        'destroy' => 'brands.resource.destroy',
    ]);
    Route::controller(BrandController::class)->group(function () {
        Route::get('/brands/edit/{id}', 'edit')->name('brands.edit');
        Route::get('/brands/destroy/{id}', 'destroy')->name('brands.destroy');
    });

    // Warranty
    Route::resource('warranties', WarrantyController::class)->names([
        'edit' => 'warranties.resource.edit',
        'destroy' => 'warranties.resource.destroy',
    ]);
    Route::controller(WarrantyController::class)->group(function () {
        Route::get('/warranties/edit/{id}', 'edit')->name('warranties.edit');
        Route::get('/warranties/destroy/{id}', 'destroy')->name('warranties.destroy');
    });

    Route::controller(BrandBulkUploadController::class)->group(function () {
        Route::get('/brand-bulk-upload', 'index')->name('brand_bulk_upload.index');
        Route::post('/brand-bulk-upload/store', 'bulk_upload')->name('brand_bulk_upload');
    });

    Route::controller(AdminController::class)->group(function () {
        Route::get('/login', 'login')->name('admin.login.form');
        Route::post('/dashboard/top-category-products-section', 'top_category_products_section')->name('dashboard.top_category_products_section');
        Route::post('/dashboard/inhouse-top-brands', 'inhouse_top_brands')->name('dashboard.inhouse_top_brands');
        Route::post('/dashboard/inhouse-top-categories', 'inhouse_top_categories')->name('dashboard.inhouse_top_categories');
        Route::post('/dashboard/top-sellers-products-section', 'top_sellers_products_section')->name('dashboard.top_sellers_products_section');
        Route::post('/dashboard/top-brands-products-section', 'top_brands_products_section')->name('dashboard.top_brands_products_section');
    });

    // Products
    Route::controller(ProductController::class)->group(function () {
        Route::get('/products/admin', 'admin_products')->name('products.admin');
        Route::get('/products/seller/{product_type}', 'seller_products')->name('products.seller');
        Route::get('/products/all', [LegacyProductsIndexController::class, 'index'])->name('products.all');
        Route::get('/products/create', 'create')->name('products.create');
        Route::post('/products/store/', 'store')->name('products.store');
        Route::get('/products/admin/{id}/edit', 'admin_product_edit')->name('products.admin.edit');
        Route::get('/products/seller/{id}/edit', 'seller_product_edit')->name('products.seller.edit');
        Route::post('/products/update/{product}', 'update')->name('products.update');
        Route::post('/products/todays_deal', 'updateTodaysDeal')->name('products.todays_deal');
        Route::post('/products/featured', 'updateFeatured')->name('products.featured');
        Route::post('/products/published', 'updatePublished')->name('products.published');
        Route::post('/products/approved', 'updateProductApproval')->name('products.approved');
        Route::post('/products/get_products_by_subcategory', 'get_products_by_subcategory')->name('products.get_products_by_subcategory');
        Route::get('/products/duplicate/{id}', 'duplicate')->name('products.duplicate');
        Route::get('/products/destroy/{id}', 'destroy')->name('products.destroy');
        Route::post('/bulk-product-delete', 'bulk_product_delete')->name('bulk-product-delete');

        Route::get('/import-history', 'import_history')->name('import_history');

        Route::post('/products/sku_combination', 'sku_combination')->name('products.sku_combination');
        Route::post('/products/sku_combination_edit', 'sku_combination_edit')->name('products.sku_combination_edit');
        Route::post('/products/add-more-choice-option', 'add_more_choice_option')->name('products.add-more-choice-option');
        Route::post('/product-search', 'product_search')->name('product.search');
        Route::post('/get-selected-products', 'get_selected_products')->name('get-selected-products');
        Route::post('/set-product-discount', 'setProductDiscount')->name('set_product_discount');
    });

    // Digital Product
    Route::resource('digitalproducts', DigitalProductController::class)->names([
        'edit' => 'digitalproducts.resource.edit',
        'destroy' => 'digitalproducts.resource.destroy',
    ]);
    Route::controller(DigitalProductController::class)->group(function () {
        Route::get('/digitalproducts/edit/{id}', 'edit')->name('digitalproducts.edit');
        Route::get('/digitalproducts/destroy/{id}', 'destroy')->name('digitalproducts.destroy');
        Route::get('/digitalproducts/download/{id}', 'download')->name('digitalproducts.download');
    });

    Route::controller(ProductBulkUploadController::class)->group(function () {
        //Product Export
        Route::get('/product-bulk-export', 'export')->name('product_bulk_export.index');

        //Product Bulk Upload
        Route::get('/product-bulk-upload/index', 'index')->name('product_bulk_upload.index');
        Route::post('/bulk-product-upload', 'bulk_upload')->name('bulk_product_upload');
        Route::get('/product-csv-download/{type}', 'import_product')->name('product_csv.download');
        Route::get('/vendor-product-csv-download/{id}', 'import_vendor_product')->name('import_vendor_product.download');
        Route::group(['prefix' => 'bulk-upload/download'], function () {
            Route::get('/category', 'pdf_download_category')->name('pdf.download_category');
            Route::get('/brand', 'pdf_download_brand')->name('pdf.download_brand');
            Route::get('/seller', 'pdf_download_seller')->name('pdf.download_seller');
        });
    });

    // Note
    Route::resource('note', NoteController::class)->names([
        'edit' => 'note.resource.edit',
    ]);
    Route::controller(NoteController::class)->group(function () {
        Route::get('/note/edit/{id}', 'edit')->name('note.edit');
        Route::get('note/delete/{note}', 'destroy')->name('note.delete');
        Route::post('note/update-seller-access', 'updateSelelrAccess')->name('note.update-seller-access');
    });

    // Seller
    Route::resource('sellers', SellerController::class)->names([
        'destroy' => 'sellers.resource.destroy',
    ]);
    Route::controller(SellerController::class)->group(function () {
        Route::get('/seller/rating-followers', 'index')->name('sellers.rating_followers');
        Route::get('sellers_ban/{id}', 'ban')->name('sellers.ban');
        Route::get('/sellers/destroy/{id}', 'destroy')->name('sellers.destroy');
        Route::post('/bulk-seller-delete', 'bulk_seller_delete')->name('bulk-seller-delete');
        Route::get('/sellers/view/{id}/verification', 'show_verification_request')->name('sellers.show_verification_request');
        Route::get('/sellers/approve/{id}', 'approve_seller')->name('sellers.approve');
        Route::get('/sellers/reject/{id}', 'reject_seller')->name('sellers.reject');
        Route::get('/sellers/login/{id}', 'login')->name('sellers.login');
        Route::post('/sellers/payment_modal', 'payment_modal')->name('sellers.payment_modal');
        Route::post('/sellers/profile_modal', 'profile_modal')->name('sellers.profile_modal');
        Route::post('/sellers/approved', 'updateApproved')->name('sellers.approved');
        Route::post('/sellers/updatebusinessDirectoryFlag', 'updatebusinessDirectoryFlag')->name('sellers.updatebusinessDirectoryFlag');
        Route::post('/sellers/set-commission', 'setSellerBasedCommission')->name('set_seller_based_commission');
        Route::post('/sellers/edit-custom-followers', 'editSellerCustomFollowers')->name('edit_Seller_custom_followers');
    });

    Route::controller(ModerationController::class)->group(function () {
        Route::get('/moderation/sellers', 'sellers')->name('admin.moderation.sellers');
        Route::post('/moderation/sellers/{shop}', 'decideSeller')->name('admin.moderation.sellers.decide');
        Route::get('/moderation/products', 'products')->name('admin.moderation.products');
        Route::post('/moderation/products/{product}', 'decideProduct')->name('admin.moderation.products.decide');
        Route::post('/moderation/products/{product}/visibility', 'visibility')->name('admin.moderation.products.visibility');
    });

    Route::get('/seller-kyc', [AdminSellerKycController::class, 'index'])->middleware('permission:view_seller_kyc')->name('admin.seller_kyc.index');
    Route::get('/seller-kyc/{document}', [AdminSellerKycController::class, 'show'])->middleware('permission:view_seller_kyc')->name('admin.seller_kyc.show');
    Route::post('/seller-kyc/{document}/approve', [AdminSellerKycController::class, 'approve'])->middleware('permission:review_seller_kyc')->name('admin.seller_kyc.approve');
    Route::post('/seller-kyc/{document}/reject', [AdminSellerKycController::class, 'reject'])->middleware('permission:review_seller_kyc')->name('admin.seller_kyc.reject');
    Route::get('/seller-kyc/{document}/download-url', [AdminSellerKycController::class, 'downloadUrl'])->middleware('permission:view_seller_kyc')->name('admin.seller_kyc.download_url');
    Route::get('/seller-kyc/{document}/download', [AdminSellerKycController::class, 'download'])
        ->middleware(['signed', 'permission:view_seller_kyc'])
        ->name('admin.seller_kyc.download');

    Route::get('/cod-remittances', [AdminCodRemittanceController::class, 'index'])->name('admin.cod_remittances.index');
    Route::get('/cod-remittances/list', [AdminCodRemittanceController::class, 'list'])->name('admin.cod_remittances.list');
    Route::post('/cod-remittances/{collection}/confirm', [AdminCodRemittanceController::class, 'confirm'])
        ->whereNumber('collection')->middleware('permission:update_order_payment_status')->name('admin.cod_remittances.confirm');

    Route::get('/seller-payouts', [AdminSellerPayoutController::class, 'index'])->name('admin.seller_payouts.index');
    Route::get('/seller-payouts/{payout}', [AdminSellerPayoutController::class, 'show'])->name('admin.seller_payouts.show');
    Route::post('/seller-payouts/{payout}/approve', [AdminSellerPayoutController::class, 'approve'])->name('admin.seller_payouts.approve');
    Route::post('/seller-payouts/{payout}/reject', [AdminSellerPayoutController::class, 'reject'])->name('admin.seller_payouts.reject');
    Route::post('/seller-payouts/{payout}/paid', [AdminSellerPayoutController::class, 'paid'])->name('admin.seller_payouts.paid');

    Route::get('/refund-requests', [AdminCustomerRefundWorkflowController::class, 'index'])->middleware('permission:view_customer_refunds')->name('admin.refund_requests.index');
    Route::get('/refund-requests/{refund}', [AdminCustomerRefundWorkflowController::class, 'show'])->middleware('permission:view_customer_refunds')->name('admin.refund_requests.show');
    Route::post('/refund-requests/{refund}/approve', [AdminCustomerRefundWorkflowController::class, 'approve'])->middleware('permission:review_customer_refunds')->name('admin.refund_requests.approve');
    Route::post('/refund-requests/{refund}/reject', [AdminCustomerRefundWorkflowController::class, 'reject'])->middleware('permission:review_customer_refunds')->name('admin.refund_requests.reject');
    Route::post('/refund-requests/{refund}/processed', [AdminCustomerRefundWorkflowController::class, 'processed'])->middleware('permission:process_customer_refunds')->name('admin.refund_requests.processed');

    Route::get('/brand-partners', [AdminBrandPartnerPortalController::class, 'activity'])->name('admin.brand_partners.index');
    Route::get('/brand-inquiries', [AdminBrandPartnerPortalController::class, 'inquiries'])->name('admin.brand_inquiries.index');
    Route::get('/brand-inquiries/{inquiry}', [AdminBrandPartnerPortalController::class, 'showInquiry'])->name('admin.brand_inquiries.show');

    Route::get('/settings', [SettingsHubController::class, 'index'])->name('admin.settings.index');
    Route::get('/legacy-admin', [LegacyMegaMenuHubController::class, 'index'])->name('admin.legacy.hub');
    Route::get('/pos-manager', [PosCashierController::class, 'index'])->name('poin-of-sales.index');
    Route::post('/pos-manager/cart/add', [PosCashierController::class, 'add'])->name('admin.pos.cashier.add');
    Route::post('/pos-manager/cart/scan', [PosCashierController::class, 'scan'])->name('admin.pos.cashier.scan');
    Route::post('/pos-manager/cart/discount', [PosCashierController::class, 'discount'])->name('admin.pos.cashier.discount');
    Route::post('/pos-manager/cart/update', [PosCashierController::class, 'update'])->name('admin.pos.cashier.update');
    Route::post('/pos-manager/cart/remove', [PosCashierController::class, 'remove'])->name('admin.pos.cashier.remove');
    Route::post('/pos-manager/customer', [PosCashierController::class, 'setCustomer'])->name('admin.pos.cashier.customer');
    Route::post('/pos-manager/checkout', [PosCashierController::class, 'checkout'])->name('admin.pos.cashier.checkout');
    Route::get('/pos-configuration', [LegacyPosController::class, 'configuration'])->name('poin-of-sales.activation');

    // Seller Payment
    Route::controller(PaymentController::class)->group(function () {
        Route::get('/seller/payments', 'payment_histories')->name('sellers.payment_histories');
        Route::get('/seller/payments/show/{id}', 'show')->name('sellers.payment_history');
    });

    // Seller Withdraw Request
    Route::get('/withdraw_requests', [SellerWithdrawRequestController::class, 'index'])->name('withdraw_requests.index');
    Route::controller(SellerWithdrawRequestController::class)->group(function () {
        Route::get('/withdraw_requests_all', 'index')->name('withdraw_requests_all');
        Route::post('/withdraw_request/payment_modal', 'payment_modal')->name('withdraw_request.payment_modal');
        Route::post('/withdraw_request/message_modal', 'message_modal')->name('withdraw_request.message_modal');
        Route::post('/withdraw_requests/{id}/reject', 'reject')->name('withdraw_requests.reject');
    });

    // Customer
    Route::resource('customers', CustomerController::class)->names([
        'destroy' => 'customers.resource.destroy',
    ]);
    Route::controller(CustomerController::class)->group(function () {
        Route::get('customers_ban/{customer}', 'ban')->name('customers.ban');
        Route::get('/customers/login/{id}', 'login')->name('customers.login');
        Route::get('/customers/destroy/{id}', 'destroy')->name('customers.destroy');
        Route::post('/bulk-customer-delete', 'bulk_customer_delete')->name('bulk-customer-delete');
    });

    // Newsletter
    Route::controller(NewsletterController::class)->group(function () {
        Route::get('/newsletter', 'index')->name('newsletters.index');
        Route::post('/newsletter/send', 'send')->middleware('throttle:3,1')->name('newsletters.send');
        Route::post('/newsletter/test/smtp', 'testEmail')->middleware('throttle:3,1')->name('test.smtp');
    });

    // Dynamic Popup
    Route::resource('dynamic-popups', DynamicPopupController::class)->names([
        'destroy' => 'dynamic-popups.resource.destroy',
    ]);
    Route::controller(DynamicPopupController::class)->group(function () {
        Route::get('/dynamic-popups/destroy/{id}', 'destroy')->name('dynamic-popups.destroy');
        Route::post('/bulk-dynamic-popup-delete', 'bulk_dynamic_popup_delete')->name('bulk-dynamic-popup-delete');
        Route::post('/dynamic-popups-update-status', 'update_status')->name('dynamic-popups.update-status');
    });

    // Custom Alert
    Route::resource('custom-alerts', CustomAlertController::class)->names([
        'destroy' => 'custom-alerts.resource.destroy',
    ]);
    Route::controller(CustomAlertController::class)->group(function () {
        Route::get('/custom-alerts/destroy/{id}', 'destroy')->name('custom-alerts.destroy');
        Route::post('/bulk-custom-alerts-delete', 'bulk_custom_alerts_delete')->name('bulk-custom-alerts-delete');
        Route::post('/custom-alerts-update-status', 'update_status')->name('custom-alerts.update-status');
    });

    //Contacts
    Route::controller(ContactController::class)->group(function () {
        Route::get('/contacts', 'index')->name('contacts');
        Route::post('/contact/query_modal', 'query_modal')->name('contact.query_modal');
        Route::post('/contact/reply_modal', 'reply_modal')->name('contact.reply_modal');
        Route::post('/contact/reply', 'reply')->name('contact.reply');
    });

    Route::resource('profile', ProfileController::class)->names([
        'edit' => 'profile.resource.edit',
    ]);

    // Business Settings
    Route::controller(BusinessSettingsController::class)->group(function () {
        Route::post('/business-settings/update', 'update')->name('business_settings.update');
        Route::post('/business-settings/update/activation', 'updateActivationSettings')->name('business_settings.update.activation');
        Route::post('/payment-activation', 'updatePaymentActivationSettings')->name('payment.activation');
        Route::get('/general-setting', [AdminGeneralSettingsController::class, 'index'])->name('general_setting.index');
        Route::post('/general-setting/logos', [GeneralSettingsLogoController::class, 'store'])->name('general_setting.logos.store');
        Route::post('/general-setting/logos/clear', [GeneralSettingsLogoController::class, 'clear'])->name('general_setting.logos.clear');
        Route::get('/general-setting/legacy', 'general_setting')->name('general_setting.legacy');
        Route::get('/activation', [ActivationOverviewController::class, 'index'])->name('activation.index');
        Route::get('/activation/legacy', 'activation')->name('activation.legacy');
        Route::get('/payment-method', [PaymentMethodsOverviewController::class, 'index'])->name('payment_method.index');
        Route::get('/payment-method/legacy', 'payment_method')->name('payment_method.legacy');
        Route::get('/file_system', [FileSystemOverviewController::class, 'index'])->name('file_system.index');
        Route::get('/file_system/legacy', 'file_system')->name('file_system.legacy');
        Route::get('/social-login', [SocialLoginOverviewController::class, 'index'])->name('social_login.index');
        Route::get('/social-login/legacy', 'social_login')->name('social_login.legacy');
        Route::get('/smtp-settings', [SmtpSettingsOverviewController::class, 'index'])->name('smtp_settings.index');
        Route::get('/smtp-settings/legacy', 'smtp_settings')->name('smtp_settings.legacy');
        Route::get('/google-analytics', [GoogleAnalyticsOverviewController::class, 'index'])->name('google_analytics.index');
        Route::get('/google-analytics/legacy', 'google_analytics')->name('google_analytics.legacy');
        Route::get('/google-recaptcha', [GoogleRecaptchaOverviewController::class, 'index'])->name('google_recaptcha.index');
        Route::get('/google-recaptcha/legacy', 'google_recaptcha')->name('google_recaptcha.legacy');
        Route::get('/google-map', [GoogleMapOverviewController::class, 'index'])->name('google-map.index');
        Route::get('/google-map/legacy', 'google_map')->name('google-map.legacy');
        Route::get('/google-firebase', [GoogleFirebaseOverviewController::class, 'index'])->name('google-firebase.index');
        Route::get('/google-firebase/legacy', 'google_firebase')->name('google-firebase.legacy');

        //Facebook Settings
        Route::get('/facebook-chat', [FacebookChatOverviewController::class, 'index'])->name('facebook_chat.index');
        Route::get('/facebook-chat/legacy', 'facebook_chat')->name('facebook_chat.legacy');
        Route::post('/facebook_chat', 'facebook_chat_update')->name('facebook_chat.update');
        Route::get('/facebook-comment', [FacebookCommentOverviewController::class, 'index'])->name('facebook-comment');
        Route::get('/facebook-comment/legacy', 'facebook_comment')->name('facebook-comment.legacy');
        Route::post('/facebook-comment', 'facebook_comment_update')->name('facebook-comment.update');
        Route::post('/facebook_pixel', 'facebook_pixel_update')->name('facebook_pixel.update');

        Route::post('/env_key_update', 'env_key_update')->name('env_key_update.update');
        Route::post('/payment_method_update', 'payment_method_update')->name('payment_method.update');
        Route::post('/google_analytics', 'google_analytics_update')->name('google_analytics.update');
        Route::post('/google_recaptcha', 'google_recaptcha_update')->name('google_recaptcha.update');
        Route::post('/google-map', 'google_map_update')->name('google-map.update');
        Route::post('/google-firebase', 'google_firebase_update')->name('google-firebase.update');

        Route::get('/verification/form', 'seller_verification_form')->name('seller_verification_form.index');
        Route::post('/verification/form', 'seller_verification_form_update')->name('seller_verification_form.update');
        Route::get('/vendor_commission', [CommissionSettingsController::class, 'index'])->name('business_settings.vendor_commission');

        //Shipping Configuration
        Route::get('/shipping_configuration', [ShippingConfigurationOverviewController::class, 'index'])->name('shipping_configuration.index');
        Route::get('/shipping_configuration/legacy', 'shipping_configuration')->name('shipping_configuration.legacy');
        Route::post('/shipping_configuration/update', 'shipping_configuration_update')->name('shipping_configuration.update');

        // Order Configuration
        Route::get('/order-configuration', [OrderConfigurationOverviewController::class, 'index'])->name('order_configuration.index');
        Route::get('/order-configuration/legacy', 'order_configuration')->name('order_configuration.legacy');
    });


    //Currency
    Route::controller(CurrencyController::class)->group(function () {
        Route::get('/currency', [LegacyCurrenciesIndexController::class, 'index'])->name('currency.index');
        Route::get('/currency/legacy', 'currency')->name('currency.legacy');
        Route::post('/currency/update', 'updateCurrency')->name('currency.update');
        Route::post('/your-currency/update', 'updateYourCurrency')->name('your_currency.update');
        Route::get('/currency/create', 'create')->name('currency.create');
        Route::post('/currency/store', 'store')->name('currency.store');
        Route::post('/currency/currency_edit', 'edit')->name('currency.edit');
        Route::post('/currency/update_status', 'update_status')->name('currency.update_status');
    });

    //Tax
    Route::resource('tax', TaxController::class)->except(['index'])->names([
        'edit' => 'tax.resource.edit',
        'destroy' => 'tax.resource.destroy',
    ]);
    Route::get('/tax', [LegacyTaxIndexController::class, 'index'])->name('tax.index');
    Route::get('/tax-configuration', [TaxController::class, 'index'])->name('tax.legacy');
    Route::controller(TaxController::class)->group(function () {
        Route::get('/tax/edit/{id}', 'edit')->name('tax.edit');
        Route::get('/tax/destroy/{id}', 'destroy')->name('tax.destroy');
        Route::post('tax-status', 'change_tax_status')->name('taxes.tax-status');
    });

    // Language
    Route::resource('/languages', LanguageController::class)->except(['index'])->names([
        'update' => 'languages.resource.update',
        'destroy' => 'languages.resource.destroy',
    ]);
    Route::get('/languages', [LegacyLanguagesIndexController::class, 'index'])->name('languages.index');
    Route::get('/language-configuration', [LanguageController::class, 'index'])->name('languages.legacy');
    Route::controller(LanguageController::class)->group(function () {
        Route::post('/languages/{id}/update', 'update')->name('languages.update');
        Route::get('/languages/destroy/{id}', 'destroy')->name('languages.destroy');
        Route::post('/languages/update_rtl_status', 'update_rtl_status')->name('languages.update_rtl_status');
        Route::post('/languages/update-status', 'update_status')->name('languages.update-status');
        Route::post('/languages/key_value_store', 'key_value_store')->name('languages.key_value_store');

        //App Trasnlation
        Route::post('/languages/app-translations/import', 'importEnglishFile')->name('app-translations.import');
        Route::get('/languages/app-translations/show/{id}', 'showAppTranlsationView')->name('app-translations.show');
        Route::post('/languages/app-translations/key_value_store', 'storeAppTranlsation')->name('app-translations.store');
        Route::get('/languages/app-translations/export/{id}', 'exportARBFile')->name('app-translations.export');
    });


    // website setting
    Route::group(['prefix' => 'website'], function () {
        Route::controller(WebsiteController::class)->group(function () {
            Route::get('/footer', 'footer')->name('website.footer');
            Route::get('/header', 'header')->name('website.header');
            Route::get('/appearance', 'appearance')->name('website.appearance');
            Route::get('/select-homepage', 'select_homepage')->name('website.select-homepage');
            Route::get('/authentication-layout-settings', 'authentication_layout_settings')->name('website.authentication-layout-settings');
            Route::get('/pages', 'pages')->name('website.pages');
        });

        // Custom Page
        Route::resource('custom-pages', PageController::class)->names([
            'edit' => 'custom-pages.resource.edit',
            'destroy' => 'custom-pages.resource.destroy',
        ]);
        Route::controller(PageController::class)->group(function () {
            Route::get('/custom-pages/edit/{id}', 'edit')->name('custom-pages.edit');
            Route::get('/custom-pages/destroy/{id}', 'destroy')->name('custom-pages.destroy');
        });
    });

    // Staff Roles
    Route::resource('roles', RoleController::class)->names([
        'edit' => 'roles.resource.edit',
        'destroy' => 'roles.resource.destroy',
    ]);
    Route::controller(RoleController::class)->group(function () {
        Route::get('/roles/edit/{id}', 'edit')->name('roles.edit');
        Route::get('/roles/destroy/{id}', 'destroy')->name('roles.destroy');

        // Add Permissiom
        Route::post('/roles/add_permission', 'add_permission')->name('roles.permission');
    });

    // Staff
    Route::resource('staffs', StaffController::class)->names([
        'destroy' => 'staffs.resource.destroy',
    ]);
    Route::get('/staffs/destroy/{id}', [StaffController::class, 'destroy'])->name('staffs.destroy');

    // Flash Deal
    Route::resource('flash_deals', FlashDealController::class)->names([
        'edit' => 'flash_deals.resource.edit',
        'destroy' => 'flash_deals.resource.destroy',
    ]);
    Route::controller(FlashDealController::class)->group(function () {
        Route::get('/flash_deals/edit/{id}', 'edit')->name('flash_deals.edit');
        Route::get('/flash_deals/destroy/{id}', 'destroy')->name('flash_deals.destroy');
        Route::post('/flash_deals/update_status', 'update_status')->name('flash_deals.update_status');
        Route::post('/flash_deals/update_featured', 'update_featured')->name('flash_deals.update_featured');
        Route::post('/flash_deals/product_discount', 'product_discount')->name('flash_deals.product_discount');
        Route::post('/flash_deals/product_discount_edit', 'product_discount_edit')->name('flash_deals.product_discount_edit');
    });

    //Subscribers
    Route::controller(SubscriberController::class)->group(function () {
        Route::get('/subscribers', 'index')->name('admin.subscribers.index');
        Route::get('/subscribers/destroy/{id}', 'destroy')->name('subscriber.destroy');
    });

    // Order
    // Route::resource('orders', OrderController::class);
    Route::controller(OrderController::class)->group(function () {
        // All Orders
        Route::get('/all_orders', [LegacyOrdersIndexController::class, 'index'])->name('all_orders.index');
        Route::get('/inhouse-orders', 'all_orders')->name('inhouse_orders.index');
        Route::get('/seller_orders', 'all_orders')->name('seller_orders.index');
        Route::get('/orders_by_pickup_point', 'all_orders')->name('pick_up_point.index');
        Route::get('/unpaid_orders', 'all_orders')->name('unpaid_orders.index');

        Route::get('/orders/{id}/show', 'show')->name('all_orders.show');
        Route::get('/inhouse-orders/{id}/show', 'show')->name('inhouse_orders.show');
        Route::get('/seller_orders/{id}/show', 'show')->name('seller_orders.show');
        Route::get('/orders_by_pickup_point/{id}/show', 'show')->name('pick_up_point.order_show');

        Route::post('/orders/{id}/delete', 'destroy')->name('admin.order.destroy');
        
        Route::post('/bulk-order-delete', 'bulk_order_delete')->name('bulk-order-delete');

    
        Route::post('/orders/details', 'order_details')->name('orders.details');
        Route::post('/orders/update_delivery_status', 'update_delivery_status')->name('orders.update_delivery_status');
        Route::post('/orders/update_payment_status', 'update_payment_status')->name('orders.update_payment_status');
        Route::post('/orders/update_tracking_code', 'update_tracking_code')->name('orders.update_tracking_code');

        //Delivery Boy Assign
        Route::post('/orders/delivery-boy-assign', 'assign_delivery_boy')->name('orders.delivery-boy-assign');
        Route::get('/operations/dashboard', [OperationalDashboardController::class, 'index'])->name('admin.operations.dashboard');
        Route::get('/fulfillment/orders', [OrderFulfillmentController::class, 'index'])->name('admin.fulfillment.orders');
        Route::get('/fulfillment/orders/{order}', [OrderFulfillmentController::class, 'show'])->name('admin.fulfillment.orders.show');
        Route::post('/fulfillment/orders/{order}/paid', [OrderFulfillmentController::class, 'markPaid'])->name('admin.fulfillment.orders.paid');
        Route::post('/fulfillment/orders/{order}/payment-failed', [OrderFulfillmentController::class, 'markPaymentFailed'])->name('admin.fulfillment.orders.payment_failed');
        Route::post('/fulfillment/orders/{order}/payment-cancelled', [OrderFulfillmentController::class, 'markPaymentCancelled'])->name('admin.fulfillment.orders.payment_cancelled');
        Route::post('/fulfillment/orders/{order}/delivered', [OrderFulfillmentController::class, 'markDelivered'])->name('admin.fulfillment.orders.delivered');
        Route::post('/fulfillment/orders/{order}/cancel', [OrderFulfillmentController::class, 'cancel'])->name('admin.fulfillment.orders.cancel');

        // Order bulk export
        Route::get('/order-bulk-export', 'orderBulkExport')->name('order-bulk-export');

        // 
        Route::post('order-payment-notification', 'unpaid_order_payment_notification_send')->name('unpaid_order_payment_notification');
    });

    Route::post('/pay_to_seller', [CommissionController::class, 'pay_to_seller'])->name('commissions.pay_to_seller');

    Route::get('/reports', [LegacyReportsController::class, 'hub'])->name('admin.reports.index');

    //Reports
    Route::controller(ReportController::class)->group(function () {
        Route::get('/in_house_sale_report', 'in_house_sale_report')->name('in_house_sale_report.index');
        Route::get('/seller_sale_report', 'seller_sale_report')->name('seller_sale_report.index');
        Route::get('/stock_report', [LegacyReportsController::class, 'stock'])->name('stock_report.index');
        Route::get('/wish_report', 'wish_report')->name('wish_report.index');
        Route::get('/user_search_report', 'user_search_report')->name('user_search_report.index');
        Route::get('/commission-log', 'commission_history')->name('commission-log.index');
        Route::get('/wallet-history', 'wallet_transaction_history')->name('wallet-history.index');
    });
    Route::get('/deposit-requests', [AdminDepositRequestController::class, 'index'])->name('admin.deposit_requests');
    Route::get('/deposit-requests/{id}/receipt', [WalletController::class, 'depositReceipt'])->whereNumber('id')->name('admin.deposit_request.receipt');
    Route::post('/deposit-requests/approve/{id}', [AdminDepositRequestController::class, 'approve'])->middleware('permission:approve_offline_wallet_recharges')->name('admin.deposit_request.approve');
    Route::post('/deposit-requests/reject/{id}', [AdminDepositRequestController::class, 'reject'])->middleware('permission:approve_offline_wallet_recharges')->name('admin.deposit_request.reject');

    // Earning Report
    Route::group(['prefix' => 'reports'], function () {
        Route::get('/earning-payout-report', [EarningReportController::class, 'index'])->name('earning_payout_report.index');
        Route::post('/earning-payout-report/net-sales', [EarningReportController::class, 'net_sales']);
        Route::post('/earning-payout-report/payouts', [EarningReportController::class, 'payouts']);
        Route::post('/earning-payout-report/sale-analytic', [EarningReportController::class, 'sale_analytic']);
        Route::post('/earning-payout-report/payout-analytic', [EarningReportController::class, 'payout_analytic']);
    });

    //Blog Section
    //Blog cateory
    Route::resource('blog-category', BlogCategoryController::class)->names([
        'destroy' => 'blog-category.resource.destroy',
    ]);
    Route::get('/blog-category/destroy/{id}', [BlogCategoryController::class, 'destroy'])->name('blog-category.destroy');

    // Blog
    Route::resource('blog', BlogController::class)->names([
        'destroy' => 'blog.resource.destroy',
    ]);
    Route::controller(BlogController::class)->group(function () {
        Route::get('/blog/destroy/{id}', 'destroy')->name('blog.destroy');
        Route::post('/blog/change-status', 'change_status')->name('blog.change-status');
    });

    //Coupons
    Route::resource('coupon', CouponController::class)->names([
        'destroy' => 'coupon.resource.destroy',
    ]);
    Route::controller(CouponController::class)->group(function () {
        Route::post('/coupon/update-status', 'updateStatus')->name('coupon.update_status');
        Route::get('/coupon/destroy/{id}', 'destroy')->name('coupon.destroy');

        //Coupon Form
        Route::post('/coupon/get_form', 'get_coupon_form')->name('coupon.get_coupon_form');
        Route::post('/coupon/get_form_edit', 'get_coupon_form_edit')->name('coupon.get_coupon_form_edit');
    });

    //Reviews
    Route::controller(ReviewController::class)->group(function () {
        Route::get('/reviews', 'index')->name('admin.reviews.index');
        Route::post('/reviews/published', 'updatePublished')->name('reviews.published');
        Route::get('/reviews/detail-reviews/{id}', 'detailReviews')->name('detail-reviews');
        Route::get('/reviews/destroy', 'destroy')->name('admin.reviews.destroy');

        Route::get('/custom-review/create/{productId?}', 'customReviewCreate')->name('custom-review.create');
        Route::get('/custom-review/edit/{id}', 'customReviewEdit')->name('custom-review.edit');
        Route::post('/custom-review/update', 'customReviewUpdate')->name('custom-review.update');
        Route::post('/custom-review/get-products', 'getProductByCategory')->name('get-custom-review-product-by-category');
    });

    //Support_Ticket
    Route::post('support_ticket/{ticket}/progress',[SupportCaseWorkflowController::class,'update'])->name('support_ticket.progress');
    Route::controller(SupportTicketController::class)->group(function () {
        Route::get('support_ticket/', 'admin_index')->name('support_ticket.admin_index');
        Route::get('support_ticket/{id}/show', 'admin_show')->name('support_ticket.admin_show');
        Route::post('support_ticket/reply', 'admin_store')->name('support_ticket.admin_store');
    });

    // Email Template
    Route::resource('email-templates', EmailTemplateController::class)->names([
        'index' => 'email-templates.resource.index',
    ]);
    Route::controller(EmailTemplateController::class)->group(function () {
        Route::get('/email-template/{id}', 'index')->name('email-templates.index');
        Route::post('/email-template/update-status', 'updateStatus')->name('email-template.update-status');
    });

    //Pickup_Points
    Route::resource('pick_up_points', PickupPointController::class)->names([
        'edit' => 'pick_up_points.resource.edit',
        'destroy' => 'pick_up_points.resource.destroy',
    ]);
    Route::controller(PickupPointController::class)->group(function () {
        Route::get('/pick_up_points/edit/{id}', 'edit')->name('pick_up_points.edit');
        Route::get('/pick_up_points/destroy/{id}', 'destroy')->name('pick_up_points.destroy');
    });

    //conversation of seller customer
    Route::controller(ConversationController::class)->group(function () {
        Route::get('conversations', 'admin_index')->name('conversations.admin_index');
        Route::get('conversations/{id}/show', 'admin_show')->name('conversations.admin_show');
    });

    // product Queries show on Admin panel
    Route::controller(ProductQueryController::class)->group(function () {
        Route::get('/product-queries', 'index')->name('product_query.index');
        Route::get('/product-queries/{id}', 'show')->name('product_query.show');
        Route::put('/product-queries/{id}', 'reply')->name('product_query.reply');
    });

    // Product Attribute
    Route::resource('attributes', AttributeController::class)->names([
        'edit' => 'attributes.resource.edit',
        'destroy' => 'attributes.resource.destroy',
    ]);
    Route::controller(AttributeController::class)->group(function () {
        Route::get('/attributes/edit/{id}', 'edit')->name('attributes.edit');
        Route::get('/attributes/destroy/{id}', 'destroy')->name('attributes.destroy');

        //Attribute Value
        Route::post('/store-attribute-value', 'store_attribute_value')->name('store-attribute-value');
        Route::get('/edit-attribute-value/{id}', 'edit_attribute_value')->name('edit-attribute-value');
        Route::post('/update-attribute-value/{id}', 'update_attribute_value')->name('update-attribute-value');
        Route::get('/destroy-attribute-value/{id}', 'destroy_attribute_value')->name('destroy-attribute-value');

        //Colors
        Route::get('/colors', 'colors')->name('colors');
        Route::post('/colors/store', 'store_color')->name('colors.store');
        Route::get('/colors/edit/{id}', 'edit_color')->name('colors.edit');
        Route::post('/colors/update/{id}', 'update_color')->name('colors.update');
        Route::get('/colors/destroy/{id}', 'destroy_color')->name('colors.destroy');
    });

    // Size Chart
    Route::resource('size-charts', SizeChartController::class)->names([
        'destroy' => 'size-charts.resource.destroy',
    ]);
    Route::get('/size-charts/destroy/{id}',  [SizeChartController::class, 'destroy'])->name('size-charts.destroy');
    Route::post('size-charts/get-combination',   [SizeChartController::class, 'get_combination'])->name('size-charts.get-combination');

    // Measurement Points
    Route::resource('measurement-points', MeasurementPointsController::class)->names([
        'destroy' => 'measurement-points.resource.destroy',
    ]);
    Route::get('/measurement-points/destroy/{id}',  [MeasurementPointsController::class, 'destroy'])->name('measurement-points.destroy');

    // Addon
    Route::get('/addons', [AddonsIndexController::class, 'index'])->name('addons.index');
    Route::get('/addons/create', [AddonsCreateController::class, 'create'])->name('addons.create');
    Route::get('/addons/marketplace', [AddonsIndexController::class, 'marketplace'])->name('addons.marketplace');
    Route::resource('addons', AddonController::class)->except(['index', 'create']);
    Route::post('/addons/activation', [AddonController::class, 'activation'])->name('addons.activation');

    //Customer Package
    Route::resource('customer_packages', CustomerPackageController::class)->names([
        'edit' => 'customer_packages.resource.edit',
        'destroy' => 'customer_packages.resource.destroy',
    ]);
    Route::controller(CustomerPackageController::class)->group(function () {
        Route::get('/customer_packages/edit/{id}', 'edit')->name('customer_packages.edit');
        Route::get('/customer_packages/destroy/{id}', 'destroy')->name('customer_packages.destroy');
    });

    //Classified Products
    Route::controller(CustomerProductController::class)->group(function () {
        Route::get('/classified_products', 'customer_product_index')->name('classified_products');
        Route::post('/classified_products/published', 'updatePublished')->name('classified_products.published');
        Route::get('/classified_products/destroy/{id}', 'destroy_by_admin')->name('classified_products.destroy');
    });

    // Countries
    Route::resource('countries', CountryController::class);
    Route::post('/countries/status', [CountryController::class, 'updateStatus'])->name('countries.status');

    // States
    Route::resource('states', StateController::class);
    Route::post('/states/status', [StateController::class, 'updateStatus'])->name('states.status');

    // Carriers
    Route::resource('carriers', CarrierController::class)->names([
        'destroy' => 'carriers.resource.destroy',
    ]);
    Route::controller(CarrierController::class)->group(function () {
        Route::get('/carriers/destroy/{id}', 'destroy')->name('carriers.destroy');
        Route::post('/carriers/update_status', 'updateStatus')->name('carriers.update_status');
    });


    // Zones
    Route::resource('zones', ZoneController::class)->names([
        'destroy' => 'zones.resource.destroy',
    ]);
    Route::get('/zones/destroy/{id}', [ZoneController::class, 'destroy'])->name('zones.destroy');

    Route::resource('cities', CityController::class)->names([
        'edit' => 'cities.resource.edit',
        'destroy' => 'cities.resource.destroy',
    ]);
    Route::controller(CityController::class)->group(function () {
        Route::get('/cities/edit/{id}', 'edit')->name('cities.edit');
        Route::get('/cities/destroy/{id}', 'destroy')->name('cities.destroy');
        Route::post('/cities/status', 'updateStatus')->name('cities.status');
    });

    Route::view('/system/update', 'backend.system.update')->name('system_update');
    Route::view('/system/server-status', 'backend.system.server_status')->name('system_server');
    Route::view('/system/import-demo-data', 'backend.system.import_demo_data')->name('import_demo_data');

    Route::post('/import-data', [BusinessSettingsController::class, 'import_data'])->name('import_data');

    // uploaded files
    Route::resource('/uploaded-files', AizUploadController::class)->names([
        'destroy' => 'uploaded-files.resource.destroy',
    ]);
    Route::controller(AizUploadController::class)->group(function () {
        Route::any('/uploaded-files/file-info', 'file_info')->name('uploaded-files.info');
        Route::get('/uploaded-files/destroy/{id}', 'destroy')->name('uploaded-files.destroy');
        Route::post('/bulk-uploaded-files-delete', 'bulk_uploaded_files_delete')->name('bulk-uploaded-files-delete');
        Route::get('/all-file', 'all_file');
    });

    Route::controller(NotificationController::class)->group(function () {
        Route::get('/all-notifications', 'adminIndex')->name('admin.all-notifications');
        Route::get('/notification-settings', 'notificationSettings')->name('notification.settings');

        Route::post('/notifications/bulk-delete', 'bulkDeleteAdmin')->name('admin.notifications.bulk_delete');
        Route::get('/notification/read-and-redirect/{id}', 'readAndRedirect')->name('admin.notification.read-and-redirect');

        Route::get('/custom-notification', 'customNotification')->name('custom_notification');
        Route::post('/custom-notification/send', 'sendCustomNotification')->name('custom_notification.send');

        Route::get('/custom-notification/history', 'customNotificationHistory')->name('custom_notification.history');
        Route::get('/custom-notifications.delete/{identifier}', 'customNotificationSingleDelete')->name('custom-notifications.delete');
        Route::post('/custom-notifications.bulk_delete', 'customNotificationBulkDelete')->name('custom-notifications.bulk_delete');
        Route::post('/custom-notified-customers-list', 'customNotifiedCustomersList')->name('custom_notified_customers_list');
    });

    Route::resource('notification-type', NotificationTypeController::class)->names([
        'edit' => 'notification-type.resource.edit',
        'destroy' => 'notification-type.resource.destroy',
    ]);
    Route::controller(NotificationTypeController::class)->group(function () {
        Route::get('/notification-type/edit/{id}', 'edit')->name('notification-type.edit');
        Route::post('/notification-type/update-status', 'updateStatus')->name('notification-type.update-status');
        Route::get('/notification-type/destroy/{id}', 'destroy')->name('notification-type.destroy');
        Route::post('/notification-type/bulk_delete', 'bulkDelete')->name('notifications-type.bulk_delete');
        Route::post('/notification-type.get-default-text', 'getDefaulText')->name('notification_type.get_default_text');
    });

    Route::get('/clear-cache', [AdminController::class, 'clearCache'])->name('cache.clear');

    Route::get('/admin-permissions', [RoleController::class, 'create_admin_permissions']);
});
