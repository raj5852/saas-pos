<?php

use App\Http\Controllers\GuestLocaleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SaleChalanController;
use App\Http\Controllers\SaleInvoiceController;
use App\Http\Controllers\ShopAppearanceController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SubscriptionExpiredController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::view('about', 'about', [
    'title' => 'About',
    'seoTitle' => 'About '.config('app.name').' — POS software for shops in Bangladesh',
    'metaDescription' => config('app.name').' is point-of-sale software for shops in Bangladesh, developed and operated by ESolution Bd.',
])->name('about');

Route::view('privacy', 'privacy', [
    'title' => 'Privacy Policy',
    'seoTitle' => 'Privacy Policy — '.config('app.name'),
    'metaDescription' => 'Privacy policy for '.config('app.name').'. What shop data the POS stores and how it is used.',
])->name('privacy');

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('robots.txt', RobotsController::class)->name('robots');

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
