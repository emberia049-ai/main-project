<?php

use App\Http\Controllers\Seller\PosSellerCashierController;

Route::group(['prefix' => 'seller', 'middleware' => ['seller', 'verified']], function () {
    Route::get('/pos', [PosSellerCashierController::class, 'index'])->name('poin-of-sales.seller_index');
    Route::post('/pos/cart/add', [PosSellerCashierController::class, 'add'])->name('seller.pos.cashier.add');
    Route::post('/pos/cart/update', [PosSellerCashierController::class, 'update'])->name('seller.pos.cashier.update');
    Route::post('/pos/cart/remove', [PosSellerCashierController::class, 'remove'])->name('seller.pos.cashier.remove');
    Route::post('/pos/customer', [PosSellerCashierController::class, 'setCustomer'])->name('seller.pos.cashier.customer');
    Route::post('/pos/checkout', [PosSellerCashierController::class, 'checkout'])->name('seller.pos.cashier.checkout');
});