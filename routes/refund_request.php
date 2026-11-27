<?php

/*
|--------------------------------------------------------------------------
| Refund System Routes
|--------------------------------------------------------------------------
|
| Here is where you can register admin routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
    contains the "web" middleware group. Now create something great!
|
*/

//Admin Panel

use App\Http\Controllers\BuyerRefundRequestController;
use App\Http\Controllers\SellerRefundRequestController;

// removed: RefundRequestController routes — App\Http\Controllers\RefundRequestController never existed

// Admin panel routes removed (RefundRequestController dead)

//FrontEnd User panel
Route::group(['middleware' => ['user', 'verified']], function(){
    Route::controller(BuyerRefundRequestController::class)->group(function () {
        Route::post('refund-request-send/{id}', 'request_store')->name('refund_request_send');
        Route::get('sent-refund-request', 'customer_index')->name('customer_refund_request');
        Route::get('refund-request/{id}', 'refund_request_send_page')->name('refund_request_send_page');
        Route::get('/refund-request-reject-reason/{id}', 'reject_reason_view')->name('reject_reason_show');
    });
});


//Seller panel
Route::group(['middleware' => ['seller', 'user', 'verified']], function(){
    Route::controller(SellerRefundRequestController::class)->group(function () {
        Route::get('/seller/refund-request', 'vendor_index')->name('seller.vendor_refund_request');
        Route::post('seller/refund-reuest-vendor-approval', 'request_approval_vendor')->name('seller.vendor_refund_approval');
        Route::post('/seller/reject-refund-request','reject_refund_request')->name('seller.reject_refund_request');
        Route::get('/seller/refund-request-reason/{id}', 'reason_view')->name('seller.reason_show');
        Route::get('/seller/refund-request-reject-reason/{id}', 'reject_reason_view')->name('seller.reject_reason_show');
    });
});