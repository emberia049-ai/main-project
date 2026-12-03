<?php

use App\Http\Controllers\CustomerPackageController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\Admin\DepositRequestController as AdminDepositRequestController;
use App\Http\Controllers\CustomerPackagePaymentController;
use App\Http\Controllers\OrderController;

/*
|--------------------------------------------------------------------------
| Offline Payment Routes
|--------------------------------------------------------------------------
|
| Here is where you can register admin routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
    contains the "web" middleware group. Now create something great!
|
*/

// removed: ManualPaymentMethodController routes — App\Http\Controllers\ManualPaymentMethodController never existed
// removed: SellerPackageController routes — App\Http\Controllers\SellerPackageController never existed (use Api\V2\Seller\SellerPackageController)
// removed: SellerPackagePaymentController routes — App\Http\Controllers\SellerPackagePaymentController never existed (use Api\V2\Seller\SellerPackagePaymentController)

//Admin
// removed: manual_payment_methods routes (ManualPaymentMethodController dead)

// Offile Orders - kept (uses OrderController)
Route::get('/offline-payment-orders', [OrderController::class, 'all_orders'])->name('offline_payment_orders.index');

// Wallet Recharge Request - kept (uses WalletController)
Route::get('/offline-wallet-recharge-requests', [WalletController::class, 'offline_recharge_request'])->middleware('permission:view_all_offline_wallet_recharges')->name('offline_wallet_recharge_request.index');
Route::post('/offline-wallet-recharge-requests/{id}/approve', [AdminDepositRequestController::class, 'approve'])->whereNumber('id')->middleware('permission:approve_offline_wallet_recharges')->name('offline_recharge_request.approve');
Route::post('/offline-wallet-recharge-requests/{id}/reject', [AdminDepositRequestController::class, 'reject'])->whereNumber('id')->middleware('permission:approve_offline_wallet_recharges')->name('offline_recharge_request.reject');

// customer package purchase request - kept (uses CustomerPackagePaymentController)
Route::get('/offline-customer-package-payment-requests', [CustomerPackagePaymentController::class, 'offline_payment_request'])->name('offline_customer_package_payment_request.index');
Route::post('/offline-customer-package-payment/approved', [CustomerPackagePaymentController::class, 'offline_payment_approval'])->middleware('permission:approve_offline_customer_package_payments')->name('offline_customer_package_payment.approved');
