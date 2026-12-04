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

// Route::get('a4-invoice-barcode', function () {
//     $setting = Setting::query()->first();
//     $logoType = $setting?->invoice_logo_type ?? InvoiceLogoType::Both;
//     $logoUrl = filled($setting?->logo)
//         ? Storage::disk('public')->url($setting->logo)
//         : null;

//     $showLogo = filled($logoUrl) && in_array($logoType, [InvoiceLogoType::Logo, InvoiceLogoType::Both], true);
//     $showName = $logoType !== InvoiceLogoType::Logo || ! $showLogo;

//     $lines = [
//         ['item' => 'Miniket rice', 'qty' => '1', 'unit' => 'Sack', 'rate' => 1850.0, 'amount' => 1850.0],
//         ['item' => 'Soybean oil', 'qty' => '2', 'unit' => 'Pcs', 'rate' => 920.0, 'amount' => 1840.0],
//         ['item' => 'Sugar', 'qty' => '10', 'unit' => 'Kg', 'rate' => 125.0, 'amount' => 1250.0],
//         ['item' => 'Mushur dal', 'qty' => '4', 'unit' => 'Kg', 'rate' => 155.0, 'amount' => 620.0],
//         ['item' => 'Iodized salt', 'qty' => '6', 'unit' => 'Kg', 'rate' => 40.0, 'amount' => 240.0],
//     ];

//     $subtotal = array_sum(array_column($lines, 'amount'));
//     $discount = 300.0;
//     $total = $subtotal - $discount;
//     $paid = 4000.0;
//     $previousReturned = 500.0;
//     $due = $total - $paid - $previousReturned;

//     return view('a4invoice-barcode', [
//         'companyName' => $setting?->company_name ?: 'Company name',
//         'email' => $setting?->email,
//         'phone' => $setting?->phone,
//         'address' => $setting?->address,
//         'currency' => filled($setting?->currency) ? $setting->currency : 'BDT',
//         'logoUrl' => $logoUrl,
//         'showLogo' => $showLogo,
//         'showName' => $showName,
//         'lines' => $lines,
//         'subtotal' => $subtotal,
//         'discount' => $discount,
//         'total' => $total,
//         'paid' => $paid,
//         'previousReturned' => $previousReturned,
//         'due' => $due,
//         'invoiceNumber' => '001042',
//         'invoiceDate' => '29 Nov 2026',
//         'note' => 'Please keep this invoice for any later exchange.',
//         'customer' => [
//             'name' => 'Rahim Store',
//             'address' => 'Station Road, Faridpur',
//             'phone' => '01712-448190',
//         ],
//     ]);
// })->name('a4-invoice-barcode');
