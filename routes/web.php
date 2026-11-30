<?php

use App\Enums\InvoiceLogoType;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Models\Setting;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return redirect('/user/login');
});

Route::get('a4-invoice', function () {
    $setting = Setting::query()->first();
    $logoType = $setting?->invoice_logo_type ?? InvoiceLogoType::Both;
    $logoUrl = filled($setting?->logo)
        ? Storage::disk('public')->url($setting->logo)
        : null;

    $showLogo = filled($logoUrl) && in_array($logoType, [InvoiceLogoType::Logo, InvoiceLogoType::Both], true);
    $showName = $logoType !== InvoiceLogoType::Logo || ! $showLogo;

    $lines = [
        ['item' => 'Miniket rice', 'detail' => '25 kg sack', 'qty' => '1', 'unit' => 'Sack', 'rate' => 1850.0, 'amount' => 1850.0],
        ['item' => 'Soybean oil', 'detail' => '5 litre bottle', 'qty' => '2', 'unit' => 'Pcs', 'rate' => 920.0, 'amount' => 1840.0],
        ['item' => 'Sugar', 'detail' => 'Loose', 'qty' => '10', 'unit' => 'Kg', 'rate' => 125.0, 'amount' => 1250.0],
        ['item' => 'Mushur dal', 'detail' => 'Loose', 'qty' => '4', 'unit' => 'Kg', 'rate' => 155.0, 'amount' => 620.0],
        ['item' => 'Iodized salt', 'detail' => 'Loose', 'qty' => '6', 'unit' => 'Kg', 'rate' => 40.0, 'amount' => 240.0],
    ];

    $subtotal = array_sum(array_column($lines, 'amount'));
    $discount = 300.0;
    $total = $subtotal - $discount;
    $paid = 4000.0;
    $previousReturned = 500.0;
    $due = $total - $paid - $previousReturned;
    $currency = filled($setting?->currency) ? $setting->currency : 'BDT';
    $currencyName = in_array($currency, ['Tk', 'BDT', '৳'], true) ? 'Taka' : $currency;

    return view('a4invoice', [
        'companyName' => $setting?->company_name ?: 'Company name',
        'email' => $setting?->email,
        'phone' => $setting?->phone,
        'address' => $setting?->address,
        'currency' => $currency,
        'logoUrl' => $logoUrl,
        'showLogo' => $showLogo,
        'showName' => $showName,
        'lines' => $lines,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'total' => $total,
        'paid' => $paid,
        'previousReturned' => $previousReturned,
        'due' => $due,
        'amountInWords' => 'Five thousand five hundred '.$currencyName.' only',
        'invoiceNumber' => '1042',
        'invoiceDate' => '29 Nov 2026',
        'note' => 'Please keep this invoice for any later exchange.',
        'preview' => true,
        'customer' => [
            'name' => 'Rahim Store',
            'address' => 'Station Road, Faridpur',
            'phone' => '01712-448190',
        ],
    ]);
})->name('a4-invoice');

Route::get('a4-invoice/{purchase:uuid}', PurchaseInvoiceController::class)
    ->middleware('auth')
    ->name('a4-invoice.show');

Route::get('a4-invoice-barcode', function () {
    $setting = Setting::query()->first();
    $logoType = $setting?->invoice_logo_type ?? InvoiceLogoType::Both;
    $logoUrl = filled($setting?->logo)
        ? Storage::disk('public')->url($setting->logo)
        : null;

    $showLogo = filled($logoUrl) && in_array($logoType, [InvoiceLogoType::Logo, InvoiceLogoType::Both], true);
    $showName = $logoType !== InvoiceLogoType::Logo || ! $showLogo;

    $lines = [
        ['item' => 'Miniket rice', 'qty' => '1', 'unit' => 'Sack', 'rate' => 1850.0, 'amount' => 1850.0],
        ['item' => 'Soybean oil', 'qty' => '2', 'unit' => 'Pcs', 'rate' => 920.0, 'amount' => 1840.0],
        ['item' => 'Sugar', 'qty' => '10', 'unit' => 'Kg', 'rate' => 125.0, 'amount' => 1250.0],
        ['item' => 'Mushur dal', 'qty' => '4', 'unit' => 'Kg', 'rate' => 155.0, 'amount' => 620.0],
        ['item' => 'Iodized salt', 'qty' => '6', 'unit' => 'Kg', 'rate' => 40.0, 'amount' => 240.0],
    ];

    $subtotal = array_sum(array_column($lines, 'amount'));
    $discount = 300.0;
    $total = $subtotal - $discount;
    $paid = 4000.0;
    $previousReturned = 500.0;
    $due = $total - $paid - $previousReturned;

    return view('a4invoice-barcode', [
        'companyName' => $setting?->company_name ?: 'Company name',
        'email' => $setting?->email,
        'phone' => $setting?->phone,
        'address' => $setting?->address,
        'currency' => filled($setting?->currency) ? $setting->currency : 'BDT',
        'logoUrl' => $logoUrl,
        'showLogo' => $showLogo,
        'showName' => $showName,
        'lines' => $lines,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'total' => $total,
        'paid' => $paid,
        'previousReturned' => $previousReturned,
        'due' => $due,
        'invoiceNumber' => '001042',
        'invoiceDate' => '29 Nov 2026',
        'note' => 'Please keep this invoice for any later exchange.',
        'customer' => [
            'name' => 'Rahim Store',
            'address' => 'Station Road, Faridpur',
            'phone' => '01712-448190',
        ],
    ]);
})->name('a4-invoice-barcode');
