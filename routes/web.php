<?php

use App\Http\Controllers\GuestLocaleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\SaleChalanController;
use App\Http\Controllers\SaleInvoiceController;
use App\Http\Controllers\ShopAppearanceController;
use App\Http\Controllers\SubscriptionExpiredController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::view('about', 'about', ['title' => 'About'])->name('about');

Route::view('privacy', 'privacy', ['title' => 'Privacy Policy'])->name('privacy');

Route::get('locale/{locale}', GuestLocaleController::class)
    ->whereIn('locale', ['en', 'bn'])
    ->name('guest.locale');

Route::get('a4-invoice/{purchase:uuid}', PurchaseInvoiceController::class)
    ->middleware('auth')
    ->name('a4-invoice.show');

Route::get('sale-invoice/{order:uuid}', SaleInvoiceController::class)
    ->middleware('auth')
    ->name('sale-invoice.show');

Route::get('sale-chalan/{order:uuid}', SaleChalanController::class)
    ->middleware('auth')
    ->name('sale-chalan.show');

Route::middleware('auth')->group(function (): void {
    Route::get('subscription-expired', SubscriptionExpiredController::class)
        ->name('subscription.expired');

    Route::post('subscription-expired/leave', [SubscriptionExpiredController::class, 'leave'])
        ->name('subscription.expired.leave');

    Route::post('shop-appearance', ShopAppearanceController::class)
        ->name('shop.appearance');
});

