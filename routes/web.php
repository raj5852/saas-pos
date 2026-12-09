<?php

use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\SaleChalanController;
use App\Http\Controllers\SaleInvoiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/user/login');
});

Route::get('a4-invoice/{purchase:uuid}', PurchaseInvoiceController::class)
    ->middleware('auth')
    ->name('a4-invoice.show');

Route::get('sale-invoice/{order:uuid}', SaleInvoiceController::class)
    ->middleware('auth')
    ->name('sale-invoice.show');

Route::get('sale-chalan/{order:uuid}', SaleChalanController::class)
    ->middleware('auth')
    ->name('sale-chalan.show');
